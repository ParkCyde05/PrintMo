<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\OrderNumber;
use PHPUnit\Framework\TestCase;

final class OrderNumberTest extends TestCase
{
    public function testFormat(): void
    {
        $day = new \DateTimeImmutable('2026-12-06 15:05:00');
        $this->assertSame('EPS-20261206-000123', OrderNumber::format(123, $day));
        $this->assertSame('EPS-20261206-000001', OrderNumber::format(1, $day));
        $this->assertSame('EPS-20261206-999999', OrderNumber::format(999999, $day));
        $this->assertSame('EPS-20261206-1000000', OrderNumber::format(1000000, $day));   // grows past 6 digits
        $this->assertSame(19, strlen(OrderNumber::format(5, $day)));   // fits orders.order_number VARCHAR(20)
    }

    public function testOutOfRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        OrderNumber::format(10000000, new \DateTimeImmutable());
    }
}
