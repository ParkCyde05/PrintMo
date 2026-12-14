<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\OrderService;
use App\Services\PaymentService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The cancellation rules of design 5 and 6 (no database). */
final class OrderServiceTest extends TestCase
{
    public static function cancelRules(): array
    {
        // status, customer may cancel, shop may cancel
        return [
            'pending'          => ['pending', true, true],
            'confirmed'        => ['confirmed', true, true],
            'printing'         => ['printing', false, true],
            'ready_for_pickup' => ['ready_for_pickup', false, false],
            'completed'        => ['completed', false, false],
            'cancelled'        => ['cancelled', false, false],
            'unclaimed'        => ['unclaimed', false, false],
        ];
    }

    #[DataProvider('cancelRules')]
    public function testWhoMayCancel(string $status, bool $customer, bool $shop): void
    {
        $this->assertSame($customer, OrderService::canCancel($status, 'customer'));
        $this->assertSame($shop, OrderService::canCancel($status, 'shop'));
        $this->assertFalse(OrderService::canCancel($status, 'admin'));
    }

    /** Paper comes back only from confirmed; printing and unclaimed restore nothing. */
    public function testOnlyConfirmedRestoresPaper(): void
    {
        $this->assertTrue(OrderService::restoresPaper('confirmed'));
        foreach (['pending', 'printing', 'ready_for_pickup', 'unclaimed'] as $status) {
            $this->assertFalse(OrderService::restoresPaper($status), $status);
        }
    }

    /** No loops and no skipping: each status has at most one next step, ending at completed. */
    public function testForwardStepsAreALine(): void
    {
        $status = 'pending';
        $seen = [];
        while (isset(OrderService::NEXT[$status])) {
            $seen[] = $status;
            $status = OrderService::NEXT[$status];
        }
        $this->assertSame(['pending', 'confirmed', 'printing', 'ready_for_pickup'], $seen);
        $this->assertSame('completed', $status);
    }

    public function testPaymentSteps(): void
    {
        $this->assertTrue(PaymentService::canMark('unpaid', 'paid'));
        $this->assertTrue(PaymentService::canMark('unpaid', 'failed'));
        $this->assertTrue(PaymentService::canMark('failed', 'paid'));
        $this->assertFalse(PaymentService::canMark('paid', 'failed'));
        $this->assertFalse(PaymentService::canMark('paid', 'refunded'));   // only through a cancel
        $this->assertFalse(PaymentService::canMark('refunded', 'paid'));
    }

    /** A GCash receipt only while a GCash order is open and not paid yet. */
    public function testWhenTheCustomerMaySendAGcashReceipt(): void
    {
        $order = ['payment_method' => 'gcash', 'payment_status' => 'unpaid', 'status' => 'pending'];
        $this->assertTrue(PaymentService::canSendProof($order));
        $this->assertTrue(PaymentService::canSendProof(['payment_status' => 'failed', 'status' => 'ready_for_pickup'] + $order));
        $this->assertFalse(PaymentService::canSendProof(['payment_method' => 'cash'] + $order));
        $this->assertFalse(PaymentService::canSendProof(['payment_status' => 'paid'] + $order));
        $this->assertFalse(PaymentService::canSendProof(['status' => 'cancelled'] + $order));
        $this->assertFalse(PaymentService::canSendProof(['status' => 'completed'] + $order));
    }
}
