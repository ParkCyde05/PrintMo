<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** shop_paper_stock and the stock ledger stock_adjustments (M5-17). */
final class Stock extends Model
{
    /** Every paper of a shop: stock rows plus papers used by its price options (0 if never stocked). */
    public function forShop(int $shopId): array
    {
        return $this->all(
            'SELECT p.paper_size_id, p.paper_type_id, ps.size_name, pt.type_name,
                    COALESCE(st.sheets_on_hand, 0) AS sheets_on_hand,
                    COALESCE(st.low_stock_threshold, 100) AS low_stock_threshold,
                    st.updated_at
               FROM (SELECT sp.paper_size_id, sp.paper_type_id
                       FROM service_prices sp JOIN services s ON s.service_id = sp.service_id
                      WHERE s.shop_id = ?
                     UNION
                     SELECT paper_size_id, paper_type_id FROM shop_paper_stock WHERE shop_id = ?) p
               JOIN paper_sizes ps ON ps.paper_size_id = p.paper_size_id
               JOIN paper_types pt ON pt.paper_type_id = p.paper_type_id
               LEFT JOIN shop_paper_stock st ON st.shop_id = ? AND st.paper_size_id = p.paper_size_id AND st.paper_type_id = p.paper_type_id
              WHERE pt.is_paper = 1
              ORDER BY ps.paper_size_id, pt.paper_type_id',
            [$shopId, $shopId, $shopId]
        );
    }

    public function find(int $shopId, int $sizeId, int $typeId): ?array
    {
        return $this->one(
            'SELECT st.*, ps.size_name, pt.type_name FROM shop_paper_stock st
               JOIN paper_sizes ps ON ps.paper_size_id = st.paper_size_id
               JOIN paper_types pt ON pt.paper_type_id = st.paper_type_id
              WHERE st.shop_id = ? AND st.paper_size_id = ? AND st.paper_type_id = ?',
            [$shopId, $sizeId, $typeId]
        );
    }

    /** Creates the stock row with 0 sheets if it is not there yet. */
    public function ensureRow(int $shopId, int $sizeId, int $typeId): void
    {
        // ON DUPLICATE KEY instead of INSERT IGNORE, so other errors (e.g. a bad foreign key) still fail loudly.
        $this->run(
            'INSERT INTO shop_paper_stock (shop_id, paper_size_id, paper_type_id) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE shop_id = shop_id',
            [$shopId, $sizeId, $typeId]
        );
    }

    public function add(int $shopId, int $sizeId, int $typeId, int $sheets): void
    {
        $this->run(
            'UPDATE shop_paper_stock SET sheets_on_hand = sheets_on_hand + ? WHERE shop_id = ? AND paper_size_id = ? AND paper_type_id = ?',
            [$sheets, $shopId, $sizeId, $typeId]
        );
    }

    /**
     * Takes sheets only if there are enough: the check and the subtraction are
     * one statement, so two staff confirming at once can't both take the last
     * sheets. Returns false (nothing changed) when there are not enough.
     */
    public function take(int $shopId, int $sizeId, int $typeId, int $sheets): bool
    {
        return $this->affect(
            'UPDATE shop_paper_stock SET sheets_on_hand = sheets_on_hand - ?
              WHERE shop_id = ? AND paper_size_id = ? AND paper_type_id = ? AND sheets_on_hand >= ?',
            [$sheets, $shopId, $sizeId, $typeId, $sheets]
        ) === 1;
    }

    public function setThreshold(int $shopId, int $sizeId, int $typeId, int $threshold): void
    {
        $this->ensureRow($shopId, $sizeId, $typeId);
        $this->run(
            'UPDATE shop_paper_stock SET low_stock_threshold = ? WHERE shop_id = ? AND paper_size_id = ? AND paper_type_id = ?',
            [$threshold, $shopId, $sizeId, $typeId]
        );
    }

    public function log(int $shopId, int $sizeId, int $typeId, int $change, string $kind, ?int $orderId, string $reason, int $userId): void
    {
        $this->run(
            'INSERT INTO stock_adjustments (shop_id, paper_size_id, paper_type_id, change_sheets, kind, order_id, reason, adjusted_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$shopId, $sizeId, $typeId, $change, $kind, $orderId, $reason, $userId]
        );
    }

    /** The latest ledger rows of a shop, newest first. */
    public function ledger(int $shopId, int $limit = 30): array
    {
        return $this->all(
            'SELECT sa.*, ps.size_name, pt.type_name, u.first_name, u.last_name, o.order_number
               FROM stock_adjustments sa
               JOIN paper_sizes ps ON ps.paper_size_id = sa.paper_size_id
               JOIN paper_types pt ON pt.paper_type_id = sa.paper_type_id
               JOIN users u ON u.user_id = sa.adjusted_by_user_id
               LEFT JOIN orders o ON o.order_id = sa.order_id
              WHERE sa.shop_id = ?
              ORDER BY sa.created_at DESC, sa.adjustment_id DESC
              LIMIT ' . $limit,
            [$shopId]
        );
    }
}
