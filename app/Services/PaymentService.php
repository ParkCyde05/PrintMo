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

    /** Called by OrderService inside its transaction, with the order row locked. */
    public function mark(array $order, string $to): void
    {
        if ((new Orders())->movePayment((int) $order['order_id'], $order['payment_status'], $to)) {
            return;
        }
        throw new UserError('The payment of this order was changed meanwhile. Check it again.');
    }

    public static function canMark(string $from, string $to): bool
    {
        return in_array($to, self::ALLOWED[$from] ?? [], true);
    }
}
