<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** password_reset_tokens: only the SHA-256 hash of each token is stored. */
final class ResetTokens extends Model
{
    public function create(int $userId, string $tokenHash, int $adminId): void
    {
        // expires_at uses the database clock, like created_at, so the 1-hour CHECK always holds.
        $this->run(
            'INSERT INTO password_reset_tokens (user_id, token_hash, created_by_user_id, expires_at)
             VALUES (?, ?, ?, NOW() + INTERVAL 1 HOUR)',
            [$userId, $tokenHash, $adminId]
        );
    }

    /** A token that exists, is unused and has not expired; null otherwise. */
    public function findUsable(string $tokenHash): ?array
    {
        return $this->one(
            'SELECT * FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [$tokenHash]
        );
    }

    /** Single use: only the first request that marks it wins. */
    public function markUsed(int $tokenId): bool
    {
        return $this->affect('UPDATE password_reset_tokens SET used_at = NOW() WHERE token_id = ? AND used_at IS NULL', [$tokenId]) === 1;
    }

    /** A new link makes the older unused links of the same user useless. */
    public function expireOpenTokens(int $userId): void
    {
        $this->run('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
    }
}
