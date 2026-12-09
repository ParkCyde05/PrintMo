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
 * Login with lockout, logout, password change and the admin-assisted
 * password reset (Module 1, design section 9). Every step is written to
 * the account history.
 */
final class AuthService
{
    public const MAX_FAILED_LOGINS = 5;
    public const LOCK_MINUTES = 15;

    /** The sign-in page's "As …" buttons and the account roles each one accepts. */
    public const BUTTON_ROLES = ['customer' => ['customer'], 'merchant' => ['merchant', 'shop_staff'], 'admin' => ['admin']];

    private const WRONG_LOGIN = 'Wrong email or password.';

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
            password_verify($password, '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO');
            throw new UserError(self::WRONG_LOGIN);
        }
        $userId = (int) $user['user_id'];
        if ($this->users->isLocked($userId)) {
            throw new UserError('Too many failed logins. Try again in ' . self::LOCK_MINUTES . ' minutes, or ask the admin for a reset link.');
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
     * Admin-assisted reset (Q10): returns the raw token once. Only its
     * SHA-256 hash is saved, so a database leak gives no usable links.
     */
    public function createResetToken(int $userId, int $adminId): string
    {
        $token = bin2hex(random_bytes(32));
        Database::transaction(function () use ($userId, $adminId, $token): void {
            $tokens = new ResetTokens();
            $tokens->expireOpenTokens($userId);
            $tokens->create($userId, hash('sha256', $token), $adminId);
        });
        return $token;
    }

    /** The user of a usable token, or null (unknown, used or expired). */
    public function userForToken(string $token): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }
        $row = (new ResetTokens())->findUsable(hash('sha256', $token));
        return $row === null ? null : $this->users->find((int) $row['user_id']);
    }

    public function resetPassword(string $token, #[\SensitiveParameter] string $newPassword): void
    {
        Database::transaction(function () use ($token, $newPassword): void {
            $tokens = new ResetTokens();
            $row = preg_match('/^[0-9a-f]{64}$/', $token) ? $tokens->findUsable(hash('sha256', $token)) : null;
            if ($row === null || !$tokens->markUsed((int) $row['token_id'])) {
                throw new UserError('This reset link is not valid any more. Ask the admin for a new one.');
            }
            $this->users->updatePassword((int) $row['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
            $this->log((int) $row['user_id'], 'password_reset', 'Reset link from the admin');
        });
    }

    public function log(int $userId, string $action, ?string $detail): void
    {
        $this->logs->add($userId, $action, $detail, Request::ip());
    }
}
