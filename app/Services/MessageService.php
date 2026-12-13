<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UserError;
use App\Models\Messages;

/**
 * Customers and merchants write to the admins; any admin replies. Each
 * message notifies the other side, so the notification badge shows it.
 */
final class MessageService
{
    public const MAX_LENGTH = 1000;
    /** Only these roles have a conversation with the admins. */
    public const ROLES = ['customer', 'merchant'];

    /** $owner: the customer or merchant whose conversation it is. $sender: the owner or an admin. */
    public function send(array $owner, array $sender, string $body): void
    {
        $body = trim($body);
        if (!in_array($owner['role'], self::ROLES, true)
            || ((int) $sender['user_id'] !== (int) $owner['user_id'] && $sender['role'] !== 'admin')) {
            throw new UserError('You cannot write in this conversation.');
        }
        if ($body === '') {
            throw new UserError('Write a message first.');
        }
        if (mb_strlen($body) > self::MAX_LENGTH) {
            throw new UserError('Keep the message under ' . self::MAX_LENGTH . ' characters.');
        }
        (new Messages())->create((int) $owner['user_id'], (int) $sender['user_id'], $body);
        $preview = mb_strimwidth($body, 0, 200, '…');
        if ($sender['role'] === 'admin') {
            (new NotificationService())->notify((int) $owner['user_id'], 'message', 'Reply from the admin', $preview);
        } else {
            (new NotificationService())->notifyAdmins('message', 'Message from ' . $owner['first_name'] . ' ' . $owner['last_name'], $preview);
        }
    }
}
