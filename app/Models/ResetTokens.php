<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** password_reset_tokens: the admin's reset codes. Only a password_hash() of each code is stored. */
final class ResetTokens extends Model
{
    public function create(int $userId, string $codeHash, int $adminId): void
    {
        // expires_at uses the database clock, like created_at, so the 1-hour CHECK always holds.
        $this->run(
            'INSERT INTO password_reset_tokens (user_id, code_hash, created_by_user_id, expires_at)
             VALUES (?, ?, ?, NOW() + INTERVAL 1 HOUR)',
            [$userId, $codeHash, $adminId]
        );
    }

    /** The user's unused, unexpired code, locked for the check; null if none. */
    public function usableFor(int $userId): ?array
    {
        return $this->one(
            'SELECT * FROM password_reset_tokens WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW()
              ORDER BY token_id DESC LIMIT 1 FOR UPDATE',
            [$userId]
        );
    }

    /** Counts a wrong try; the try that reaches $max uses the code up. used_at is set first, so it reads the old count. */
    public function addFailure(int $tokenId, int $max): void
    {
        $this->run(
            'UPDATE password_reset_tokens SET used_at = IF(failed_attempts + 1 >= ?, NOW(), used_at), failed_attempts = failed_attempts + 1
              WHERE token_id = ?',
            [$max, $tokenId]
        );
    }

    /** Single use: only the first request that marks it wins. */
    public function markUsed(int $tokenId): bool
    {
        return $this->affect('UPDATE password_reset_tokens SET used_at = NOW() WHERE token_id = ? AND used_at IS NULL', [$tokenId]) === 1;
    }

    /** A new code makes the older unused codes of the same user useless. */
    public function expireOpenTokens(int $userId): void
    {
        $this->run('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
    }
}
