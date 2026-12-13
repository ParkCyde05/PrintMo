<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Models\Notifications;

/** In-app notifications for every role (Module 3). The rows are also the history (M3-09). */
final class NotificationController extends Controller
{
    public function index(): void
    {
        $unreadOnly = Request::input('show') === 'unread';
        $this->render('notifications/index', [
            'title'         => 'Notifications',
            'unreadOnly'    => $unreadOnly,
            'notifications' => (new Notifications())->forUser(Auth::id(), $unreadOnly),
        ]);
    }

    /** Marks it read, then opens what it is about (the order), or goes back to the list. */
    public function read(int $notificationId): void
    {
        $row = (new Notifications())->markRead($notificationId, Auth::id()) ?? throw HttpException::notFound();
        $this->redirect(self::target($row));
    }

    public function readAll(): void
    {
        (new Notifications())->markAllRead(Auth::id());
        $this->redirect('/notifications', 'success', 'All notifications marked read.');
    }

    /** Where a notification leads for the logged-in role. */
    public static function target(array $row): string
    {
        $orderId = $row['order_id'] === null ? null : (int) $row['order_id'];
        $role = Auth::role();
        $shopSide = in_array($role, ['merchant', 'shop_staff'], true);
        return match (true) {
            $orderId !== null && $role === 'customer'      => '/orders/' . $orderId,
            $orderId !== null && $shopSide                 => '/shop/orders/' . $orderId,
            $row['type'] === 'low_stock'                   => '/shop/stock',
            $row['type'] === 'payout' && $role === 'admin' => '/admin/payouts',
            $row['type'] === 'payout'                      => '/shop/earnings',
            $row['type'] === 'shop' && $role === 'admin'   => '/admin/shops',
            $row['type'] === 'shop' && $shopSide           => '/shop/status',
            $row['type'] === 'account' && $role === 'admin' => '/admin/users',
            $row['type'] === 'account'                     => '/profile',
            $row['type'] === 'message' && $role === 'admin' => '/admin/messages',
            $row['type'] === 'message'                     => '/messages',
            default                                        => '/notifications',
        };
    }
}
