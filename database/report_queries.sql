-- =====================================================================
-- PrintMo - report queries (Modules 2 and 4, and the admin screens)
-- File: database/report_queries.sql
--
-- These are the real queries behind six app screens. The app runs them
-- through PDO with ? placeholders; here they use @variables so you can run
-- them in phpMyAdmin against the seed data.
--
-- SQL topics used: INNER/LEFT JOIN, GROUP BY + HAVING, scalar and EXISTS
-- subqueries, derived tables (a SELECT inside FROM), ROUND, COALESCE.
-- =====================================================================

USE eprinting;
-- The same session settings as the app's PDO connection (design 3.6).
-- ONLY_FULL_GROUP_BY: every non-aggregated column must be in GROUP BY
-- (MariaDB does not detect functional dependency, so list them all).
SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_ALL_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION',
            time_zone = '+08:00';

SET @customer_user_id = 2;   -- a customer from seed.sql
SET @shop_id          = 1;   -- a shop from seed.sql


-- ---------------------------------------------------------------------
-- R1 - M2-03 Frequently ordered printing services (customer screen)
-- Services this customer ordered in 2 or more completed orders.
-- JOINs + GROUP BY + HAVING; an EXISTS subquery shows the favorite heart.
-- ---------------------------------------------------------------------
SELECT
  s.service_id,
  s.service_name,
  sh.shop_name,
  c.category_name,
  COUNT(DISTINCT o.order_id) AS times_ordered,
  SUM(oi.copies)             AS total_copies,
  MAX(o.created_at)          AS last_ordered,
  EXISTS (SELECT 1
            FROM favorites f
           WHERE f.customer_user_id = @customer_user_id
             AND f.service_id = s.service_id) AS is_favorite
FROM orders o
JOIN order_items        oi ON oi.order_id   = o.order_id
JOIN services           s  ON s.service_id  = oi.service_id
JOIN shops              sh ON sh.shop_id    = s.shop_id
JOIN service_categories c  ON c.category_id = s.category_id
WHERE o.customer_user_id = @customer_user_id
  AND o.status = 'completed'
GROUP BY s.service_id, s.service_name, sh.shop_name, c.category_name
HAVING COUNT(DISTINCT o.order_id) >= 2
ORDER BY times_ordered DESC, last_ordered DESC
LIMIT 5;


-- ---------------------------------------------------------------------
-- R2 - M2-07 Customer transaction history: one row per order
-- The derived table "t" adds up the items of each order first, so the
-- outer query keeps one row per order (no double counting).
-- ---------------------------------------------------------------------
SELECT
  o.order_number,
  sh.shop_name,
  o.created_at,
  t.item_count,
  t.printed_pages,
  o.subtotal,
  o.discount_amount,
  o.total_amount,
  o.status,
  o.payment_status,
  o.paid_at
FROM orders o
JOIN shops sh ON sh.shop_id = o.shop_id
JOIN (SELECT order_id,
             COUNT(*)           AS item_count,
             SUM(printed_pages) AS printed_pages
        FROM order_items
       GROUP BY order_id) t ON t.order_id = o.order_id
WHERE o.customer_user_id = @customer_user_id
ORDER BY o.created_at DESC;


-- ---------------------------------------------------------------------
-- R3 - M2-07 Customer transaction history: totals per month
-- Paid orders per month (derived table "m"). The scalar subquery gives
-- the customer's average paid order, shown next to each month.
-- ---------------------------------------------------------------------
SELECT
  m.month,
  m.paid_orders,
  m.amount_paid,
  ROUND(m.amount_paid / m.paid_orders, 2) AS average_order,
  (SELECT ROUND(AVG(o2.total_amount), 2)
     FROM orders o2
    WHERE o2.customer_user_id = @customer_user_id
      AND o2.payment_status = 'paid') AS average_order_all_time
FROM (SELECT DATE_FORMAT(o.paid_at, '%Y-%m') AS month,
             COUNT(*)            AS paid_orders,
             SUM(o.total_amount) AS amount_paid
        FROM orders o
       WHERE o.customer_user_id = @customer_user_id
         AND o.payment_status = 'paid'
       GROUP BY DATE_FORMAT(o.paid_at, '%Y-%m')) m
ORDER BY m.month DESC;


