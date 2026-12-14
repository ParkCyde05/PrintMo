<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * The report queries R1-R7 of database/report_queries.sql, with ? placeholders.
 * Keep the two copies the same when one changes.
 */
final class Reports extends Model
{
    /** R1 (M2-03): services ordered in 2 or more completed orders, with the favorite heart. */
    public function frequentServices(int $customerId): array
    {
        return $this->all(
            "SELECT s.service_id, s.service_name, sh.shop_name, c.category_name,
                    COUNT(DISTINCT o.order_id) AS times_ordered,
                    SUM(oi.copies)             AS total_copies,
                    MAX(o.created_at)          AS last_ordered,
                    EXISTS (SELECT 1 FROM favorites f WHERE f.customer_user_id = ? AND f.service_id = s.service_id) AS is_favorite
               FROM orders o
               JOIN order_items        oi ON oi.order_id   = o.order_id
               JOIN services           s  ON s.service_id  = oi.service_id
               JOIN shops              sh ON sh.shop_id    = s.shop_id
               JOIN service_categories c  ON c.category_id = s.category_id
              WHERE o.customer_user_id = ? AND o.status = 'completed'
              GROUP BY s.service_id, s.service_name, sh.shop_name, c.category_name
             HAVING COUNT(DISTINCT o.order_id) >= 2
              ORDER BY times_ordered DESC, last_ordered DESC
              LIMIT 5",
            [$customerId, $customerId]
        );
    }

    /** R2 (M2-07): one row per order; the derived table sums the items first (no double counting). */
    public function transactions(int $customerId): array
    {
        return $this->all(
            'SELECT o.order_id, o.order_number, sh.shop_name, o.created_at, t.item_count, t.printed_pages,
                    o.subtotal, o.discount_amount, o.gcash_fee_amount, o.total_amount, o.status, o.payment_status, o.payment_method, o.paid_at
               FROM orders o
               JOIN shops sh ON sh.shop_id = o.shop_id
               JOIN (SELECT order_id, COUNT(*) AS item_count, SUM(printed_pages) AS printed_pages
                       FROM order_items GROUP BY order_id) t ON t.order_id = o.order_id
              WHERE o.customer_user_id = ?
              ORDER BY o.created_at DESC
              LIMIT 100',
            [$customerId]
        );
    }

    /** R3 (M2-07): paid orders per month, next to the all-time average. */
    public function monthlyTotals(int $customerId): array
    {
        return $this->all(
            "SELECT m.month, m.paid_orders, m.amount_paid,
                    ROUND(m.amount_paid / m.paid_orders, 2) AS average_order,
                    (SELECT ROUND(AVG(o2.total_amount), 2) FROM orders o2
                      WHERE o2.customer_user_id = ? AND o2.payment_status = 'paid') AS average_order_all_time
               FROM (SELECT DATE_FORMAT(o.paid_at, '%Y-%m') AS month, COUNT(*) AS paid_orders, SUM(o.total_amount) AS amount_paid
                       FROM orders o
                      WHERE o.customer_user_id = ? AND o.payment_status = 'paid'
                      GROUP BY DATE_FORMAT(o.paid_at, '%Y-%m')) m
              ORDER BY m.month DESC",
            [$customerId, $customerId]
        );
    }

    /** R4 (M4-11): completed and paid orders per month, minus the commission saved on each order. */
    public function earningsByMonth(int $shopId): array
    {
        return $this->all(
            "SELECT e.month, COUNT(*) AS completed_orders, SUM(e.total) AS gross_sales,
                    SUM(e.commission) AS commission, SUM(e.total - e.commission) AS net_earnings
               FROM (SELECT DATE_FORMAT(o.paid_at, '%Y-%m') AS month, o.total_amount AS total,
                            ROUND(o.total_amount * o.commission_pct / 100, 2) AS commission
                       FROM orders o
                      WHERE o.shop_id = ? AND o.status = 'completed' AND o.payment_status = 'paid') e
              GROUP BY e.month
             HAVING SUM(e.total - e.commission) > 0
              ORDER BY e.month DESC",
            [$shopId]
        );
    }

