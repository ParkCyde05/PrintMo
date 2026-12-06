<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserError;
use App\Models\Stock;

/**
 * Paper stock (M5-17). Every change writes a ledger row, so the ledger
 * explains the stock: manual changes need a reason, automatic ones point to
 * the order (design 6).
 */
final class StockService
{
    public const MAX_CHANGE = 100000;

    private Stock $stock;

    public function __construct()
    {
        $this->stock = new Stock();
    }

    /** Merchant's manual adjustment: + for a delivery, - for spoiled paper. */
    public function adjust(int $shopId, int $sizeId, int $typeId, int $change, string $reason, int $userId): void
    {
        if ($change === 0 || abs($change) > self::MAX_CHANGE) {
            throw new UserError('Enter a change from -' . self::MAX_CHANGE . ' to ' . self::MAX_CHANGE . ', not 0.');
        }
        if (trim($reason) === '') {
            throw new UserError('Write a reason for the stock change.');
        }
        Database::transaction(function () use ($shopId, $sizeId, $typeId, $change, $reason, $userId): void {
            $this->stock->ensureRow($shopId, $sizeId, $typeId);
            if ($change > 0) {
                $this->stock->add($shopId, $sizeId, $typeId, $change);
            } elseif (!$this->stock->take($shopId, $sizeId, $typeId, -$change)) {
                throw new UserError('You can\'t remove more sheets than are on hand.');
            }
            $this->stock->log($shopId, $sizeId, $typeId, $change, 'manual', null, $reason, $userId);
        });
    }
}
