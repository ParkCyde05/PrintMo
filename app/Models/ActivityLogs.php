<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** account_activity_logs: the account history (M1-10). Append-only. */
final class ActivityLogs extends Model
{
    public function add(int $userId, string $action, ?string $detail, ?string $ip): void
    {
        $this->run(
            'INSERT INTO account_activity_logs (user_id, action, detail, ip_address) VALUES (?, ?, ?, ?)',
            [$userId, $action, $detail === null ? null : mb_substr($detail, 0, 255), $ip]
        );
    }

    public function forUser(int $userId, int $limit = 100): array
    {
        return $this->all(
            'SELECT action, detail, ip_address, created_at FROM account_activity_logs
              WHERE user_id = ? ORDER BY created_at DESC, log_id DESC LIMIT ' . $limit,
            [$userId]
        );
    }
}
