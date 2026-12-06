<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** notifications: in-app messages. The rows are also the history (M3-09). */
final class Notifications extends Model
{
    public function create(int $userId, string $type, string $title, string $message, ?int $orderId): void
    {
        $this->run(
            'INSERT INTO notifications (user_id, order_id, type, title, message) VALUES (?, ?, ?, ?, ?)',
            [$userId, $orderId, $type, $title, $message]
        );
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public function forUser(int $userId, bool $unreadOnly, int $limit = 100): array
    {
        $sql = 'SELECT n.*, o.order_number
                  FROM notifications n
                  LEFT JOIN orders o ON o.order_id = n.order_id
                 WHERE n.user_id = ?' . ($unreadOnly ? ' AND n.is_read = 0' : '') . '
                 ORDER BY n.created_at DESC, n.notification_id DESC
                 LIMIT ' . $limit;
        return $this->all($sql, [$userId]);
    }

    /** Marks one notification read. The user_id filter stops reading someone else's. */
    public function markRead(int $notificationId, int $userId): ?array
    {
        $row = $this->one('SELECT * FROM notifications WHERE notification_id = ? AND user_id = ?', [$notificationId, $userId]);
        if ($row !== null) {
            $this->run('UPDATE notifications SET is_read = 1 WHERE notification_id = ?', [$notificationId]);
        }
        return $row;
    }

    public function markAllRead(int $userId): void
    {
        $this->run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }
}
