# PrintMo: Phase 2 Design

Status: delivered 2026-12-06, waiting for approval.
Files: `database/schema.sql`, `database/app_user.sql`, `database/report_queries.sql`, and this document.
Stack: PHP 8.2 (OOP, no framework), MariaDB 10.4, Bootstrap 5, vanilla JS, XAMPP on Windows 11.

## 1. Approved rules this design follows (Phase 1)

| Topic | Rule |
|---|---|
| Scope | One developer builds Modules 1, 2, 3, 4, 5, 7, 8, 10. Approved by the instructor. |
| Roles | Customer (student, faculty or staff), merchant (one shop), shop staff (one shop), admin (approval screens only). |
| Cart | One cart per shop. A customer can keep items from several shops; the cart page groups them by shop and each shop is checked out as its own order. |
| Discount | Each shop sets `student_discount_pct` and `faculty_staff_discount_pct` (default 0). It is applied by customer type at checkout. No promo codes. |
| Payment | Pay at pickup. The shop marks paid or failed. No payment gateway. Completing an order requires `payment_status = 'paid'`. |
| Stock | Deducted when the shop confirms. Restored only when an order is cancelled while `confirmed`. Cancelling during printing, or an unclaimed order, restores nothing. |
| Page counts | Unverified counts (failed detection, and every photocopy item) block "confirmed" until the shop confirms or corrects them. Every correction is audited. |
| Uploads | 20 MB per file, at most 5 files per upload. PDF, DOCX, JPG, PNG. |
| Files | Print documents: the customer + staff of the shop on the order. Verification images: the owner + admin. |
| Pickup | Deadline 3 days after ready. Reminder 24 hours before. After that, the order is marked unclaimed. |
| Expiry | Files are deleted 30 days after the order is completed or cancelled. Files never attached to an order are deleted after 7 days. |
| Security | Lock for 15 minutes after 5 failed logins. Admin-assisted password reset. Commission 0%, kept in config. |

## 2. Folder structure

```
C:\xampp\eprinting\
├── public/                  only web-reachable folder (Apache Alias /printmo)
│   ├── index.php            front controller: every request starts here
│   ├── .htaccess            sends every non-file URL to index.php
│   └── assets/              css/, js/, img/, vendor/bootstrap (local copy)
├── app/
│   ├── Config/              config.php (git-ignored), config.example.php
│   ├── Core/                Router, Database, Session, Csrf, Validator, View, Auth, Request
│   ├── Middleware/          RequireLogin, RequireRole
│   ├── Controllers/         one per screen area; Merchant/ and Admin/ subfolders
│   ├── Models/              SQL only, one class per main table
│   ├── Services/            business rules (list below)
│   └── Views/               layouts/, partials/, one folder per module
├── storage/                 NOT web-reachable
│   ├── uploads/documents/   print documents (random names)
│   ├── uploads/verification/ school ID and permit photos
│   └── logs/app.log
├── database/                schema.sql, seed.sql, app_user.sql, report_queries.sql
│   └── tests/               run_tests.sh + testdata.sql (database tests, on eprinting_test only)
├── scripts/scheduled_tasks.php   reminders, unclaimed orders, file expiry (CLI)
├── tests/                   PHPUnit, Services only
├── docs/                    this design, setup notes
├── composer.json, composer.lock  (vendor/ is git-ignored)
└── README.md                setup steps
```

**Why the Alias:** Apache serves only `public/`. `app/`, `storage/` and the config live outside the web folder, so they stay unreachable even if an `.htaccess` file is deleted.

