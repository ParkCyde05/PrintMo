<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\UserError;
use App\Models\ActivityLogs;
use App\Models\ResetTokens;
use App\Models\Users;

/**
 * Login with lockout, logout, password change and the
 * password reset by code (Module 1, design section 9). Every step is written to
 * the account history.
 */
final class AuthService
{
    public const MAX_FAILED_LOGINS = 5;
    public const LOCK_MINUTES = 15;
    /** One "Forgot password?" code per account in this time, so the form cannot flood an inbox or use up SMS credit. */
    public const RESET_REQUEST_MINUTES = 2;
    /** Wrong tries before a reset code stops working: 5 guesses of 1,000,000. */
    public const RESET_CODE_TRIES = 5;

    /** The sign-in page's "As …" buttons and the account roles each one accepts. */
    public const BUTTON_ROLES = ['customer' => ['customer'], 'merchant' => ['merchant', 'shop_staff'], 'admin' => ['admin']];

    private const WRONG_LOGIN = 'Wrong email or password.';
    /** A real hash to check against when there is nothing to check, so the time taken gives nothing away. */
    private const DUMMY_HASH = '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO';

    private Users $users;
    private ActivityLogs $logs;

    public function __construct()
    {
        $this->users = new Users();
        $this->logs = new ActivityLogs();
    }