-- ---------------------------------------------------------------------
-- R4 - M4-11 Merchant earnings per month (merchant screen)
-- Earnings = completed AND paid orders, minus the commission rate saved
-- on each order (Q9). Derived table "e" works per order; the outer
-- query groups by month. HAVING hides months with no net earnings.
-- ---------------------------------------------------------------------
SELECT
  e.month,
  COUNT(*)          AS completed_orders,
  SUM(e.total)      AS gross_sales,
  SUM(e.commission) AS commission,
  SUM(e.total - e.commission) AS net_earnings
FROM (SELECT DATE_FORMAT(o.paid_at, '%Y-%m') AS month,
             o.total_amount AS total,
             ROUND(o.total_amount * o.commission_pct / 100, 2) AS commission
        FROM orders o
       WHERE o.shop_id = @shop_id
         AND o.status = 'completed'
         AND o.payment_status = 'paid') e
GROUP BY e.month
HAVING SUM(e.total - e.commission) > 0
ORDER BY e.month DESC;


-- ---------------------------------------------------------------------
-- R5 - M4-11 Merchant balance (merchant screen + payout request check)
-- LEFT JOIN to a derived table of earnings, so a shop with no sales
-- still gets a row with 0. Subqueries add up the payouts.
-- available = net earnings - paid payouts - payouts still requested.
-- ---------------------------------------------------------------------
SELECT
  sh.shop_id,
  sh.shop_name,
  COALESCE(e.net_earnings, 0) AS net_earnings,
  (SELECT COALESCE(SUM(p.amount), 0) FROM merchant_payouts p
    WHERE p.shop_id = sh.shop_id AND p.status = 'paid')      AS paid_out,
  (SELECT COALESCE(SUM(p.amount), 0) FROM merchant_payouts p
    WHERE p.shop_id = sh.shop_id AND p.status = 'requested') AS requested,
  COALESCE(e.net_earnings, 0)
    - (SELECT COALESCE(SUM(p.amount), 0) FROM merchant_payouts p
        WHERE p.shop_id = sh.shop_id)                         AS available_balance
FROM shops sh
LEFT JOIN (SELECT o.shop_id,
                  SUM(o.total_amount - ROUND(o.total_amount * o.commission_pct / 100, 2)) AS net_earnings
             FROM orders o
            WHERE o.status = 'completed'
              AND o.payment_status = 'paid'
            GROUP BY o.shop_id) e ON e.shop_id = sh.shop_id
WHERE sh.shop_id = @shop_id;


-- ---------------------------------------------------------------------
-- R6 - Admin reports: platform totals per month (admin screen)
-- The same money rule as R4 (completed and paid orders, commission saved
-- on each order), for all shops. Derived table "e" works per order.
-- ---------------------------------------------------------------------
SELECT
  e.month,
  COUNT(*)                  AS completed_orders,
  COUNT(DISTINCT e.shop_id) AS shops,
  SUM(e.total)              AS gross_sales,
  SUM(e.commission)         AS commission,
  SUM(e.total - e.commission) AS shop_earnings
FROM (SELECT DATE_FORMAT(o.paid_at, '%Y-%m') AS month,
             o.shop_id,
             o.total_amount AS total,
             ROUND(o.total_amount * o.commission_pct / 100, 2) AS commission
        FROM orders o
       WHERE o.status = 'completed'
         AND o.payment_status = 'paid') e
GROUP BY e.month
ORDER BY e.month DESC;


-- ---------------------------------------------------------------------
-- R7 - Admin overview: what waits for the admin right now (admin screen)
-- One row of scalar subqueries, so each count reads its own table.
-- ---------------------------------------------------------------------
SELECT
  (SELECT COUNT(*) FROM customer_profiles WHERE verification_status = 'unverified') AS customers_waiting,
  (SELECT COUNT(*) FROM shops WHERE verification_status = 'pending')                 AS shops_waiting,
  (SELECT COUNT(*) FROM merchant_payouts WHERE status = 'requested')                 AS payouts_requested,
  (SELECT COALESCE(SUM(amount), 0) FROM merchant_payouts WHERE status = 'requested') AS payouts_requested_amount,
  (SELECT COUNT(*) FROM users WHERE is_active = 1)                                   AS active_accounts,
  (SELECT COUNT(*) FROM orders
    WHERE status IN ('pending','confirmed','printing','ready_for_pickup'))           AS open_orders;