**Autoloading:** Composer PSR-4, with `App\` mapped to `app/`. For example, `App\Services\PricingService` is in `app/Services/PricingService.php`. There is no hand-written autoloader.

**Services**, where every business rule lives:

| Service | Job |
|---|---|
| PricingService | Pages, sheets, finishing fees, line total, discount and total. The only place the formula exists. |
| PageRange | Parses `1-5, 8, 10-12` and counts unique pages. Validated against the page count. |
| OrderService | Checkout transaction, status changes (the lifecycle table in §6), cancellation rules, page corrections |
| OrderNumber | Formats `EPS-YYYYMMDD-000123` |
| PaymentService | Mark paid, failed or refunded. The one class a payment gateway would replace. |
| StockService | Deduct at confirm, restore on cancel at confirmed, manual adjustments. Writes the stock ledger. |
| CartService | Add, edit and remove items, one cart per shop, availability flags |
| EstimateService | Estimated completion time inside opening hours |
| FileStorageService | Upload checks, random names, page detection (pdfparser, DOCX `docProps/app.xml`), access rules, expiry |
| NotificationService | `notify(userId, type, title, message, ?orderId)`: writes one notification row |
| AuthService | Login with lockout, logout, password change, reset tokens, activity log |
| PayoutService | Balance check (report R5) and payout requests |

PHPUnit tests: PricingService, PageRange, the OrderService cancellation rules and OrderNumber. Only these, as approved.

## 3. Database

### 3.1 Tables (29) and view (1)

| Module | Tables |
|---|---|
| 1 Customers and accounts | `users`, `customer_profiles`, `verification_files`, `account_activity_logs`, `password_reset_tokens` |
| 4 Shops | `shops`, `shop_operating_hours`, `shop_staff`, `merchant_payouts` |
| 5 Catalog | `service_categories`, `paper_sizes`, `paper_types`, `services`, `service_prices`, `finishing_options`, `shop_paper_stock`, `stock_adjustments` |
| 7 Files | `documents` (print documents). Verification images are in `verification_files`. |
| 8 Cart | `carts`, `cart_items`, `cart_item_finishings`, `favorites` and `shop_ratings` (Module 2) |
| 10 Orders | `orders`, `order_items`, `order_item_finishings`, `page_count_corrections`, `order_status_history` |
| 3 Notifications | `notifications` |
| View | `v_orderable_options`: the "can be ordered now" rule, written once |

### 3.2 Relationships (ERD)

```mermaid
erDiagram
  users ||--o| customer_profiles : "has (customers)"
  users ||--o{ verification_files : uploads
  verification_files ||--o| customer_profiles : "is ID photo of"
  users ||--o| shops : "owns (merchant)"
  verification_files ||--o| shops : "is permit of"
  shops ||--o{ shop_operating_hours : "open on"
  shops ||--o{ shop_staff : employs
  users ||--o| shop_staff : "works as"
  shops ||--o{ services : offers
  service_categories ||--o{ services : groups
  services ||--o{ service_prices : "priced by"
  paper_sizes ||--o{ service_prices : ""
  paper_types ||--o{ service_prices : ""
  shops ||--o{ finishing_options : offers
  shops ||--o{ shop_paper_stock : stocks
  shop_paper_stock ||--o{ stock_adjustments : "ledger of"
  users ||--o{ documents : uploads
  users ||--o| carts : has
  shops ||--o{ carts : "cart is for"
  carts ||--|{ cart_items : contains
  service_prices ||--o{ cart_items : chosen
  documents ||--o{ cart_items : "printed in"
  cart_items ||--o{ cart_item_finishings : with
  finishing_options ||--o{ cart_item_finishings : ""
  users ||--o{ orders : places
  shops ||--o{ orders : receives
  orders ||--|{ order_items : contains
  documents ||--o{ order_items : "printed in"
  order_items ||--o{ order_item_finishings : with
  order_items ||--o{ page_count_corrections : "audited by"
  orders ||--|{ order_status_history : "timeline"
  orders ||--o{ stock_adjustments : causes
  shops ||--o{ merchant_payouts : requests
  users ||--o{ notifications : receives
  orders ||--o{ notifications : about
  users ||--o{ favorites : likes
  services ||--o{ favorites : ""
  users ||--o{ shop_ratings : rates
  shops ||--o{ shop_ratings : ""
  users ||--o{ account_activity_logs : "history of"
  users ||--o{ password_reset_tokens : "reset by"
```

Cardinality in words:
- A user has at most one customer profile and owns at most one shop.
- A shop has many services, and a service has many price options.
- A customer has at most one cart per shop.
- An order has one or more items, and always at least one status row.

### 3.3 Constraints: rules the database enforces itself

All 53 checks below were run (see §11).

- **UNIQUE:**
  - Email; case is ignored, so `JUAN@X` equals `juan@x`.
  - School ID number, shop name, and order number.
  - One shop per owner, and one cart per customer and shop.
  - One price per size + type + color + sides of a service.
  - One stock row per shop + size + type.
  - Each status at most once per order, so a double click can't log a step twice.
- **CHECK:**
  - Phone is `+639XXXXXXXXX`. A Maps link must start with `https://`.
  - Discounts are 0–100. A closing time comes after the opening time. Weekdays are 1–7.
  - A price is above 0. Copies are 1–100.
  - A cart item has **either** a document **or** typed pages, never both and never neither.
  - An image document is always 1 verified page.
  - total = subtotal − discount.
  - **completed ⇒ paid** (rule 4, also enforced in OrderService).
  - ready_for_pickup ⇒ it has a deadline. paid ⇒ it has `paid_at`. sheets ≤ printed pages.
  - Cancelling needs a reason. Only the scheduled job may write a status row with no user, and only "unclaimed".
  - Stock adjustments: a manual one has no order, an automatic one has an order, the reason can't be blank, and the change can't be 0.
  - A reset link lasts at most 1 hour.
  - A paid payout has an admin and a time.
- **Stock never below zero:** StockService deducts with a conditional UPDATE and checks the row count (§6). `sheets_on_hand` is also `INT UNSIGNED`, so a subtraction below 0 fails with error 1690. That error is only a last line of defense; a user never sees it.
- **Foreign keys:**
  - All are `RESTRICT`, so you can't delete a document that an order uses (error 1451).
  - Only the cart rows use `CASCADE`: deleting a cart deletes its items.
  - Rows are switched off (`is_active`, `is_available`), never deleted.

**One rule stays in PHP.** "This user really is a merchant" can't be a CHECK, because it compares two tables. Services check those rules.

### 3.4 Normalization (3NF) and intentional copies

- **3NF:** each non-key column depends only on its table's key.
  - Lists (categories, paper sizes and types) are separate tables.
  - Hours, staff, prices and stock are child tables.
  - There are no repeating groups and no comma lists.
  - `page_selection` (`1-5, 8`) is the customer's input text, stored as typed. The counted result is `selected_pages`.
- **Intentional copies (snapshots)** in `order_items`, `order_item_finishings` and `orders`:
  - The service name, specs, price per page, finishing prices and quantities.
  - `customer_type`, `discount_pct` and `commission_pct`.
  - **Why:** an old order must never change when a shop edits prices, discounts or names later, or when the platform changes its commission.
- **Stored results:** `printed_pages`, `sheets_used`, `finishing_total` and `line_total` are stored. PricingService writes them, so the formula lives in one place, as §6 of the prompt requires. The database only checks simple rules on them.

### 3.5 Indexes (besides primary keys, UNIQUE keys and foreign keys)

| Index | Used by |
|---|---|
| `orders (customer_user_id, created_at)` | Customer order lists, history, reports R1–R3 |
| `orders (shop_id, status, created_at)` | Shop order list filtered by status, earnings R4/R5 |
| `orders (status, pickup_deadline)` | The reminder and unclaimed job |
| `notifications (user_id, is_read, created_at)` | Unread badge, newest-first list |
| `documents (owner_user_id, uploaded_at)` | "Recently uploaded" (M2-04) |
| `customer_profiles (verification_status, created_at)`, `shops (verification_status, created_at)` | The admin's waiting lists |
| `merchant_payouts (status, requested_at)`, `(shop_id, status)` | The admin's "to pay" list, the shop balance |
| `stock_adjustments (shop_id, paper_size_id, paper_type_id, created_at)` | Stock history per paper |
| `account_activity_logs (user_id, created_at)` | Account history (M1-10) |

### 3.6 Connection settings: SQL mode and time zone

When the PDO connection opens, `Database` runs one statement:
```sql
SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_ALL_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION',
            time_zone = '+08:00';
```
`report_queries.sql` starts with the same statement, so phpMyAdmin runs it exactly like the app.
- **ONLY_FULL_GROUP_BY:**
  - MariaDB refuses a GROUP BY query that would return a random value for a column (error 1055).
  - MariaDB doesn't detect functional dependency (MySQL 8 does). So every query lists **every** non-aggregated column in GROUP BY, even ones that depend on the key, such as `shop_name` next to `shop_id`.
- **Why the SQL mode is set in the app:**
  - XAMPP's `my.ini` sets `sql_mode=NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`, with **no strict mode**. I checked it on 2026-12-06.
  - Without strict mode, MariaDB silently changes bad data: a wrong ENUM value becomes `''`, and text that is too long is cut off. It only warns.
  - Setting the mode on every connection means the app behaves the same on any server, whatever its `my.ini` says.
- **Time zone:**
  - It is an offset, not a zone name, because XAMPP's MariaDB has no time zone tables.
  - PHP uses `Asia/Manila`, which is +08:00 with no daylight saving, so MariaDB and PHP agree.
  - Tested: `NOW()` = UTC + 8 hours.
- **`schema.sql`** sets its own strict session mode (`STRICT_TRANS_TABLES` with `ONLY_FULL_GROUP_BY`). For InnoDB tables it is the same as `STRICT_ALL_TABLES`, because every table here is InnoDB.

## 4. Routes (front controller)

Every URL starts with `/printmo`. `{id}` must be a whole number. Every POST checks the upload size first, then the CSRF token (§8).

| Area | Routes |
|---|---|
| Public | `GET /` · `GET /terms` · `GET /privacy` · `GET,POST /login` · `GET /login/customer` · `GET /login/merchant` · `GET /admin/login` · `GET /forgot-password` · `POST /logout` · `GET,POST /register` (customer) · `GET,POST /shop-register` (merchant + shop) · `GET,POST /reset-password?token=` |
| Customer: browse | `GET /shops` · `GET /shops/{id}` · `GET /services/{id}` (configure an item) · `POST /favorites/{serviceId}` (toggle) · `GET /favorites` |
| Customer: files | `GET /documents` · `POST /documents` (1–5 files) · `POST /documents/{id}/delete` · `GET /files/documents/{id}` (preview or download) |
| Customer: cart and checkout | `GET /cart` · `POST /cart/items` · `POST /cart/items/{id}` (edit) · `POST /cart/items/{id}/file` (replace) · `POST /cart/items/{id}/delete` · `GET /checkout` · `POST /checkout` |
| Customer: orders and activity | `GET /orders` · `GET /orders/{id}` · `POST /orders/{id}/cancel` · `POST /orders/{id}/reorder` · `POST /orders/{id}/rating` (1–5 stars for the shop, completed orders only) · `GET /activity` (printing history, frequent services, transactions R1–R3) |
| Customer: account | `GET,POST /profile` · `POST /profile/password` · `POST /profile/school-id` · `GET /profile/history` |
| Everyone logged in | `GET /notifications` · `POST /notifications/{id}/read` · `POST /notifications/read-all` |
| Shop (merchant + staff) | `GET /shop/dashboard` · `GET /shop/orders` · `GET /shop/orders/{id}` · `POST /shop/orders/{id}/status` · `POST /shop/orders/{id}/cancel` · `POST /shop/orders/{id}/payment` · `POST /shop/order-items/{id}/pages` · `GET /files/documents/{id}` |
| Merchant only | `GET,POST /shop/profile` · `GET,POST /shop/details` (info, address, discounts, time settings) · `GET,POST /shop/hours` · `GET,POST /shop/services` and `/shop/services/{id}` (prices) · `GET,POST /shop/finishing` · `GET /shop/stock` · `POST /shop/stock/adjust` · `GET,POST /shop/staff` · `POST /shop/staff/{id}/toggle` · `GET /shop/transactions` · `GET /shop/earnings` · `POST /shop/payouts` |
| Admin | `GET /admin/customers` · `POST /admin/customers/{id}/verify`, `/reject` · `GET /admin/shops` · `POST /admin/shops/{id}/verify`, `/reject`, `/toggle` · `GET /admin/users` · `POST /admin/users/{id}/toggle`, `/reset-link` · `GET /admin/payouts` · `POST /admin/payouts/{id}/paid` · `GET /files/verification/{id}` |

## 5. Role and permission matrix

Y = allowed. "Own" = only rows the query proves belong to you (IDOR check). Shop staff and the merchant see only their own shop.

| Action | Customer | Merchant | Shop staff | Admin |
|---|---|---|---|---|
| Browse shops and services | Y | – | – | – |
| Cart, checkout, cancel own pending/confirmed order | Y (verified only for checkout) | – | – | – |
| Own orders, history, favorites, reorder | Y own | – | – | – |
| Upload, preview, delete own documents | Y own | – | – | – |
| Download print documents of an order | own | own shop | own shop | **no** |
| Open verification images | own | own permit | – | Y |
| View shop orders, change status, mark paid/failed | – | Y | Y | – |
| Confirm or correct page counts | – | Y | Y | – |
| Cancel an order (with reason) | own, pending/confirmed | before ready | before ready | – |
| Services, prices, finishing, hours, shop details, discounts | – | Y | – | – |
| Stock: view | – | Y | Y | – |
| Stock: manual adjustment (with reason) | – | Y | – | – |
| Staff accounts | – | Y | – | – |
| Transactions, earnings, payout request | – | Y | – | – |
| Verify or reject customers and shops | – | – | – | Y |
| Activate or deactivate users and shops | – | – | – | Y |
| Reset link, mark payout paid | – | – | – | Y |
| Notifications | own | own | own | own |

Deactivated accounts can't log in (checked at login and on every request). Unverified customers can browse and fill a cart, but can't check out. A merchant whose shop is pending can only see their application status.

## 6. Order lifecycle

```
pending ──► confirmed ──► printing ──► ready_for_pickup ──► completed
   │            │             │               │
   └► cancelled └► cancelled  └► cancelled    └► unclaimed  (job, after the deadline)
```

| From → to | Who | Conditions | Side effects |
|---|---|---|---|
| (new) → pending | customer | Checkout transaction (§7) | Order number. Notifications: "order placed" to the customer, "new order" to the shop. |
| pending → confirmed | merchant/staff | **No item has unverified pages.** Enough paper for every item. | Deducts `sheets_used` from stock with a conditional UPDATE (see below), plus a ledger row. "Confirmed" notification. A low-stock notification if it falls to the threshold. |
| pending → cancelled | customer / merchant / staff | Reason required (the customer's default text is "Cancelled by customer") | Nothing to restore. Notification to the other side. |
| confirmed → printing | merchant/staff | – | "Printing progress" notification. An optional progress note goes in the history note. |
| confirmed → cancelled | customer / merchant / staff | Reason | **Restores the paper**, plus a ledger row. Notification. |
| printing → ready_for_pickup | merchant/staff | – | `pickup_deadline` = now + 3 days. Notification with the address, hours and deadline. |
| printing → cancelled | merchant/staff | Reason | **Restores nothing** (the paper may be used). Notification. |
| ready_for_pickup → completed | merchant/staff | **`payment_status = 'paid'`** (OrderService + CHECK) | "Completed" notification. Counts toward earnings. |
| ready_for_pickup → unclaimed | scheduled job | Deadline passed | Restores nothing. Notifications to both sides. |

- **Every transition:** one conditional `UPDATE ... WHERE order_id = ? AND shop_id = ? AND status = <expected>`. If 0 rows change, the step is refused, because someone else already changed the order.
- **Every transition also writes** an `order_status_history` row (who, when, from, to, note) and calls NotificationService, all in one transaction.
- **Stock deduction at confirm (StockService):**
  1. Add up `sheets_used` per paper size + type over all items of the order.
  2. For each paper, in a fixed order (size ID, then type ID, so two confirms can't deadlock), run:
     ```sql
     UPDATE shop_paper_stock
        SET sheets_on_hand = sheets_on_hand - ?
      WHERE shop_id = ? AND paper_size_id = ? AND paper_type_id = ?
        AND sheets_on_hand >= ?
     ```
  3. If the row count is 0, there isn't enough paper. Throw "Not enough paper", and the whole confirm is rolled back: the order stays pending and no stock changes.
  4. Otherwise, write the ledger row.

  The check and the subtraction are one statement, so two staff confirming at the same moment can't both take the last sheets. Error 1690 is a last line of defense only.
- **Not enough paper (the last-paper race):** when a confirm fails because of stock, the order page shows "Not enough paper: needs N sheets of <size> <type>, the shop has M", with two choices:
  1. **Restock:** opens the stock adjustment form (merchant only; the reason is required). After restocking, confirm again.
  2. **Cancel, with the reason "Out of paper":** pending → cancelled. Nothing was deducted, so nothing is restored. The customer is notified automatically by the normal cancellation notification.

  Shop staff can't adjust stock, so they see choice 2 and the message "Ask the shop owner to restock."
- **Payment status:**
  - `unpaid → paid` or `failed`, set by merchant/staff.
  - `failed → paid` (the customer pays later).
  - `paid → refunded` only when a paid order is cancelled. That's a record only; no money moves.
  - Each change sends the payment notification.
- **Page correction (Q13):**
  - Allowed only while the order is pending.
  - It updates `selected_pages`, `printed_pages`, `sheets_used`, the per-sheet finishing and the totals. PricingService recomputes them.
  - It writes a `page_count_corrections` row, sets `pages_verified = 1` and notifies the customer, who may cancel.

## 7. Pricing formula (PricingService)

```
selected_pages = unique pages in page_selection (all pages if empty);
                 photocopying: the typed page count
printed_pages  = selected_pages × copies                                       → PRICE
sheets_used    = (double-sided ? ceil(selected_pages / 2) : selected_pages) × copies → STOCK, per_sheet fees
finishing fee  = unit_price × copies        (per_copy, e.g. staple, binding)
               = unit_price × sheets_used   (per_sheet, e.g. lamination)
line_total     = printed_pages × price_per_page + Σ finishing fees
subtotal       = Σ line_total
discount_pct   = shop.student_discount_pct          if customer_type = student
                 shop.faculty_staff_discount_pct    if faculty or staff
discount       = round(subtotal × discount_pct / 100), half up, to the centavo
total          = subtotal − discount
```

**Worked example (it becomes a PHPUnit test):**
- The order: 5 pages, double-sided, 2 copies, ₱1.75 per page, lamination at ₱15 per sheet.
- Pages and sheets: printed_pages = 10 and sheets_used = ceil(5/2) × 2 = **6**.
- Line total: ₱17.50 + ₱90.00 = ₱107.50.
- Student discount at 10%: ₱10.75, so the total is ₱96.75.

**Odd counts:** 1 page double-sided = 1 sheet; 3 pages = 2 sheets; 7 pages × 3 copies = 12 sheets.

**Money inside PHP is a whole number of centavos.** For example, "1.75" becomes 175, so there are no float rounding errors. It goes back to `DECIMAL(10,2)` at the database.

**Where it runs:** when an item is added, on every cart view, inside the checkout transaction, at quick reorder, and on page corrections. A price or page count from the browser is never used.

**Estimated completion (EstimateService):**
- The minutes: minutes = `prep_minutes` + ceil(total printed pages × `minutes_per_100_pages` / 100) + the `extra_minutes` of each chosen finishing option.
- The time: count those minutes forward from now, only inside the shop's opening hours. If the shop is closed now, start at the next opening.
- It is shown as "about …", and stored in `orders.estimated_ready_at`.

**Checkout transaction (OrderService):**
1. Lock the cart (`SELECT … FOR UPDATE`).
2. Check that the customer is verified and active.
3. Check every item against `v_orderable_options` and the stock.
4. Price everything with PricingService.
5. Insert the order (with the snapshots), its items and the finishing rows.
6. Set the order number.
7. Write the "pending" history row and the notifications.
8. Delete the cart.

If any step fails, everything is rolled back.

## 8. Files (FileStorageService)

- **Checks, in order:**
  1. In the front controller, before the CSRF check: `CONTENT_LENGTH` > `post_max_size` → the message "Upload too large: at most 5 files of 20 MB each." PHP empties `$_POST` and `$_FILES` in that case, so a CSRF error would mislead.
  2. CSRF.
  3. The upload error code of each file.
  4. Size ≤ 20 MB.
  5. The finfo MIME type and the extension must agree.
  6. A random name (`bin2hex(random_bytes(16))` + extension).
  7. Move the file.
  8. Insert the row. If the insert fails, delete the file.
- **Page detection:** images = 1 (verified). PDF uses `smalot/pdfparser`. DOCX reads the `<Pages>` value in `docProps/app.xml` (needs the zip extension).
  - If detection fails (a locked or damaged PDF, or a DOCX with no count), the customer types the count and `page_count_verified = 0`.
- **Preview and download:** only through `GET /files/documents/{id}` or `/files/verification/{id}`.
  - The controller checks access (the matrix in §5), then sends the file with `X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`.
  - PDF and images open inline; DOCX downloads.
  - Uploaded files are never executed or included.
- **Expiry** (`scripts/scheduled_tasks.php`):
  - It deletes the file and sets `documents.file_deleted_at`. The row stays, so old orders still show the file name.
  - Quick reorder skips expired files and tells the customer to upload them again.

## 9. Security design

- **Sessions:**
  - Custom cookie name; `HttpOnly`, `SameSite=Lax` and strict mode, set in code, because php.ini has them off.
  - `session_regenerate_id(true)` at login. Logout is POST-only and destroys the session.
- **Login lockout:**
  - Each failed login adds 1 to `users.failed_login_count`. At 5, `locked_until` = now + 15 minutes.
  - The message is the same for a wrong email and a wrong password.
  - Failures are logged in `account_activity_logs`.
- **Reset:**
  - The admin creates a link with `bin2hex(random_bytes(32))` and sees it once.
  - The database keeps only its SHA-256 hash. It lasts at most 1 hour (CHECK) and works once (`used_at`).
- **CSRF:** one token per session, checked with `hash_equals` on every POST.
- **XSS:** `e()` escapes all output.
- **SQL injection:** PDO with real prepared statements (`ATTR_EMULATE_PREPARES = false`). No SQL is built from user text.
- **Connection:** the strict SQL mode and the +08:00 time zone are set on every connection (§3.6), so the app doesn't depend on `my.ini`.
- **Secrets:**
  - `app/Config/config.php`, env-style files, `vendor/`, uploads and logs are in `.gitignore`, which was created before the first commit.
  - The repository has only placeholders: `config.example.php`, and `CHANGE_ME` in `app_user.sql`.
- **IDOR:**
  - Every query that takes an ID also filters by the owner: `customer_user_id = ?`, or `shop_id = ?` of the logged-in merchant or staff member.
  - Not found and not yours give the same 404.
- **Errors:** `display_errors` is off in the app. Errors go to `storage/logs/app.log` with a reference code, and stack traces never contain arguments (no passwords in logs).
- **Database account:** the app connects as `eprinting_app`, which has only SELECT, INSERT, UPDATE and DELETE on `eprinting` (§10).

## 10. App database account

`database/app_user.sql`, run as root in phpMyAdmin after `schema.sql`:
- `DROP USER IF EXISTS 'printmo_app'@'localhost';` removes the leftover account of the earlier, separate PrintMo project (`htdocs/printmo`); this app uses `eprinting_app`.
- It creates `eprinting_app@localhost` with `SELECT, INSERT, UPDATE, DELETE ON eprinting.*`, and nothing else.
- **Before you run it:** replace `CHANGE_ME`, and use the same password in `app/Config/config.php`.
- Tested:
  - The account can read.
  - `CREATE` and `DROP` fail with error 1142.
  - Another database fails with error 1044.

## 11. Report queries (`database/report_queries.sql`)

These are real screens from your modules, and they are used by the app:

| Query | Screen | SQL topics |
|---|---|---|
| R1 Frequently ordered services | Customer → Activity (M2-03) | 5-table JOIN, GROUP BY, **HAVING** ≥ 2 orders, **EXISTS subquery** (favorite heart) |
| R2 Transaction history | Customer → Activity (M2-07) | JOIN to a **derived table** that sums the items per order first (no double counting) |
| R3 Totals per month | Customer → Activity (M2-07) | **Derived table** per month + **scalar subquery** (all-time average) |
| R4 Earnings per month | Merchant → Earnings (M4-11) | **Derived table** per order (commission), GROUP BY month, **HAVING** |
| R5 Balance | Merchant → Earnings + payout check (M4-11) | **LEFT JOIN** to a derived table (a shop with no sales gets 0), 3 **scalar subqueries**, COALESCE |
| R6 Platform totals per month | Admin → Reports | **Derived table** per order (commission, same rule as R4), GROUP BY month, COUNT(DISTINCT) |
| R7 Overview | Admin → Overview | One row of 6 **scalar subqueries**, COALESCE |

On test data, these gave the expected numbers:
- R1: 3 orders, 4 copies, marked favorite.
- R3: November 87.97, average 35.32.
- R4: December net 17.10 after the 5% commission.
- R5: 105.07 − 50.00 − 20.00 = **35.07**.
- R6: December 1 order, commission 0.90; November 2 orders, no commission.
- R7: 1 customer and 1 shop waiting, 1 payout of 20.00, 6 active accounts, 1 open order.

## 12. Setup steps for README (Phase 3)

1. **php.ini** (`C:\xampp\php\php.ini`):
   - Remove the `;` before `extension=zip`.
   - Set `post_max_size=110M`. That's 5 × 20 MB plus room for the form.
   - Keep `upload_max_filesize` at 20M or more, and `max_file_uploads` at 5 or more.
2. **httpd.conf** (`C:\xampp\apache\conf\httpd.conf`), add at the end:
   ```
   Alias /printmo "C:/xampp/eprinting/public"
   <Directory "C:/xampp/eprinting/public">
       AllowOverride All
       Require all granted
   </Directory>
   ```
3. Restart Apache in the XAMPP Control Panel.
4. Install Composer, then in `C:\xampp\eprinting` run `composer install`.
5. In phpMyAdmin, import `schema.sql` and then `seed.sql`. Edit the password in `app_user.sql`, then run it.
6. Copy `app/Config/config.example.php` to `config.php` and fill in the database password.
7. Open http://localhost/printmo/.
8. Windows Task Scheduler: run `C:\xampp\php\php.exe C:\xampp\eprinting\scripts\scheduled_tasks.php` every 15 minutes.

## 13. Verification performed (2026-12-06)

These ran on a **throwaway** MariaDB 10.4.32 server, port 3310, with its data in a temp folder. That server is now stopped. The live XAMPP database was not touched.

```
schema.sql            tables_created = 28, views_created = 1
app_user.sql          GRANT SELECT, INSERT, UPDATE, DELETE ON `eprinting`.* TO `eprinting_app`@`localhost`
schema.sql re-run     ERROR 1007 database exists (nothing changed)
constraint + report tests   53 passed, 0 failed
```

**Re-run after the review fixes:** the session uses the app's SQL mode and time zone (§3.6). The original 53 checks were run again, plus 4 new ones: 3 conditional stock deductions and 1 demo of XAMPP's non-strict mode.
```
RESULT: 57 passed, 0 failed
.gitignore check   committed: .gitignore, config.example.php, app_user.sql, the 2 .gitkeep files
                   ignored:   config.php, .env, .env.local, prod.env, vendor/, uploads, app.log
```
**Repo test script (`database/tests/run_tests.sh`):**
- Run it with `bash database/tests/run_tests.sh` from Git Bash. Use `PORT=` for another port.
- Rerun it after every change to `schema.sql`.

What it does:
1. Copies `schema.sql` with the database name replaced by `eprinting_test`. It stops if the copy still names `eprinting`.
2. Stops if `eprinting_test` or `eprinting_test_app` already exists.
3. Creates the temporary account with the GRANT line read from `app_user.sql`, and a new random password.
4. Runs all tests under the app's session settings.
5. Drops only `eprinting_test` and `eprinting_test_app`.
6. Compares a checksum of `eprinting` before and after the run.

Run on the throwaway server (port 3310), where an `eprinting` database with data already existed:
```
eprinting before: exists, checksum 63dd6d25b5d3b309
RESULT: 60 passed, 0 failed     (57 + mode active + ONLY_FULL_GROUP_BY refuses a loose GROUP BY + report session mode)
dropped account eprinting_test_app
dropped database eprinting_test
eprinting after:  exists, checksum 63dd6d25b5d3b309
eprinting unchanged: yes
guard check: with a leftover eprinting_test -> "STOPPED: eprinting_test already exists", exit 2, nothing dropped
```
**Run against XAMPP's real MariaDB (port 3306), 2026-12-06, after setup:** `RESULT: 60 passed, 0 failed`; `eprinting unchanged: yes`.
