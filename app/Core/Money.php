<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Money inside PHP is a whole number of centavos (int), so there are no
 * float rounding errors. The database keeps DECIMAL(10,2) strings.
 */
final class Money
{
    /** "1.75" -> 175. Also used for percentages: "10.00" -> 1000 (hundredths of a percent). */
    public static function toCents(string $decimal): int
    {
        if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $decimal, $m)) {
            throw new \InvalidArgumentException('Not a money value: ' . $decimal);
        }
        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /** 175 -> "1.75" (for the database and for peso()). */
    public static function toDecimal(int $cents): string
    {
        if ($cents < 0) {
            throw new \InvalidArgumentException('Negative money is not used in this app.');
        }
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
