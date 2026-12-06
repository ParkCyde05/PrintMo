<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UserError;

/** Page selections such as "1-5, 8, 10-12" (design 7). Empty = all pages. */
final class PageRange
{
    public const MAX_LENGTH = 100;   // cart_items.page_selection VARCHAR(100)

    /** Cleans the text for storage: " 1 - 5 ,8 " -> "1-5, 8". Empty -> null (all pages). */
    public static function normalize(?string $selection): ?string
    {
        $clean = preg_replace('/\s+/', '', (string) $selection);
        if ($clean === '') {
            return null;
        }
        $clean = str_replace(',', ', ', $clean);
        if (strlen($clean) > self::MAX_LENGTH) {
            throw new UserError('The page selection is too long. Use ranges, like 1-50.');
        }
        return $clean;
    }

    /** Number of unique pages selected from a file of $totalPages pages. Throws UserError on bad input. */
    public static function count(?string $selection, int $totalPages): int
    {
        $selection = self::normalize($selection);
        if ($selection === null) {
            return $totalPages;
        }
        $pages = [];
        foreach (explode(', ', $selection) as $part) {
            if (!preg_match('/^(\d{1,5})(?:-(\d{1,5}))?$/', $part, $m)) {
                throw new UserError('Pages: use page numbers and ranges, like 1-5, 8, 10-12.');
            }
            $from = (int) $m[1];
            $to = isset($m[2]) ? (int) $m[2] : $from;
            if ($from < 1 || $to < $from || $to > $totalPages) {
                throw new UserError('Pages must be from 1 to ' . $totalPages . ', and each range low to high (like 2-5).');
            }
            for ($page = $from; $page <= $to; $page++) {
                $pages[$page] = true;
            }
        }
        return count($pages);
    }
}
