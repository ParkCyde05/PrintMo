<?php

declare(strict_types=1);

namespace App\Services;

/** Order numbers people can read out at the counter: EPS-YYYYMMDD-000123 (design 2). */
final class OrderNumber
{
    /** The date is the order day; the counter is the order id, so it is unique without another table. */
    public static function format(int $orderId, \DateTimeInterface $date): string
    {
        if ($orderId < 1 || $orderId > 9999999) {   // 7 digits still fit order_number VARCHAR(20)
            throw new \InvalidArgumentException('Order id out of range: ' . $orderId);
        }
        return 'EPS-' . $date->format('Ymd') . '-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
    }
}
