<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** users: login accounts for every role. */
final class Users extends Model
{
    public function find(int $userId): ?array
    {
        return $this->one('SELECT * FROM users WHERE user_id = ?', [$userId]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->one('SELECT * FROM users WHERE email = ?', [$email]);
    }

    /** Every account with this mobile number (+639XXXXXXXXX); the number is not unique. No index: fine for a school-sized table. */
    public function findByPhone(string $phone): array
    {
        return $this->all('SELECT * FROM users WHERE phone = ?', [$phone]);
    }

    public function emailExists(string $email): bool
    {
        return $this->value('SELECT 1 FROM users WHERE email = ?', [$email]) !== null;
    }

    public function create(string $email, string $passwordHash, string $role, string $firstName, string $lastName, ?string $phone): int
    {
        return $this->insert(
            'INSERT INTO users (email, password_hash, role, first_name, last_name, phone) VALUES (?, ?, ?, ?, ?, ?)',
            [$email, $passwordHash, $role, $firstName, $lastName, $phone]
        );
    }

    public function updateProfile(int $userId, string $firstName, string $lastName, ?string $phone): void
    {
        $this->run('UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE user_id = ?', [$firstName, $lastName, $phone, $userId]);
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $this->run(
            'UPDATE users SET password_hash = ?, failed_login_count = 0, locked_until = NULL WHERE user_id = ?',
            [$passwordHash, $userId]
        );
    }

    /** Adds one failed login; at $max failures the account is locked for $minutes. */
    public function recordFailedLogin(int $userId, int $max, int $minutes): void
    {
        $this->run(
            'UPDATE users
                SET failed_login_count = LEAST(failed_login_count + 1, 255),
                    locked_until = IF(failed_login_count >= ?, NOW() + INTERVAL ? MINUTE, locked_until)
              WHERE user_id = ?',
            [$max, $minutes, $userId]
        );
    }

    public function clearFailedLogins(int $userId): void
    {
        $this->run('UPDATE users SET failed_login_count = 0, locked_until = NULL WHERE user_id = ?', [$userId]);
    }

    /** True while locked_until is in the future (checked with the database clock). */
    public function isLocked(int $userId): bool
    {
        return (bool) $this->value('SELECT locked_until > NOW() FROM users WHERE user_id = ?', [$userId]);
    }

    public function setActive(int $userId, bool $active): void
    {
        $this->run('UPDATE users SET is_active = ? WHERE user_id = ?', [(int) $active, $userId]);
    }

    /** Admin user list, newest first, optionally filtered by role or a name/email search. */
    public function search(string $role, string $query): array
    {
        $sql = 'SELECT user_id, email, role, first_name, last_name, is_active, created_at FROM users WHERE 1 = 1';
        $params = [];
        if ($role !== '') {
            $sql .= ' AND role = ?';
            $params[] = $role;
        }
        if ($query !== '') {
            $sql .= ' AND (email LIKE ? OR CONCAT(first_name, \' \', last_name) LIKE ?)';
            $like = '%' . addcslashes($query, '%_\\') . '%';
            array_push($params, $like, $like);
        }
        return $this->all($sql . ' ORDER BY created_at DESC LIMIT 200', $params);
    }

    /**
     * Email suggestions on /login: active demo customers and merchants only (@printmo.test, password in the README).
     * Real sign-ups are never listed, so the public page doesn't give their emails away.
     */
    public function demoSignIns(): array
    {
        return $this->all("SELECT email, role, first_name, last_name FROM users WHERE role IN ('customer', 'merchant') AND is_active = 1 AND email LIKE '%@printmo.test' ORDER BY role, first_name");
    }

    /** Active admins (they receive "new shop" and "payout" notifications). */
    public function activeAdminIds(): array
    {
        return array_map('intval', array_column($this->all("SELECT user_id FROM users WHERE role = 'admin' AND is_active = 1"), 'user_id'));
    }
}
