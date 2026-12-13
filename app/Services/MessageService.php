<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UserError;
use App\Models\Messages;
use App\Models\Orders;

/**
 * Two kinds of chat: customers and merchants write to the admins (any admin
 * replies), and a customer and the shop write about one order. Each message
 * notifies the other side, so the notification badge shows it.
 */
final class MessageService
{
    public const MAX_LENGTH = 1000;
    /** Only these roles have a conversation with the admins. */
    public const ROLES = ['customer', 'merchant'];

    /** $owner: the customer or merchant whose conversation it is. $sender: the owner or an admin. */
    public function send(array $owner, array $sender, string $body): void
    {
        if (!in_array($owner['role'], self::ROLES, true)
            || ((int) $sender['user_id'] !== (int) $owner['user_id'] && $sender['role'] !== 'admin')) {
            throw new UserError('You cannot write in this conversation.');
        }
        $body = self::checked($body);
        (new Messages())->create((int) $owner['user_id'], (int) $sender['user_id'], $body);
        $preview = self::preview($body);
        if ($sender['role'] === 'admin') {
            (new NotificationService())->notify((int) $owner['user_id'], 'message', 'Reply from the admin', $preview);
        } else {
            (new NotificationService())->notifyAdmins('message', 'Message from ' . $owner['first_name'] . ' ' . $owner['last_name'], $preview);
        }
    }

    /**
     * $order: from Orders::forCustomer or Orders::forShop, so the caller has
     * already checked the order is the sender's (or the sender's shop's).
     */
    public function sendOnOrder(array $order, array $sender, string $body): void
    {
        $isCustomer = $sender['role'] === 'customer';
        if ($isCustomer ? (int) $sender['user_id'] !== (int) $order['customer_user_id'] : !in_array($sender['role'], ['merchant', 'shop_staff'], true)) {
            throw new UserError('You cannot write about this order.');
        }
        $body = self::checked($body);
        $orderId = (int) $order['order_id'];
        (new Orders())->addMessage($orderId, (int) $sender['user_id'], $body);
        $preview = self::preview($body);
        if ($isCustomer) {
            (new NotificationService())->notifyShop((int) $order['shop_id'], 'message', 'Message on order ' . $order['order_number'],
                $order['first_name'] . ' ' . $order['last_name'] . ': ' . $preview, $orderId);
        } else {
            (new NotificationService())->notify((int) $order['customer_user_id'], 'message', $order['shop_name'] . ' wrote about order ' . $order['order_number'],
                $preview, $orderId);
        }
    }

    /** The trimmed body, or a UserError when it is blank or too long. */
    private static function checked(string $body): string
    {
        $body = trim($body);
        if ($body === '') {
            throw new UserError('Write a message first.');
        }
        if (mb_strlen($body) > self::MAX_LENGTH) {
            throw new UserError('Keep the message under ' . self::MAX_LENGTH . ' characters.');
        }
        return $body;
    }

    private static function preview(string $body): string
    {
        return mb_strimwidth($body, 0, 200, '…');
    }
}
