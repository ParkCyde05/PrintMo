<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\UserError;
use App\Models\CustomerProfiles;
use App\Services\CartService;
use App\Services\OrderService;

/** Checkout (Module 10): review the cart once more, then place the order. */
final class CheckoutController extends Controller
{
    public function show(): void
    {
        $summary = (new CartService())->summary(Auth::id(), (new CustomerProfiles())->find(Auth::id()));
        if ($summary === null) {
            $this->redirect('/cart', 'info', 'Your cart is empty.');
        }
        if ($summary['problems'] !== []) {
            $this->redirect('/cart', 'warning', 'Fix the problems shown in your cart first.');
        }
        $this->render('checkout/index', ['title' => 'Check out', 'summary' => $summary]);
    }

    public function place(): void
    {
        try {
            $order = (new OrderService())->checkout(Auth::id(), Request::int('total_cents'), Request::input('payment_method'),
                Request::input('gcash_fee_pct') === '' ? null : Request::input('gcash_fee_pct'));
        } catch (UserError $e) {
            $this->redirect('/cart', 'danger', $e->getMessage());
        }
        $this->redirect('/orders/' . $order['order_id'], 'success', 'Order ' . $order['order_number'] . ' placed. Pay at the shop when you pick it up.');
    }
}
