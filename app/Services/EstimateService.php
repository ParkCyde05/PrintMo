<?php

declare(strict_types=1);

namespace App\Services;

/** Estimated completion time (design 7). Pure: no database. An estimate, not a promise. */
final class EstimateService
{
    /** Minutes of work: prep + printing speed (rounded up) + the finishing extras. */
    public static function minutes(array $shop, int $printedPages, int $extraMinutes): int
    {
        return (int) $shop['prep_minutes']
            + intdiv($printedPages * (int) $shop['minutes_per_100_pages'] + 99, 100)
            + $extraMinutes;
    }

    /**
     * Counts $minutes forward from $now, only inside opening hours.
     * $hours: [weekday 1-7 => [opens 'HH:MM:SS', closes 'HH:MM:SS']] from Shops::hours().
     */
    public static function readyAt(int $minutes, array $hours, \DateTimeImmutable $now): \DateTimeImmutable
    {
        if ($hours === []) {
            return $now->modify('+' . $minutes . ' minutes');   // no hours set: plain clock time
        }
        $left = $minutes * 60;
        $t = $now;
        while (true) {   // ends: some weekday is open, and closes_at > opens_at (CHECK)
            $day = $hours[(int) $t->format('N')] ?? null;
            if ($day !== null) {
                $open = new \DateTimeImmutable($t->format('Y-m-d') . ' ' . $day[0], $t->getTimezone());
                $close = new \DateTimeImmutable($t->format('Y-m-d') . ' ' . $day[1], $t->getTimezone());
                if ($t < $open) {
                    $t = $open;
                }
                if ($t < $close) {
                    $available = $close->getTimestamp() - $t->getTimestamp();
                    if ($left <= $available) {
                        return $t->modify('+' . $left . ' seconds');
                    }
                    $left -= $available;
                }
            }
            $t = $t->modify('tomorrow');
        }
    }
}
