<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Orders;
use App\Models\ShopRatings;
use App\Services\MessageService;
use App\Services\OrderService;

/** The customer's orders: list, details with timeline, cancel, quick reorder (Modules 2 and 10). */
final class OrderController extends Controller
{
    public function index(): void
    {
        $status = Request::input('status', 'active');
        $status = $status === 'active' || in_array($status, Orders::STATUSES, true) ? $status : '';
        $this->render('orders/index', [
            'title'  => 'My orders',
            'status' => $status,
            'orders' => (new Orders())->listForCustomer(Auth::id(), $status),
        ]);
    }

    public function show(int $orderId): void
    {
        $orders = new Orders();
        $order = $orders->forCustomer($orderId, Auth::id()) ?? throw HttpException::notFound();
        $this->render('orders/show', [
            'title'      => 'Order ' . $order['order_number'],
            'order'      => $order,
            'items'      => $orders->items($orderId),
            'finishings' => $orders->finishings($orderId),
            'history'    => $orders->history($orderId),
            'messages'   => $orders->messages($orderId),
            'canCancel'  => OrderService::canCancel($order['status'], 'customer'),
            'myStars'    => $order['status'] === 'completed' ? (new ShopRatings())->starsBy(Auth::id(), (int) $order['shop_id']) : null,
        ]);
    }

    /** Rate the shop 1-5 stars, only from a completed order; rating again replaces the old stars. */
    public function rate(int $orderId): void
    {
        $order = (new Orders())->forCustomer($orderId, Auth::id()) ?? throw HttpException::notFound();
        $stars = Request::int('stars');
        if ($order['status'] !== 'completed') {
            $this->back([], 'You can rate the shop after you pick up this order.', '/orders/' . $orderId);
        }
        if ($stars === null || $stars < 1 || $stars > 5) {
            $this->back([], 'Choose 1 to 5 stars.', '/orders/' . $orderId);
        }
        (new ShopRatings())->rate(Auth::id(), (int) $order['shop_id'], $stars);
        $this->redirect('/orders/' . $orderId, 'success', 'Thanks for rating ' . $order['shop_name'] . '.');
    }

    /** A message to the shop about this order. */
    public function message(int $orderId): void
    {
        $order = (new Orders())->forCustomer($orderId, Auth::id()) ?? throw HttpException::notFound();
        try {
            (new MessageService())->sendOnOrder($order, Auth::user(), Request::input('body'));
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/orders/' . $orderId . '#messages');
        }
        $this->redirect('/orders/' . $orderId . '#messages', 'success', 'Message sent to ' . $order['shop_name'] . '.');
    }

    public function cancel(int $orderId): void
    {
        $reason = Request::input('reason');
        if (mb_strlen($reason) > 200) {
            $this->back([], 'Keep the reason under 200 characters.', '/orders/' . $orderId);
        }
        try {
            (new OrderService())->cancelByCustomer($orderId, Auth::id(), $reason);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/orders/' . $orderId);
        }
        $this->redirect('/orders/' . $orderId, 'success', 'Order cancelled.');
    }

    public function reorder(int $orderId): void
    {
        try {
            [$added, $skipped] = (new OrderService())->reorder($orderId, Auth::id());
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/orders/' . $orderId);
        }
        if ($added === 0) {
            $this->redirect('/orders/' . $orderId, 'warning', 'Nothing could be added. ' . implode(' ', $skipped));
        }
        $this->redirect('/cart', $skipped === [] ? 'success' : 'warning',
            $added . ' item(s) added to your cart with today\'s prices.' . ($skipped === [] ? '' : ' Not added: ' . implode(' ', $skipped)));
    }
}
