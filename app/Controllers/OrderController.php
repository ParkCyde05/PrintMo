<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Orders;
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
            'canCancel'  => OrderService::canCancel($order['status'], 'customer'),
        ]);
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
