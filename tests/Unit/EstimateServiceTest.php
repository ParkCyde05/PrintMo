<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\EstimateService;
use PHPUnit\Framework\TestCase;

final class EstimateServiceTest extends TestCase
{
    /** Mon-Sat 08:00-18:00, Sunday closed (the seed shop). */
    private const HOURS = [1 => ['08:00:00', '18:00:00'], 2 => ['08:00:00', '18:00:00'], 3 => ['08:00:00', '18:00:00'],
                           4 => ['08:00:00', '18:00:00'], 5 => ['08:00:00', '18:00:00'], 6 => ['08:00:00', '18:00:00']];

    private static function at(string $time): \DateTimeImmutable
    {
        return new \DateTimeImmutable($time, new \DateTimeZone('Asia/Manila'));
    }

    public function testMinutesRoundPrintingTimeUp(): void
    {
        $shop = ['prep_minutes' => '15', 'minutes_per_100_pages' => '10'];
        $this->assertSame(15 + 1 + 0, EstimateService::minutes($shop, 1, 0));
        $this->assertSame(15 + 10 + 20, EstimateService::minutes($shop, 100, 20));
        $this->assertSame(15 + 11, EstimateService::minutes($shop, 101, 0));
    }

    public function testInsideOpeningHours(): void
    {
        // Monday 2026-12-07 09:00 + 30 min
        $this->assertSame('2026-12-07 09:30', EstimateService::readyAt(30, self::HOURS, self::at('2026-12-07 09:00'))->format('Y-m-d H:i'));
    }

    public function testBeforeOpeningStartsAtOpening(): void
    {
        $this->assertSame('2026-12-07 08:45', EstimateService::readyAt(45, self::HOURS, self::at('2026-12-07 06:10'))->format('Y-m-d H:i'));
    }

    public function testWorkCarriesOverTheClosedSunday(): void
    {
        // Saturday 2026-12-12 17:30: 30 min left today, 30 more on Monday from 08:00
        $this->assertSame('2026-12-14 08:30', EstimateService::readyAt(60, self::HOURS, self::at('2026-12-12 17:30'))->format('Y-m-d H:i'));
    }

    public function testNoHoursSetUsesClockTime(): void
    {
        $this->assertSame('2026-12-13 01:20', EstimateService::readyAt(80, [], self::at('2026-12-13 00:00'))->format('Y-m-d H:i'));
    }
}
