<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** finishing_options: binding, lamination and other extras of a shop (Module 5). */
final class Finishings extends Model
{
    public function forShop(int $shopId, bool $availableOnly = false): array
    {
        return $this->all(
            'SELECT * FROM finishing_options WHERE shop_id = ?' . ($availableOnly ? ' AND is_available = 1' : '') . ' ORDER BY kind, option_name',
            [$shopId]
        );
    }

    /** Available options of a shop with these ids (anything else is dropped). */
    public function availableByIds(int $shopId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        return $this->all(
            "SELECT * FROM finishing_options WHERE shop_id = ? AND is_available = 1 AND finishing_option_id IN ($marks) ORDER BY finishing_option_id",
            array_merge([$shopId], $ids)
        );
    }

    public function nameExists(int $shopId, string $name, int $exceptId = 0): bool
    {
        return $this->value('SELECT 1 FROM finishing_options WHERE shop_id = ? AND option_name = ? AND finishing_option_id <> ?', [$shopId, $name, $exceptId]) !== null;
    }

    public function create(int $shopId, array $f): void
    {
        $this->run(
            'INSERT INTO finishing_options (shop_id, option_name, kind, price_unit, unit_price, extra_minutes) VALUES (?, ?, ?, ?, ?, ?)',
            [$shopId, $f['option_name'], $f['kind'], $f['price_unit'], $f['unit_price'], $f['extra_minutes']]
        );
    }

    /** Edits an option of the merchant's own shop. Returns rows matched (0 = not theirs). */
    public function update(int $optionId, int $shopId, array $f): int
    {
        return $this->affect(
            'UPDATE finishing_options SET option_name = ?, kind = ?, price_unit = ?, unit_price = ?, extra_minutes = ?, is_available = ?
              WHERE finishing_option_id = ? AND shop_id = ?',
            [$f['option_name'], $f['kind'], $f['price_unit'], $f['unit_price'], $f['extra_minutes'], $f['is_available'], $optionId, $shopId]
        );
    }
}
