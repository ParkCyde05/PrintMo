<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Notifications;
use App\Models\Shops;
use App\Models\Users;

/**
 * The one way to send a notification (Module 3). Every event writes a row
 * to notifications; the navbar badge and the notification page read them.
 * Email/SMS are optional and not built.
 */
final class NotificationService
{
    private Notifications $notifications;

    public function __construct()
    {
        $this->notifications = new Notifications();
    }

    public function notify(int $userId, string $type, string $title, string $message, ?int $orderId = null): void
    {
        $this->notifications->create($userId, $type, mb_substr($title, 0, 100), mb_substr($message, 0, 500), $orderId);
    }

    /** Sends the same notification to the shop owner and every active staff member. */
    public function notifyShop(int $shopId, string $type, string $title, string $message, ?int $orderId = null): void
    {
        foreach ((new Shops())->memberIds($shopId) as $userId) {
            $this->notify($userId, $type, $title, $message, $orderId);
        }
    }

    public function notifyAdmins(string $type, string $title, string $message): void
    {
        foreach ((new Users())->activeAdminIds() as $userId) {
            $this->notify($userId, $type, $title, $message);
        }
    }
}
