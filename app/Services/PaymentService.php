<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UserError;
use App\Models\Orders;

/**
 * Pay at pickup (design 6): the shop marks an order paid or failed. This is
 * the one class a payment gateway would replace. No money moves here.
 */
final class PaymentService
{
    /** What the shop may set, from each payment status. paid -> refunded happens only on cancel. */
    public const ALLOWED = [
        'unpaid' => ['paid', 'failed'],
        'failed' => ['paid'],
    ];

    /** How a customer can pay at the shop. */
    public const METHODS = ['cash' => 'Cash', 'gcash' => 'GCash'];

    /**
     * Called by OrderService inside its transaction, with the order row locked.
     * Marking paid needs the method; GCash also needs its reference number.
     */
    public function mark(array $order, string $to, ?string $method = null, ?string $reference = null): void
    {
        if ($to === 'paid') {
            if (!isset(self::METHODS[(string) $method])) {
                throw new UserError('Choose how the customer paid: cash or GCash.');
            }
            $reference = $method === 'gcash' ? preg_replace('/\s+/', '', (string) $reference) : null;
            if ($method === 'gcash' && preg_match('/^\d{6,30}$/', $reference) !== 1) {
                throw new UserError('Type the GCash reference number (digits only).');
            }
        }
        if ((new Orders())->movePayment((int) $order['order_id'], $order['payment_status'], $to, $method, $reference)) {
            return;
        }
        throw new UserError('The payment of this order was changed meanwhile. Check it again.');
    }

    public static function canMark(string $from, string $to): bool
    {
        return in_array($to, self::ALLOWED[$from] ?? [], true);
    }
}
