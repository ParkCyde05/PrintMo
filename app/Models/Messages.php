<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** messages: each customer's or merchant's conversation with the admins. */
final class Messages extends Model
{
    public function create(int $threadUserId, int $senderUserId, string $body): void
    {
        $this->run('INSERT INTO messages (thread_user_id, sender_user_id, body) VALUES (?, ?, ?)', [$threadUserId, $senderUserId, $body]);
    }

    /** One conversation, oldest first, with each sender's name and role. */
    public function thread(int $threadUserId): array
    {
        return $this->all(
            'SELECT m.*, u.first_name, u.last_name, u.role
               FROM messages m
               JOIN users u ON u.user_id = m.sender_user_id
              WHERE m.thread_user_id = ?
              ORDER BY m.message_id',
            [$threadUserId]
        );
    }

    /** Admin inbox: every conversation's last message, newest first. waiting = 1 when the last word is not an admin's. */
    public function inbox(): array
    {
        return $this->all(
            'SELECT u.user_id, u.first_name, u.last_name, u.email, u.role, m.body, m.created_at,
                    m.sender_user_id = m.thread_user_id AS waiting
               FROM messages m
               JOIN users u ON u.user_id = m.thread_user_id
              WHERE m.message_id = (SELECT MAX(x.message_id) FROM messages x WHERE x.thread_user_id = m.thread_user_id)
              ORDER BY m.message_id DESC'
        );
    }
}
