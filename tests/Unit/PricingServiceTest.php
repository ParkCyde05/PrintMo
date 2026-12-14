<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PricingService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PricingServiceTest extends TestCase
{
    private const LAMINATION = ['option_name' => 'Lamination', 'price_unit' => 'per_sheet', 'unit_price' => '15.00'];
    private const STAPLE = ['option_name' => 'Staple', 'price_unit' => 'per_copy', 'unit_price' => '2.00'];

    /** The worked example of design 7: 107.50, then 10 % student discount -> 96.75. */
    public function testWorkedExample(): void
    {
        $item = PricingService::item(5, 2, 'double', '1.75', [self::LAMINATION]);
        $this->assertSame(10, $item['printed_pages']);
        $this->assertSame(6, $item['sheets_used']);
        $this->assertSame(1750, $item['print_cents']);
        $this->assertSame(9000, $item['finishing_cents']);
        $this->assertSame(10750, $item['line_cents']);

        $shop = ['student_discount_pct' => '10.00', 'faculty_staff_discount_pct' => '5.00'];
        $totals = PricingService::totals([$item['line_cents']], PricingService::discountPct($shop, 'student'));
        $this->assertSame(['subtotal_cents' => 10750, 'discount_cents' => 1075, 'total_cents' => 9675], $totals);
    }

    /** Odd double-sided counts round the sheets up per copy (design 7). */
    #[DataProvider('oddCounts')]
    public function testOddDoubleSidedSheets(int $pages, int $copies, int $sheets): void
    {
        $item = PricingService::item($pages, $copies, 'double', '1.00', []);
        $this->assertSame($sheets, $item['sheets_used']);
        $this->assertSame($pages * $copies, $item['printed_pages']);
    }

    public static function oddCounts(): array
    {
        return ['1 page' => [1, 1, 1], '3 pages' => [3, 1, 2], '7 pages x 3 copies' => [7, 3, 12], '4 pages' => [4, 1, 2]];
    }

    public function testSingleSidedSheetsEqualPrintedPages(): void
    {
        $item = PricingService::item(7, 3, 'single', '2.00', []);
        $this->assertSame(21, $item['sheets_used']);
        $this->assertSame(4200, $item['line_cents']);
    }

    public function testPerCopyFinishingUsesCopiesAndPerSheetUsesSheets(): void
    {
        $item = PricingService::item(3, 4, 'double', '1.00', [self::STAPLE, self::LAMINATION]);
        $this->assertSame(4, $item['finishings'][0]['quantity']);      // staple: 4 copies
        $this->assertSame(800, $item['finishings'][0]['amount_cents']);
        $this->assertSame(8, $item['finishings'][1]['quantity']);      // lamination: 2 sheets x 4 copies
        $this->assertSame(12000, $item['finishings'][1]['amount_cents']);
        $this->assertSame(1200 + 800 + 12000, $item['line_cents']);
    }

    public function testFacultyAndStaffUseTheirOwnRate(): void
    {
        $shop = ['student_discount_pct' => '10.00', 'faculty_staff_discount_pct' => '5.00'];
        $this->assertSame('5.00', PricingService::discountPct($shop, 'faculty'));
        $this->assertSame('5.00', PricingService::discountPct($shop, 'staff'));
    }

    public function testDiscountRoundsHalfUpToTheCentavo(): void
    {
        // 0.25 x 10 % = 0.025 -> 0.03; 0.24 x 10 % = 0.024 -> 0.02
        $this->assertSame(3, PricingService::totals([25], '10.00')['discount_cents']);
        $this->assertSame(2, PricingService::totals([24], '10.00')['discount_cents']);
        $this->assertSame(0, PricingService::totals([10750], '0.00')['discount_cents']);
        $this->assertSame(['subtotal_cents' => 300, 'discount_cents' => 300, 'total_cents' => 0], PricingService::totals([100, 200], '100.00'));
    }

    /** GCash fee on the discounted total, half up: the worked example's ₱96.75 at 2% is ₱1.94 (1.935 rounds up). */
    public function testGcashFee(): void
    {
        $this->assertSame(194, PricingService::gcashFee(9675, '2.00'));
        $this->assertSame(0, PricingService::gcashFee(9675, '0.00'));
        $this->assertSame(1, PricingService::gcashFee(25, '2.00'));   // 0.005 -> 0.01
        $this->assertSame(0, PricingService::gcashFee(24, '2.00'));   // 0.0048 -> 0.00
    }
}
