<?php

declare(strict_types=1);

namespace App\Controllers\Merchant;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Orders;
use App\Models\Stock;
use App\Services\MessageService;
use App\Services\OrderService;

/** The shop's orders (merchant and staff): list, details, status, cancel, payment, page counts (Module 10). */
final class OrderController extends Controller
{
    /** Shop home (Figma "Merchant Dashboard"): today's numbers, newest orders, last 7 days, low paper. */
    public function dashboard(): void
    {
        $shopId = Auth::shopId();
        $orders = new Orders();
        $this->render('shop/dashboard', [
            'title'     => 'Dashboard',
            'bodyClass' => 'ep-glass',
            'counts'    => $orders->dashboardCounts($shopId),
            'recent' => array_slice($orders->listForShop($shopId, ''), 0, 6),
            'week'   => $orders->lastWeekForShop($shopId),
            'low'    => array_filter((new Stock())->forShop($shopId), static fn (array $r): bool => (int) $r['sheets_on_hand'] <= (int) $r['low_stock_threshold']),
        ]);
    }

    public function index(): void
    {
        $shopId = Auth::shopId();
        $status = Request::input('status', 'active');
        $status = $status === 'active' || in_array($status, Orders::STATUSES, true) ? $status : '';
        $orders = new Orders();
        $this->render('shop/orders', [
            'title'  => 'Order queue',
            'status' => $status,
            'counts' => $orders->countsForShop($shopId),
            'orders' => $orders->listForShop($shopId, $status),
        ]);
    }

    public function show(int $orderId): void
    {
        $orders = new Orders();
        $order = $orders->forShop($orderId, Auth::shopId()) ?? throw HttpException::notFound();
        $this->render('shop/order', [
            'title'       => 'Order ' . $order['order_number'],
            'order'       => $order,
            'items'       => $orders->items($orderId),
            'finishings'  => $orders->finishings($orderId),
            'history'     => $orders->history($orderId),
            'corrections' => $orders->corrections($orderId),
            'messages'    => $orders->messages($orderId),
            'paper'       => $order['status'] === 'pending' ? $orders->paperNeeds($orderId) : [],
            'next'        => OrderService::NEXT[$order['status']] ?? null,
            'canCancel'   => OrderService::canCancel($order['status'], 'shop'),
            'isMerchant'  => Auth::role() === 'merchant',
        ]);
    }

    public function status(int $orderId): void
    {
        $back = Request::backPath('/shop/orders/' . $orderId);   // the queue or the order page, whichever the button was on
        $note = Request::input('note');
        if (mb_strlen($note) > 200) {
            $this->back([], 'Keep the note under 200 characters.', $back);
        }
        try {
            (new OrderService())->advance($orderId, Auth::shopId(), Auth::id(), Request::input('to'), $note);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), $back);
        }
        $this->redirect($back, 'success', 'Order ' . $this->number($orderId) . ' moved to "' . label(Request::input('to')) . '". The customer was notified.');
    }

    /** A message to the customer about this order. */
    public function message(int $orderId): void
    {
        $order = (new Orders())->forShop($orderId, Auth::shopId()) ?? throw HttpException::notFound();
        try {
            (new MessageService())->sendOnOrder($order, Auth::user(), Request::input('body'));
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop/orders/' . $orderId . '#messages');
        }
        $this->redirect('/shop/orders/' . $orderId . '#messages', 'success', 'Message sent to the customer.');
    }

    public function cancel(int $orderId): void
    {
        $reason = Request::input('reason');
        if (mb_strlen($reason) > 200) {
            $this->back([], 'Keep the reason under 200 characters.', '/shop/orders/' . $orderId);
        }
        try {
            (new OrderService())->cancelByShop($orderId, Auth::shopId(), Auth::id(), $reason);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/shop/orders/' . $orderId);
        }
        $this->redirect('/shop/orders/' . $orderId, 'success', 'Order cancelled. The customer was notified.');
    }

    public function payment(int $orderId): void
    {
        $back = Request::backPath('/shop/orders/' . $orderId);
        try {
            (new OrderService())->setPayment($orderId, Auth::shopId(), Request::input('to'), Request::input('method'), Request::input('reference'));
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), $back);
        }
        $this->redirect($back, 'success', 'Payment of order ' . $this->number($orderId) . ' saved.');
    }

    /** The order number for a message, so the queue says which order changed. */
    private function number(int $orderId): string
    {
        return (string) ((new Orders())->forShop($orderId, Auth::shopId())['order_number'] ?? '');
    }

    public function pages(int $itemId): void
    {
        try {
            $orderId = (new OrderService())->correctPages($itemId, Auth::shopId(), Auth::id(), Request::int('pages') ?? 0);
        } catch (UserError $e) {
            $this->back([], $e->getMessage());   // the order page it came from
        }
        $this->redirect('/shop/orders/' . $orderId, 'success', 'Page count saved.');
    }
}
