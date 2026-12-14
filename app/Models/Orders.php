<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * orders, order_items, order_item_finishings, order_status_history and
 * page_count_corrections (Module 10). Every read takes the owner (customer
 * or shop) so a customer or shop can only reach its own orders (IDOR check).
 */
final class Orders extends Model
{
    public const ACTIVE = ['pending', 'confirmed', 'printing', 'ready_for_pickup'];
    public const STATUSES = ['pending', 'confirmed', 'printing', 'ready_for_pickup', 'completed', 'cancelled', 'unclaimed'];

    private const ORDER_SQL =
        'SELECT o.*, sh.shop_name, sh.address_line, sh.barangay, sh.city, sh.landmark, sh.maps_url, sh.contact_number,
                u.first_name, u.last_name, u.email, u.phone
           FROM orders o
           JOIN shops sh ON sh.shop_id = o.shop_id
           JOIN users u  ON u.user_id = o.customer_user_id';

    // ----- checkout ---------------------------------------------------------

    public function create(array $o): int
    {
        return $this->insert(
            'INSERT INTO orders (customer_user_id, shop_id, customer_type, discount_pct, commission_pct, gcash_fee_pct,
                                 subtotal, discount_amount, gcash_fee_amount, total_amount, estimated_ready_at, payment_method)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$o['customer_user_id'], $o['shop_id'], $o['customer_type'], $o['discount_pct'], $o['commission_pct'], $o['gcash_fee_pct'],
             $o['subtotal'], $o['discount_amount'], $o['gcash_fee_amount'], $o['total_amount'], $o['estimated_ready_at'], $o['payment_method']]
        );
    }

    public function setNumber(int $orderId, string $number): void
    {
        $this->run('UPDATE orders SET order_number = ? WHERE order_id = ?', [$number, $orderId]);
    }

    public function addItem(int $orderId, array $i): int
    {
        return $this->insert(
            'INSERT INTO order_items (order_id, service_id, service_name, document_id, paper_size_id, paper_type_id, color_mode, sides,
                                      page_selection, selected_pages, pages_verified, copies, printed_pages, sheets_used,
                                      price_per_page, finishing_total, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$orderId, $i['service_id'], $i['service_name'], $i['document_id'], $i['paper_size_id'], $i['paper_type_id'], $i['color_mode'], $i['sides'],
             $i['page_selection'], $i['selected_pages'], (int) $i['pages_verified'], $i['copies'], $i['printed_pages'], $i['sheets_used'],
             $i['price_per_page'], $i['finishing_total'], $i['line_total']]
        );
    }

    public function addItemFinishing(int $itemId, array $f): void
    {
        $this->run(
            'INSERT INTO order_item_finishings (order_item_id, finishing_option_id, option_name, price_unit, unit_price, quantity, amount)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$itemId, $f['finishing_option_id'], $f['option_name'], $f['price_unit'], $f['unit_price'], $f['quantity'], $f['amount']]
        );
    }

    public function addHistory(int $orderId, ?string $from, string $to, ?int $userId, ?string $note): void
    {
        $this->run(
            'INSERT INTO order_status_history (order_id, from_status, to_status, changed_by_user_id, note) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $from, $to, $userId, $note === null || $note === '' ? null : mb_substr($note, 0, 255)]
        );
    }

    // ----- one order ----------------------------------------------------------

    /** $lock: FOR UPDATE, for every change (status, payment, pages). */
    public function forCustomer(int $orderId, int $customerId, bool $lock = false): ?array
    {
        return $this->one(self::ORDER_SQL . ' WHERE o.order_id = ? AND o.customer_user_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$orderId, $customerId]);
    }

    public function forShop(int $orderId, int $shopId, bool $lock = false): ?array
    {
        return $this->one(self::ORDER_SQL . ' WHERE o.order_id = ? AND o.shop_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$orderId, $shopId]);
    }

    /** Any order, for the scheduled job only. */
    public function find(int $orderId, bool $lock = false): ?array
    {
        return $this->one(self::ORDER_SQL . ' WHERE o.order_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$orderId]);
    }

    /** The items with names for people and the document (if any). */
    public function items(int $orderId): array
    {
        return $this->all(
            'SELECT oi.*, ps.size_name, pt.type_name, d.original_name, d.file_type, d.file_deleted_at
               FROM order_items oi
               JOIN paper_sizes ps   ON ps.paper_size_id = oi.paper_size_id
               JOIN paper_types pt   ON pt.paper_type_id = oi.paper_type_id
               LEFT JOIN documents d ON d.document_id = oi.document_id
              WHERE oi.order_id = ?
              ORDER BY oi.order_item_id',
            [$orderId]
        );
    }

    /** [order_item_id => finishing rows] of one order. */
    public function finishings(int $orderId): array
    {
        $byItem = [];
        foreach ($this->all(
            'SELECT f.* FROM order_item_finishings f JOIN order_items oi ON oi.order_item_id = f.order_item_id
              WHERE oi.order_id = ? ORDER BY f.finishing_option_id',
            [$orderId]
        ) as $row) {
            $byItem[(int) $row['order_item_id']][] = $row;
        }
        return $byItem;
    }

    /** The timeline, oldest first, with who made each change (NULL = the scheduled job). */
    public function history(int $orderId): array
    {
        return $this->all(
            'SELECT h.*, u.first_name, u.last_name, u.role FROM order_status_history h
               LEFT JOIN users u ON u.user_id = h.changed_by_user_id
              WHERE h.order_id = ? ORDER BY h.created_at, h.history_id',
            [$orderId]
        );
    }

    /** The customer-shop chat of one order, oldest first, with each sender's name and role. */
    public function messages(int $orderId): array
    {
        return $this->all(
            'SELECT m.*, u.first_name, u.last_name, u.role FROM order_messages m
               JOIN users u ON u.user_id = m.sender_user_id
              WHERE m.order_id = ? ORDER BY m.message_id',
            [$orderId]
        );
    }

    public function addMessage(int $orderId, int $senderUserId, string $body): void
    {
        $this->run('INSERT INTO order_messages (order_id, sender_user_id, body) VALUES (?, ?, ?)', [$orderId, $senderUserId, $body]);
    }

    /** Page-count confirmations and corrections of one order (Q13 audit). */
    public function corrections(int $orderId): array
    {
        return $this->all(
            'SELECT c.*, oi.service_name, u.first_name, u.last_name FROM page_count_corrections c
               JOIN order_items oi ON oi.order_item_id = c.order_item_id
               JOIN users u        ON u.user_id = c.corrected_by_user_id
              WHERE oi.order_id = ? ORDER BY c.corrected_at, c.correction_id',
            [$orderId]
        );
    }

    /** Sheets the order needs per paper, next to the shop's stock. Fixed order: size, then type (no deadlocks). */
    public function paperNeeds(int $orderId): array
    {
        return $this->all(
            'SELECT oi.paper_size_id, oi.paper_type_id, ps.size_name, pt.type_name,
                    SUM(oi.sheets_used) AS needed, COALESCE(st.sheets_on_hand, 0) AS on_hand
               FROM order_items oi
               JOIN orders o       ON o.order_id = oi.order_id
               JOIN paper_sizes ps ON ps.paper_size_id = oi.paper_size_id
               JOIN paper_types pt ON pt.paper_type_id = oi.paper_type_id
               LEFT JOIN shop_paper_stock st ON st.shop_id = o.shop_id AND st.paper_size_id = oi.paper_size_id AND st.paper_type_id = oi.paper_type_id
              WHERE oi.order_id = ? AND pt.is_paper = 1
              GROUP BY oi.paper_size_id, oi.paper_type_id, ps.size_name, pt.type_name, st.sheets_on_hand
              ORDER BY oi.paper_size_id, oi.paper_type_id',
            [$orderId]
        );
    }

    /** One item of a shop's order (IDOR check), locked with its order. */
    public function itemForShop(int $itemId, int $shopId): ?array
    {
        return $this->one(
            'SELECT oi.*, o.status, o.shop_id, o.customer_user_id, o.order_number, o.discount_pct, o.payment_method, o.gcash_fee_pct
               FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
              WHERE oi.order_item_id = ? AND o.shop_id = ? FOR UPDATE',
            [$itemId, $shopId]
        );
    }

    // ----- lists --------------------------------------------------------------

    /** $status: one status, 'active' (not finished yet) or '' (all). */
    public function listForCustomer(int $customerId, string $status): array
    {
        [$where, $params] = $this->statusFilter($status);
        return $this->all(
            'SELECT o.order_id, o.order_number, o.status, o.payment_status, o.total_amount, o.created_at, o.estimated_ready_at,
                    o.pickup_deadline, sh.shop_name,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.order_id) AS item_count
               FROM orders o JOIN shops sh ON sh.shop_id = o.shop_id
              WHERE o.customer_user_id = ?' . $where . '
              ORDER BY o.created_at DESC, o.order_id DESC LIMIT 200',
            array_merge([$customerId], $params)
        );
    }

    public function listForShop(int $shopId, string $status): array
    {
        [$where, $params] = $this->statusFilter($status);
        return $this->all(
            'SELECT o.order_id, o.order_number, o.status, o.payment_status, o.payment_method, o.subtotal, o.discount_amount,
                    o.gcash_fee_pct, o.payment_proof_file, o.total_amount, o.created_at, o.estimated_ready_at, o.pickup_deadline, u.first_name, u.last_name,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.order_id) AS item_count,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.order_id AND oi.pages_verified = 0) AS unverified_items
               FROM orders o JOIN users u ON u.user_id = o.customer_user_id
              WHERE o.shop_id = ?' . $where . '
              ORDER BY o.created_at ' . ($status === 'active' || $status === 'pending' ? 'ASC' : 'DESC') . ', o.order_id LIMIT 200',
            array_merge([$shopId], $params)
        );
    }

    /** [status => count] for a shop's filter chips. */
    public function countsForShop(int $shopId): array
    {
        $counts = [];
        foreach ($this->all('SELECT status, COUNT(*) AS n FROM orders WHERE shop_id = ? GROUP BY status', [$shopId]) as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        return $counts;
    }

    /** Shop dashboard tiles: placed today, printing, open but unpaid, ready for pickup. */
    public function dashboardCounts(int $shopId): array
    {
        return $this->one(
            "SELECT COALESCE(SUM(created_at >= CURDATE()), 0) AS today,
                    COALESCE(SUM(created_at >= CURDATE() - INTERVAL 1 DAY AND created_at < CURDATE()), 0) AS yesterday,
                    COALESCE(SUM(status = 'pending'), 0) AS pending,
                    COALESCE(SUM(status = 'confirmed'), 0) AS confirmed,
                    COALESCE(SUM(status = 'printing'), 0) AS printing,
                    COALESCE(SUM(payment_status = 'unpaid' AND status IN ('pending','confirmed','printing','ready_for_pickup')), 0) AS unpaid,
                    COALESCE(SUM(status = 'ready_for_pickup'), 0) AS ready
               FROM orders WHERE shop_id = ?",
            [$shopId]
        );
    }

    /**
     * Each of the last 7 days, oldest first: n = orders placed that day, sales = money of orders
     * marked paid that day (by paid_at; refunded ones not counted). A quiet day gives 0 and 0.00.
     */
    public function lastWeekForShop(int $shopId): array
    {
        // seq_0_to_6 is MariaDB's built-in sequence table (one row per day back).
        return $this->all(
            // s has at most one row per day, so MAX(s.sales) is that day's total (ONLY_FULL_GROUP_BY needs an aggregate).
            "SELECT d.day, COUNT(o.order_id) AS n, COALESCE(MAX(s.sales), 0.00) AS sales
               FROM (SELECT CURDATE() - INTERVAL seq DAY AS day FROM seq_0_to_6) d
               LEFT JOIN orders o ON o.shop_id = ? AND o.created_at >= d.day AND o.created_at < d.day + INTERVAL 1 DAY
               LEFT JOIN (SELECT DATE(paid_at) AS day, SUM(total_amount) AS sales FROM orders
                           WHERE shop_id = ? AND payment_status = 'paid' AND paid_at >= CURDATE() - INTERVAL 6 DAY
                           GROUP BY DATE(paid_at)) s ON s.day = d.day
              GROUP BY d.day ORDER BY d.day",
            [$shopId, $shopId]
        );
    }

    private function statusFilter(string $status): array
    {
        if ($status === 'active') {
            return [" AND o.status IN ('pending','confirmed','printing','ready_for_pickup')", []];
        }
        return in_array($status, self::STATUSES, true) ? [' AND o.status = ?', [$status]] : ['', []];
    }

    // ----- changes --------------------------------------------------------------

    /**
     * One status step: changes the row only if it still has the expected status,
     * so a step someone else already made is refused (returns false).
     */
    public function moveStatus(int $orderId, int $shopId, string $from, string $to, ?string $pickupDeadline = null): bool
    {
        return $this->affect(
            'UPDATE orders SET status = ?, pickup_deadline = COALESCE(?, pickup_deadline)
              WHERE order_id = ? AND shop_id = ? AND status = ?',
            [$to, $pickupDeadline, $orderId, $shopId, $from]
        ) === 1;
    }

    /**
     * Payment step with the same "only from the expected value" check. paid_at, method,
     * reference, GCash fee and total are set when it becomes paid ($fee and $total: decimals).
     */
    public function movePayment(int $orderId, string $from, string $to, ?string $method = null, ?string $reference = null,
                                ?string $fee = null, ?string $total = null): bool
    {
        return $this->affect(
            "UPDATE orders SET payment_status = ?, paid_at = IF(? = 'paid', NOW(), paid_at),
                    payment_method = IF(? = 'paid', ?, payment_method), payment_reference = IF(? = 'paid', ?, payment_reference),
                    gcash_fee_amount = IF(? = 'paid', ?, gcash_fee_amount), total_amount = IF(? = 'paid', ?, total_amount)
              WHERE order_id = ? AND payment_status = ?",
            [$to, $to, $to, $method, $to, $reference, $to, $fee, $to, $total, $orderId, $from]
        ) === 1;
    }

    /**
     * The customer's GCash receipt screenshot. Only while a GCash order still waits for
     * its payment, so it can't change after the shop has marked it paid.
     */
    public function setProof(int $orderId, int $customerId, string $storedName): bool
    {
        return $this->affect(
            "UPDATE orders SET payment_proof_file = ?, payment_proof_at = NOW()
              WHERE order_id = ? AND customer_user_id = ? AND payment_method = 'gcash'
                AND payment_status IN ('unpaid', 'failed') AND status IN ('pending', 'confirmed', 'printing', 'ready_for_pickup')",
            [$storedName, $orderId, $customerId]
        ) === 1;
    }

    /** A page correction: the item's counts and money, recomputed by PricingService. */
    public function updateItemCounts(int $itemId, array $c): void
    {
        $this->run(
            'UPDATE order_items SET selected_pages = ?, pages_verified = 1, printed_pages = ?, sheets_used = ?, finishing_total = ?, line_total = ?
              WHERE order_item_id = ?',
            [$c['selected_pages'], $c['printed_pages'], $c['sheets_used'], $c['finishing_total'], $c['line_total'], $itemId]
        );
    }

    public function updateItemFinishing(int $itemId, int $optionId, int $quantity, string $amount): void
    {
        $this->run(
            'UPDATE order_item_finishings SET quantity = ?, amount = ? WHERE order_item_id = ? AND finishing_option_id = ?',
            [$quantity, $amount, $itemId, $optionId]
        );
    }

    public function itemFinishings(int $itemId): array
    {
        return $this->all('SELECT * FROM order_item_finishings WHERE order_item_id = ? ORDER BY finishing_option_id', [$itemId]);
    }

    public function lineTotals(int $orderId): array
    {
        return array_column($this->all('SELECT line_total FROM order_items WHERE order_id = ?', [$orderId]), 'line_total');
    }

    public function updateTotals(int $orderId, string $subtotal, string $discount, string $fee, string $total): void
    {
        $this->run('UPDATE orders SET subtotal = ?, discount_amount = ?, gcash_fee_amount = ?, total_amount = ? WHERE order_id = ?',
            [$subtotal, $discount, $fee, $total, $orderId]);
    }

    public function addCorrection(int $itemId, int $oldPages, int $newPages, int $userId): void
    {
        $this->run(
            'INSERT INTO page_count_corrections (order_item_id, old_pages, new_pages, corrected_by_user_id) VALUES (?, ?, ?, ?)',
            [$itemId, $oldPages, $newPages, $userId]
        );
    }

    // ----- scheduled job --------------------------------------------------------

    /** Ready orders whose deadline is within $hours and that got no reminder yet. */
    public function dueForReminder(int $hours): array
    {
        return $this->all(
            "SELECT order_id FROM orders
              WHERE status = 'ready_for_pickup' AND pickup_reminder_sent_at IS NULL
                AND pickup_deadline > NOW() AND pickup_deadline <= NOW() + INTERVAL ? HOUR",
            [$hours]
        );
    }

    /** Marks the reminder sent; false if another run already did (idempotent). */
    public function markReminderSent(int $orderId): bool
    {
        return $this->affect('UPDATE orders SET pickup_reminder_sent_at = NOW() WHERE order_id = ? AND pickup_reminder_sent_at IS NULL', [$orderId]) === 1;
    }

    public function pastDeadline(): array
    {
        return $this->all("SELECT order_id FROM orders WHERE status = 'ready_for_pickup' AND pickup_deadline <= NOW()");
    }
}
