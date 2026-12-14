<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserError;
use App\Models\Orders;
use App\Services\FileStorageService;
use App\Services\PaymentService;

/** The customer's GCash receipt screenshot: the customer sends it, the shop checks it. */
final class PaymentProofController extends Controller
{
    public function upload(int $orderId): void
    {
        $order = (new Orders())->forCustomer($orderId, Auth::id()) ?? throw HttpException::notFound();
        $files = Request::files('proof');
        if (count($files) !== 1) {
            $this->back(['proof' => 'Choose one screenshot of your GCash receipt (JPG or PNG).'], null, '/orders/' . $orderId);
        }
        try {
            (new PaymentService())->sendProof($order, $files[0]);
        } catch (UserError $e) {
            $this->back([], $e->getMessage(), '/orders/' . $orderId);
        }
        $this->redirect('/orders/' . $orderId, 'success', 'GCash receipt sent. The shop will check it and mark your payment received.');
    }

    /** Only the customer of the order and the shop that has it may open it. */
    public function show(int $orderId): void
    {
        $orders = new Orders();
        $order = match (Auth::role()) {
            'customer'               => $orders->forCustomer($orderId, Auth::id()),
            'merchant', 'shop_staff' => Auth::shop() !== null ? $orders->forShop($orderId, Auth::shopId()) : null,
            default                  => null,
        };
        if ($order === null || $order['payment_proof_file'] === null) {
            throw HttpException::notFound();
        }
        $type = pathinfo($order['payment_proof_file'], PATHINFO_EXTENSION);
        (new FileStorageService())->send(FileStorageService::PAYMENTS, $order['payment_proof_file'], $type, 'gcash-receipt-' . $order['order_number'] . '.' . $type);
    }
}
