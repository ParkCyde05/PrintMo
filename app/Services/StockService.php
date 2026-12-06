<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserError;
use App\Models\Orders;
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

    /**
     * At confirm (design 6): takes the order's sheets per paper, in a fixed order
     * (size, then type) so two confirms can't deadlock. The check and the
     * subtraction are one statement. Not enough of one paper: UserError, and the
     * caller's transaction rolls everything back. Runs inside that transaction.
     */
    public function deductForOrder(array $order, int $userId): void
    {
        $shopId = (int) $order['shop_id'];
        foreach ((new Orders())->paperNeeds((int) $order['order_id']) as $p) {
            $sheets = (int) $p['needed'];
            if (!$this->stock->take($shopId, (int) $p['paper_size_id'], (int) $p['paper_type_id'], $sheets)) {
                $onHand = (int) ($this->stock->find($shopId, (int) $p['paper_size_id'], (int) $p['paper_type_id'])['sheets_on_hand'] ?? 0);
                throw new UserError(sprintf('Not enough paper: this order needs %d sheets of %s %s, the shop has %d.', $sheets, $p['size_name'], $p['type_name'], $onHand));
            }
            $this->stock->log($shopId, (int) $p['paper_size_id'], (int) $p['paper_type_id'], -$sheets, 'order_confirmed', (int) $order['order_id'], 'Order ' . $order['order_number'] . ' confirmed', $userId);
            $row = $this->stock->find($shopId, (int) $p['paper_size_id'], (int) $p['paper_type_id']);
            $after = (int) $row['sheets_on_hand'];
            $threshold = (int) $row['low_stock_threshold'];
            if ($after <= $threshold && $after + $sheets > $threshold) {   // only when it crosses the line, not on every order
                (new NotificationService())->notifyShop($shopId, 'low_stock', 'Low paper: ' . $p['size_name'] . ' ' . $p['type_name'],
                    sprintf('%d sheets of %s %s are left (warning level %d). Restock soon.', $after, $p['size_name'], $p['type_name'], $threshold));
            }
        }
    }

    /** A confirmed order was cancelled before printing: its sheets go back, with a ledger row. */
    public function restoreForOrder(array $order, int $userId): void
    {
        $shopId = (int) $order['shop_id'];
        foreach ((new Orders())->paperNeeds((int) $order['order_id']) as $p) {
            $this->stock->add($shopId, (int) $p['paper_size_id'], (int) $p['paper_type_id'], (int) $p['needed']);
            $this->stock->log($shopId, (int) $p['paper_size_id'], (int) $p['paper_type_id'], (int) $p['needed'], 'order_cancelled', (int) $order['order_id'], 'Order ' . $order['order_number'] . ' cancelled', $userId);
        }
    }
}
