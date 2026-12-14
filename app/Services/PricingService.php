<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Money;

/**
 * The pricing formula (design 7). Pure: no database. Money is whole
 * centavos. Prices and page counts always come from the database, never
 * from the browser.
 */
final class PricingService
{
    /**
     * One item. $finishings: rows of finishing_options (option_name, price_unit, unit_price, ...).
     * Returns printed_pages (for the price), sheets_used (for stock and per_sheet fees),
     * each finishing with quantity and amount_cents, and the line total.
     */
    public static function item(int $selectedPages, int $copies, string $sides, string $pricePerPage, array $finishings): array
    {
        $printed = $selectedPages * $copies;
        $sheets = ($sides === 'double' ? intdiv($selectedPages + 1, 2) : $selectedPages) * $copies;
        $printCents = Money::toCents($pricePerPage) * $printed;
        $finishingCents = 0;
        $lines = [];
        foreach ($finishings as $f) {
            $quantity = $f['price_unit'] === 'per_sheet' ? $sheets : $copies;
            $amount = Money::toCents($f['unit_price']) * $quantity;
            $finishingCents += $amount;
            $lines[] = $f + ['quantity' => $quantity, 'amount_cents' => $amount];
        }
        return [
            'printed_pages'   => $printed,
            'sheets_used'     => $sheets,
            'print_cents'     => $printCents,
            'finishings'      => $lines,
            'finishing_cents' => $finishingCents,
            'line_cents'      => $printCents + $finishingCents,
        ];
    }

    /** The shop's rate for this customer type, e.g. "10.00". */
    public static function discountPct(array $shop, string $customerType): string
    {
        return $customerType === 'student' ? $shop['student_discount_pct'] : $shop['faculty_staff_discount_pct'];
    }

    /** Subtotal, discount (rounded half up to the centavo) and total, in centavos. */
    public static function totals(array $lineCents, string $discountPct): array
    {
        $subtotal = array_sum($lineCents);
        // pct "10.00" -> 1000 hundredths of a percent; subtotal x 1000 / 10000 = 10 %
        $discount = intdiv($subtotal * Money::toCents($discountPct) + 5000, 10000);
        return ['subtotal_cents' => $subtotal, 'discount_cents' => $discount, 'total_cents' => $subtotal - $discount];
    }

    /** The shop's GCash fee on the discounted total, rounded half up like the discount. Only for GCash orders. */
    public static function gcashFee(int $totalCents, string $feePct): int
    {
        return intdiv($totalCents * Money::toCents($feePct) + 5000, 10000);
    }
}