    /** Merchant transactions: every order of the shop with its money (newest first). */
    public function shopTransactions(int $shopId): array
    {
        return $this->all(
            'SELECT o.order_id, o.order_number, o.created_at, o.status, o.payment_status, o.payment_method, o.paid_at,
                    o.subtotal, o.discount_amount, o.gcash_fee_amount, o.total_amount, o.commission_pct,
                    ROUND(o.total_amount * o.commission_pct / 100, 2) AS commission,
                    u.first_name, u.last_name
               FROM orders o JOIN users u ON u.user_id = o.customer_user_id
              WHERE o.shop_id = ?
              ORDER BY o.created_at DESC, o.order_id DESC
              LIMIT 200',
            [$shopId]
        );
    }

    /** R5 (M4-11): net earnings, paid out, requested, and what can still be requested. */
    public function balance(int $shopId): array
    {
        return $this->one(
            "SELECT sh.shop_id, sh.shop_name,
                    COALESCE(e.net_earnings, 0) AS net_earnings,
                    (SELECT COALESCE(SUM(p.amount), 0) FROM merchant_payouts p WHERE p.shop_id = sh.shop_id AND p.status = 'paid')      AS paid_out,
                    (SELECT COALESCE(SUM(p.amount), 0) FROM merchant_payouts p WHERE p.shop_id = sh.shop_id AND p.status = 'requested') AS requested,
                    COALESCE(e.net_earnings, 0)
                      - (SELECT COALESCE(SUM(p.amount), 0) FROM merchant_payouts p WHERE p.shop_id = sh.shop_id) AS available_balance
               FROM shops sh
               LEFT JOIN (SELECT o.shop_id, SUM(o.total_amount - ROUND(o.total_amount * o.commission_pct / 100, 2)) AS net_earnings
                            FROM orders o
                           WHERE o.status = 'completed' AND o.payment_status = 'paid'
                           GROUP BY o.shop_id) e ON e.shop_id = sh.shop_id
              WHERE sh.shop_id = ?",
            [$shopId]
        ) ?? [];
    }

    /** R6 (admin reports): R4's money rule for all shops, per month. */
    public function platformByMonth(): array
    {
        return $this->all(
            "SELECT e.month, COUNT(*) AS completed_orders, COUNT(DISTINCT e.shop_id) AS shops, SUM(e.total) AS gross_sales,
                    SUM(e.commission) AS commission, SUM(e.total - e.commission) AS shop_earnings
               FROM (SELECT DATE_FORMAT(o.paid_at, '%Y-%m') AS month, o.shop_id, o.total_amount AS total,
                            ROUND(o.total_amount * o.commission_pct / 100, 2) AS commission
                       FROM orders o
                      WHERE o.status = 'completed' AND o.payment_status = 'paid') e
              GROUP BY e.month
              ORDER BY e.month DESC"
        );
    }

    /** R7 (admin overview): what waits for the admin right now. */
    public function adminOverview(): array
    {
        return $this->one(
            "SELECT (SELECT COUNT(*) FROM customer_profiles WHERE verification_status = 'unverified') AS customers_waiting,
                    (SELECT COUNT(*) FROM shops WHERE verification_status = 'pending')                 AS shops_waiting,
                    (SELECT COUNT(*) FROM merchant_payouts WHERE status = 'requested')                 AS payouts_requested,
                    (SELECT COALESCE(SUM(amount), 0) FROM merchant_payouts WHERE status = 'requested') AS payouts_requested_amount,
                    (SELECT COUNT(*) FROM users WHERE is_active = 1)                                   AS active_accounts,
                    (SELECT COUNT(*) FROM orders
                      WHERE status IN ('pending','confirmed','printing','ready_for_pickup'))           AS open_orders"
        ) ?? [];
    }
}