    /** Logs the user in or throws UserError. Same message for a wrong email and a wrong password. */
    /** $as: the "As …" button pressed (a BUTTON_ROLES key), or null to accept any role. */
    public function login(string $email, #[\SensitiveParameter] string $password, ?string $as = null): array
    {
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            // Spend the same time as a real check, so response time doesn't reveal which emails exist.
            password_verify($password, self::DUMMY_HASH);
            throw new UserError(self::WRONG_LOGIN);
        }
        $userId = (int) $user['user_id'];
        if ($this->users->isLocked($userId)) {
            throw new UserError('Too many failed logins. Try again in ' . self::LOCK_MINUTES . ' minutes, or reset your password with "Forgot password?".');
        }
        if ($user['locked_until'] !== null) {
            $this->users->clearFailedLogins($userId);   // the lock has run out: start counting again
        }
        if (!password_verify($password, $user['password_hash'])) {
            $this->users->recordFailedLogin($userId, self::MAX_FAILED_LOGINS, self::LOCK_MINUTES);
            $this->log($userId, 'login_failed', null);
            throw new UserError(self::WRONG_LOGIN);
        }
        if ((int) $user['is_active'] !== 1) {
            throw new UserError('This account is deactivated. Please contact the admin.');
        }
        // Checked only after the password, so a wrong guess never reveals the account's role.
        if ($as !== null && !self::fitsButton($as, $user['role'])) {
            $right = array_key_first(array_filter(self::BUTTON_ROLES, static fn (array $roles): bool => in_array($user['role'], $roles, true)));
            throw new UserError("This account can't sign in as {$as}. It's a {$right} account.");
        }
        $this->users->clearFailedLogins($userId);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        }
        Auth::login($user);
        $this->log($userId, 'login', null);
        return $user;
    }

    public static function fitsButton(string $as, string $role): bool
    {
        return in_array($role, self::BUTTON_ROLES[$as] ?? [], true);
    }

    public function logout(): void
    {
        if (Auth::check()) {
            $this->log(Auth::id(), 'logout', null);
        }
        Auth::logout();
    }

    public function changePassword(int $userId, #[\SensitiveParameter] string $current, #[\SensitiveParameter] string $new): void
    {
        $user = $this->users->find($userId);
        if ($user === null || !password_verify($current, $user['password_hash'])) {
            throw new UserError('Your current password is not correct.');
        }
        $this->users->updatePassword($userId, password_hash($new, PASSWORD_DEFAULT));
        $this->log($userId, 'password_changed', null);
    }

    /**
     * "Forgot password?": makes a code and sends it to the account's email, and by text
     * to its mobile number. If neither could be sent (no email or SMS set up), the admins
     * are told instead and make the code. $account: an email, or a mobile number as
     * +639XXXXXXXXX (several accounts may share one). Skips an unknown or deactivated
     * account, and one that already asked within RESET_REQUEST_MINUTES.
     */
    public function requestReset(string $account): void
    {
        foreach ($this->accounts($account) as $user) {
            $userId = (int) $user['user_id'];
            if ((int) $user['is_active'] !== 1 || $this->logs->recent($userId, 'reset_requested', self::RESET_REQUEST_MINUTES)) {
                continue;
            }
            $this->log($userId, 'reset_requested', null);
            $code = $this->createResetCode($userId, $userId);
            $text = 'Your PrintMo password reset code is ' . $code . '. It works once, within 1 hour. If you did not ask for it, ignore this message.';
            $emailed = MailService::send($user['email'], 'Your PrintMo reset code', 'Hi ' . $user['first_name'] . ",\n\n" . $text . "\n");
            $texted = $user['phone'] !== null && SmsService::send($user['phone'], $text);
            if ($emailed || $texted) {
                continue;
            }
            (new NotificationService())->notifyAdmins('account', 'Password reset request', $user['first_name'] . ' ' . $user['last_name']
                . ' (' . $user['email'] . ($user['phone'] !== null ? ', ' . $user['phone'] : '') . ', ' . label($user['role'])
                . ') forgot their password. Make a reset code on the Users page and ' . ($user['phone'] !== null ? 'text or email' : 'email') . ' it to them.');
        }
    }

    /**
     * Returns a random 6-digit code once. Only a password_hash() of it is saved, and any
     * older code of the user stops working. $createdBy: the admin, or the user for "Forgot password?".
     */
    public function createResetCode(int $userId, int $createdBy): string
    {
        $code = sprintf('%06d', random_int(0, 999999));
        Database::transaction(function () use ($userId, $createdBy, $code): void {
            $tokens = new ResetTokens();
            $tokens->expireOpenTokens($userId);
            $tokens->create($userId, password_hash($code, PASSWORD_DEFAULT), $createdBy);
        });
        return $code;
    }

    /**
     * Sets a new password with a reset code. $account as in requestReset(). Every
     * wrong try counts against the account's code, which stops after RESET_CODE_TRIES.
     * One message for every failure, so it doesn't reveal which accounts have a code.
     */
    public function resetWithCode(string $account, string $code, #[\SensitiveParameter] string $newPassword): void
    {
        $code = preg_replace('/\D/', '', $code);   // "483 920" is fine too
        $userId = Database::transaction(function () use ($account, $code, $newPassword): ?int {
            $tokens = new ResetTokens();
            $checked = false;
            foreach ($this->accounts($account) as $user) {
                $row = $tokens->usableFor((int) $user['user_id']);
                if ($row === null) {
                    continue;
                }
                $checked = true;
                if (password_verify($code, $row['code_hash']) && $tokens->markUsed((int) $row['token_id'])) {
                    $this->users->updatePassword((int) $user['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
                    $this->log((int) $user['user_id'], 'password_reset', 'Reset code');
                    return (int) $user['user_id'];
                }
                $tokens->addFailure((int) $row['token_id'], self::RESET_CODE_TRIES);
            }
            if (!$checked) {
                password_verify($code, self::DUMMY_HASH);   // same time as a real check
            }
            return null;
        });
        if ($userId === null) {   // thrown outside the transaction, so the wrong try stays counted
            throw new UserError('Wrong or expired code. Check it, or ask for a new one.');
        }
    }

    /** The accounts an email or a +639XXXXXXXXX number points to. */
    private function accounts(string $account): array
    {
        return str_contains($account, '@') ? array_filter([$this->users->findByEmail($account)]) : $this->users->findByPhone($account);
    }

    public function log(int $userId, string $action, ?string $detail): void
    {
        $this->logs->add($userId, $action, $detail, Request::ip());
    }
}
