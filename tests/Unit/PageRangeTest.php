<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\UserError;
use App\Services\PageRange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageRangeTest extends TestCase
{
    #[DataProvider('valid')]
    public function testCountsUniquePages(?string $selection, int $total, int $expected): void
    {
        $this->assertSame($expected, PageRange::count($selection, $total));
    }

    public static function valid(): array
    {
        return [
            'empty = all'        => [null, 12, 12],
            'blank = all'        => ['  ', 12, 12],
            'list and ranges'    => ['1-5, 8, 10-12', 12, 9],
            'overlap counted once' => ['1-5,3-7,5', 10, 7],
            'spaces ignored'     => [' 2 - 4 , 6 ', 6, 4],
            'single page'        => ['3', 3, 1],
            'last page'          => ['12', 12, 1],
            'same start and end' => ['4-4', 5, 1],
        ];
    }

    #[DataProvider('invalid')]
    public function testRejectsBadSelections(string $selection, int $total): void
    {
        $this->expectException(UserError::class);
        PageRange::count($selection, $total);
    }

    public static function invalid(): array
    {
        return [
            'page 0'          => ['0', 5],
            'past the end'    => ['1-6', 5],
            'reversed range'  => ['5-2', 5],
            'letters'         => ['1-a', 5],
            'empty part'      => ['1,,2', 5],
            'open range'      => ['3-', 5],
            'negative'        => ['-2', 5],
            'too long'        => [str_repeat('1,', 60) . '1', 5],
        ];
    }

    public function testNormalizeForStorage(): void
    {
        $this->assertSame('1-5, 8, 10-12', PageRange::normalize(' 1 - 5 ,8,  10-12 '));
        $this->assertNull(PageRange::normalize(''));
        $this->assertNull(PageRange::normalize(null));
    }
}
