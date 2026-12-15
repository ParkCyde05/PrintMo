-- =====================================================================
-- PrintMo - database schema
-- File: database/schema.sql            Target: MariaDB 10.4 (XAMPP)
--
-- Creates the eprinting database: 31 tables and 1 view.
-- Run order: schema.sql -> seed.sql (Phase 3) -> app_user.sql
-- How:       phpMyAdmin > server home (no database selected) > Import.
-- Design:    docs/phase-2-design.md
--
-- This script never drops anything. If the database already exists,
-- CREATE DATABASE stops with error 1007 and nothing changes.
-- =====================================================================

SET NAMES utf8mb4;
-- Strict mode: bad ENUM values, missing values, negative UNSIGNED numbers
-- and text that is too long are errors, not silent changes.
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ONLY_FULL_GROUP_BY,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
-- Philippine time as an offset, so it works without MariaDB's time zone tables.
SET time_zone = '+08:00';

CREATE DATABASE eprinting CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eprinting;

-- Rules used by every table:
--  * InnoDB + utf8mb4_unicode_ci (text compare ignores case).
--  * InnoDB indexes each foreign key by itself; only extra indexes are listed.
--  * Foreign keys are ON DELETE RESTRICT, except cart rows (CASCADE), because
--    old orders must keep pointing at real rows. Rows are switched off
--    (is_active / is_available), never deleted.
--  * Money is DECIMAL(10,2). Percentages are DECIMAL(5,2) from 0 to 100.
--  * Prices and totals are calculated only by PricingService (PHP). The
--    database stores the results and checks simple rules (CHECK).


-- =====================================================================
-- MODULE 1 - CUSTOMER MANAGEMENT (+ accounts for every role)
-- =====================================================================

-- users: one login account per person, for every role.
-- role 'shop_staff' = an employee of a printing shop. It is not the
-- customer type 'staff' (school staff) in customer_profiles.
CREATE TABLE users (
  user_id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  email              VARCHAR(255)     NOT NULL,              -- login name; cannot be changed by the user
  password_hash      VARCHAR(255)     NOT NULL,              -- password_hash(); never the real password
  role               ENUM('customer','merchant','shop_staff','admin') NOT NULL,
  first_name         VARCHAR(50)      NOT NULL,
  last_name          VARCHAR(50)      NOT NULL,
  phone              VARCHAR(13)      NULL,                  -- +639XXXXXXXXX; NULL = not given
  is_active          BOOLEAN          NOT NULL DEFAULT 1,    -- 0 = deactivated: cannot log in
  failed_login_count TINYINT UNSIGNED NOT NULL DEFAULT 0,    -- reset to 0 after a good login
  locked_until       DATETIME         NULL,                  -- set after 5 failed logins; NULL = not locked
  created_at         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT chk_users_phone CHECK (phone IS NULL OR phone REGEXP '^[+]639[0-9]{9}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- verification_files: school ID photos and business permit photos.
-- Only the owner and the admin may open them. They are a separate table
-- from print documents, so an order item can never point at an ID photo.
CREATE TABLE verification_files (
  file_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  owner_user_id INT UNSIGNED NOT NULL,
  purpose       ENUM('school_id','business_permit') NOT NULL,
  original_name VARCHAR(255) NOT NULL,                       -- name on the user's device, display only
  stored_name   VARCHAR(40)  NOT NULL,                       -- random name in storage/uploads/verification
  file_type     ENUM('jpg','png') NOT NULL,                  -- detected with finfo
  size_bytes    INT UNSIGNED NOT NULL,
  uploaded_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (file_id),
  UNIQUE KEY uq_verification_files_stored_name (stored_name),
  CONSTRAINT fk_verification_files_owner FOREIGN KEY (owner_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_verification_files_size CHECK (size_bytes > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- customer_profiles: the school details of a customer account (one-to-one).
CREATE TABLE customer_profiles (
  user_id             INT UNSIGNED NOT NULL,                 -- also the primary key: one profile per user
  customer_type       ENUM('student','faculty','staff') NOT NULL,
  school_id_number    VARCHAR(20)  NOT NULL,                 -- student number or employee number
  id_photo_file_id    INT UNSIGNED NOT NULL,                 -- the current school ID photo
  verification_status ENUM('unverified','verified','rejected') NOT NULL DEFAULT 'unverified',
  reviewed_by_user_id INT UNSIGNED NULL,                     -- the admin; NULL = never reviewed
  reviewed_at         DATETIME     NULL,
  rejection_reason    VARCHAR(255) NULL,                     -- required when rejected
  created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_customer_profiles_school_id (school_id_number),
  UNIQUE KEY uq_customer_profiles_photo (id_photo_file_id),
  KEY idx_customer_profiles_status (verification_status, created_at),  -- admin's "waiting" list
  CONSTRAINT fk_customer_profiles_user     FOREIGN KEY (user_id)             REFERENCES users (user_id)              ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_customer_profiles_photo    FOREIGN KEY (id_photo_file_id)    REFERENCES verification_files (file_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_customer_profiles_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users (user_id)              ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_customer_profiles_reviewed CHECK (verification_status = 'unverified' OR reviewed_at IS NOT NULL),
  CONSTRAINT chk_customer_profiles_reason   CHECK (verification_status <> 'rejected' OR rejection_reason IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- account_activity_logs: customer account history (M1-10), also used for
-- merchants and staff. Append-only.
CREATE TABLE account_activity_logs (
  log_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  action     ENUM('registered','login','login_failed','logout','password_changed','password_reset',
                  'profile_updated','id_uploaded','id_verified','id_rejected',
                  'account_activated','account_deactivated','reset_requested') NOT NULL,
  detail     VARCHAR(255) NULL,
  ip_address VARCHAR(45)  NULL,                               -- IPv4 or IPv6
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_account_activity_logs_user (user_id, created_at),
  CONSTRAINT fk_account_activity_logs_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- password_reset_tokens: reset codes (Q10). "Forgot password?" makes a
-- 6-digit code and emails or texts it, or the admin makes one and sends it. Only a
-- slow hash of it is stored, and it stops working after 5 wrong tries.
CREATE TABLE password_reset_tokens (
  token_id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id            INT UNSIGNED NOT NULL,                  -- whose password is reset
  code_hash          VARCHAR(255) NOT NULL,                  -- password_hash() of the 6-digit code; never the code
  failed_attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,    -- wrong tries; at 5 the code is used up
  created_by_user_id INT UNSIGNED NOT NULL,                  -- the admin, or the user who asked for the code
  expires_at         DATETIME     NOT NULL,                  -- at most 1 hour after created_at
  used_at            DATETIME     NULL,                      -- NULL = not used yet (single use)
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (token_id),
  CONSTRAINT fk_password_reset_tokens_user  FOREIGN KEY (user_id)            REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_password_reset_tokens_admin FOREIGN KEY (created_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_password_reset_tokens_expiry CHECK (expires_at > created_at AND expires_at <= created_at + INTERVAL 1 HOUR)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- MODULE 4 - MERCHANT / PRINTING SHOP MANAGEMENT
-- =====================================================================

-- shops: one printing shop per merchant account.
CREATE TABLE shops (
  shop_id                    INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  owner_user_id              INT UNSIGNED      NOT NULL,     -- the merchant
  shop_name                  VARCHAR(100)      NOT NULL,
  description                VARCHAR(500)      NULL,
  contact_number             VARCHAR(13)       NOT NULL,     -- +639XXXXXXXXX
  permit_number              VARCHAR(50)       NOT NULL,     -- business permit number (Q19)
  permit_file_id             INT UNSIGNED      NOT NULL,     -- photo of the permit, for the admin
  address_line               VARCHAR(150)      NOT NULL,
  barangay                   VARCHAR(100)      NOT NULL,
  city                       VARCHAR(100)      NOT NULL,
  landmark                   VARCHAR(150)      NULL,
  maps_url                   VARCHAR(500)      NULL,         -- optional Google Maps link (no map API)
  is_temporarily_closed      BOOLEAN           NOT NULL DEFAULT 0,   -- merchant's switch (M4-05)
  student_discount_pct       DECIMAL(5,2)      NOT NULL DEFAULT 0.00,  -- Q5
  faculty_staff_discount_pct DECIMAL(5,2)      NOT NULL DEFAULT 0.00,  -- Q5
  gcash_fee_pct              DECIMAL(5,2)      NOT NULL DEFAULT 0.00,  -- added to the total when the customer pays by GCash
  prep_minutes               SMALLINT UNSIGNED NOT NULL DEFAULT 15,    -- estimated time (Q14)
  minutes_per_100_pages      SMALLINT UNSIGNED NOT NULL DEFAULT 10,    -- estimated time (Q14)
  verification_status        ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  reviewed_by_user_id        INT UNSIGNED      NULL,         -- the admin
  reviewed_at                DATETIME          NULL,
  rejection_reason           VARCHAR(255)      NULL,
  is_active                  BOOLEAN           NOT NULL DEFAULT 1,   -- admin's switch (M4-07)
  created_at                 DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at                 DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (shop_id),
  UNIQUE KEY uq_shops_owner (owner_user_id),
  UNIQUE KEY uq_shops_name (shop_name),
  UNIQUE KEY uq_shops_permit_file (permit_file_id),
  KEY idx_shops_status (verification_status, created_at),          -- admin's "waiting" list
  CONSTRAINT fk_shops_owner       FOREIGN KEY (owner_user_id)       REFERENCES users (user_id)              ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_shops_permit_file FOREIGN KEY (permit_file_id)      REFERENCES verification_files (file_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_shops_reviewer    FOREIGN KEY (reviewed_by_user_id) REFERENCES users (user_id)              ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_shops_contact   CHECK (contact_number REGEXP '^[+]639[0-9]{9}$'),
  CONSTRAINT chk_shops_maps_url  CHECK (maps_url IS NULL OR maps_url LIKE 'https://%'),
  CONSTRAINT chk_shops_discounts CHECK (student_discount_pct BETWEEN 0 AND 100 AND faculty_staff_discount_pct BETWEEN 0 AND 100),
  CONSTRAINT chk_shops_gcash_fee CHECK (gcash_fee_pct BETWEEN 0 AND 10),
  CONSTRAINT chk_shops_speed     CHECK (minutes_per_100_pages > 0),
  CONSTRAINT chk_shops_reviewed  CHECK (verification_status = 'pending' OR reviewed_at IS NOT NULL),
  CONSTRAINT chk_shops_reason    CHECK (verification_status <> 'rejected' OR rejection_reason IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- shop_operating_hours: one row per open weekday. No row = closed that day.
CREATE TABLE shop_operating_hours (
  shop_id   INT UNSIGNED     NOT NULL,
  weekday   TINYINT UNSIGNED NOT NULL,                       -- 1 = Monday ... 7 = Sunday (ISO-8601)
  opens_at  TIME             NOT NULL,
  closes_at TIME             NOT NULL,
  PRIMARY KEY (shop_id, weekday),
  CONSTRAINT fk_shop_operating_hours_shop FOREIGN KEY (shop_id) REFERENCES shops (shop_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_shop_operating_hours_day   CHECK (weekday BETWEEN 1 AND 7),
  CONSTRAINT chk_shop_operating_hours_times CHECK (closes_at > opens_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- shop_staff: which shop a shop_staff account works for (one shop each).
-- Turning a staff member off uses users.is_active.
CREATE TABLE shop_staff (
  user_id            INT UNSIGNED NOT NULL,                  -- the shop_staff account
  shop_id            INT UNSIGNED NOT NULL,
  created_by_user_id INT UNSIGNED NOT NULL,                  -- the merchant who added them
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_shop_staff_user    FOREIGN KEY (user_id)            REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_shop_staff_shop    FOREIGN KEY (shop_id)            REFERENCES shops (shop_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_shop_staff_creator FOREIGN KEY (created_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- MODULE 5 - PRINTING SERVICES & PRODUCT CATALOG
-- =====================================================================

-- Three fixed lists, filled by seed.sql. No screen edits them.
CREATE TABLE service_categories (
  category_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_name VARCHAR(50)  NOT NULL,                        -- Document Printing, Photo Printing, Photocopying
  input_mode    ENUM('any_document','image_only','no_file') NOT NULL,  -- what the customer must upload
  PRIMARY KEY (category_id),
  UNIQUE KEY uq_service_categories_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE paper_sizes (
  paper_size_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  size_name     VARCHAR(30)  NOT NULL,                        -- A4, A3, Letter, Legal, Long, 4R, 5R, 1x1, 2x2, Passport, ...
  PRIMARY KEY (paper_size_id),
  UNIQUE KEY uq_paper_sizes_name (size_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE paper_types (
  paper_type_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type_name     VARCHAR(50)  NOT NULL,                        -- Bond 70 gsm, Photo glossy, ...
  is_paper      BOOLEAN      NOT NULL DEFAULT 1,              -- 0 = no paper (PDF file from scanning): needs no stock
  PRIMARY KEY (paper_type_id),
  UNIQUE KEY uq_paper_types_name (type_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- services: a printing service of one shop.
CREATE TABLE services (
  service_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  shop_id      INT UNSIGNED NOT NULL,
  category_id  INT UNSIGNED NOT NULL,
  service_name VARCHAR(100) NOT NULL,
  description  VARCHAR(500) NULL,
  is_available BOOLEAN      NOT NULL DEFAULT 1,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (service_id),
  UNIQUE KEY uq_services_shop_name (shop_id, service_name),  -- also the index for shop_id
  CONSTRAINT fk_services_shop     FOREIGN KEY (shop_id)     REFERENCES shops (shop_id)                  ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_services_category FOREIGN KEY (category_id) REFERENCES service_categories (category_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- service_prices: the price list of a service. One row = one option:
-- paper size + paper type + color mode + sides, with its price per page.
CREATE TABLE service_prices (
  service_price_id INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  service_id       INT UNSIGNED  NOT NULL,
  paper_size_id    INT UNSIGNED  NOT NULL,
  paper_type_id    INT UNSIGNED  NOT NULL,
  color_mode       ENUM('bw','color')      NOT NULL,          -- bw = black and white
  sides            ENUM('single','double') NOT NULL,
  price_per_page   DECIMAL(10,2) NOT NULL,                    -- per printed page (one side)
  is_available     BOOLEAN       NOT NULL DEFAULT 1,
  created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (service_price_id),
  UNIQUE KEY uq_service_prices_option (service_id, paper_size_id, paper_type_id, color_mode, sides),
  CONSTRAINT fk_service_prices_service    FOREIGN KEY (service_id)    REFERENCES services (service_id)       ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_service_prices_paper_size FOREIGN KEY (paper_size_id) REFERENCES paper_sizes (paper_size_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_service_prices_paper_type FOREIGN KEY (paper_type_id) REFERENCES paper_types (paper_type_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_service_prices_price CHECK (price_per_page > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- finishing_options: binding, lamination and other extras of one shop.
-- The shop decides if the fee counts per copy or per sheet (Q15).
CREATE TABLE finishing_options (
  finishing_option_id INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  shop_id             INT UNSIGNED      NOT NULL,
  option_name         VARCHAR(60)       NOT NULL,             -- Staple, Ring binding, Lamination, ...
  kind                ENUM('binding','lamination','other') NOT NULL,
  price_unit          ENUM('per_copy','per_sheet') NOT NULL,
  unit_price          DECIMAL(10,2)     NOT NULL,
  extra_minutes       SMALLINT UNSIGNED NOT NULL DEFAULT 0,   -- added to the estimated time
  is_available        BOOLEAN           NOT NULL DEFAULT 1,
  created_at          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (finishing_option_id),
  UNIQUE KEY uq_finishing_options_shop_name (shop_id, option_name),
  CONSTRAINT fk_finishing_options_shop FOREIGN KEY (shop_id) REFERENCES shops (shop_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_finishing_options_price CHECK (unit_price > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- shop_paper_stock: sheets on hand per paper size + type (M5-17).
-- UNSIGNED + strict mode: the stock can never go below zero.
CREATE TABLE shop_paper_stock (
  shop_id             INT UNSIGNED NOT NULL,
  paper_size_id       INT UNSIGNED NOT NULL,
  paper_type_id       INT UNSIGNED NOT NULL,
  sheets_on_hand      INT UNSIGNED NOT NULL DEFAULT 0,
  low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 100,      -- warn the merchant at or below this
  updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (shop_id, paper_size_id, paper_type_id),
  CONSTRAINT fk_shop_paper_stock_shop       FOREIGN KEY (shop_id)       REFERENCES shops (shop_id)             ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_shop_paper_stock_paper_size FOREIGN KEY (paper_size_id) REFERENCES paper_sizes (paper_size_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_shop_paper_stock_paper_type FOREIGN KEY (paper_type_id) REFERENCES paper_types (paper_type_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- MODULE 7 - DOCUMENT & FILE MANAGEMENT
-- =====================================================================

-- documents: files to print. Only the uploading customer and the staff of
-- a shop that has the document in an order may open them. Admin: no access.
CREATE TABLE documents (
  document_id         INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  owner_user_id       INT UNSIGNED      NOT NULL,             -- the customer who uploaded it
  original_name       VARCHAR(255)      NOT NULL,
  stored_name         VARCHAR(40)       NOT NULL,             -- random name in storage/uploads/documents
  file_type           ENUM('pdf','docx','jpg','png') NOT NULL,
  size_bytes          INT UNSIGNED      NOT NULL,
  page_count          SMALLINT UNSIGNED NOT NULL,             -- detected, or typed by the customer if detection failed
  page_count_verified BOOLEAN           NOT NULL,             -- 0 = typed by the customer; the merchant must confirm
  uploaded_at         DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  file_deleted_at     DATETIME          NULL,                 -- set when the expiry job deletes the file; row is kept
  PRIMARY KEY (document_id),
  UNIQUE KEY uq_documents_stored_name (stored_name),
  KEY idx_documents_owner_uploaded (owner_user_id, uploaded_at),  -- "recently uploaded" (M2-04)
  CONSTRAINT fk_documents_owner FOREIGN KEY (owner_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_documents_size   CHECK (size_bytes > 0),
  CONSTRAINT chk_documents_pages  CHECK (page_count > 0),
  CONSTRAINT chk_documents_images CHECK (file_type IN ('pdf','docx') OR (page_count = 1 AND page_count_verified = 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- MODULE 8 - SHOPPING CART & PRINT CONFIGURATION
-- =====================================================================

-- carts: one cart per customer and shop, so a customer can keep items from
-- several shops. The row exists only while it has items; checking out that
-- shop and "remove this shop" delete it.
CREATE TABLE carts (
  cart_id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_user_id INT UNSIGNED NOT NULL,
  shop_id          INT UNSIGNED NOT NULL,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cart_id),
  UNIQUE KEY uq_carts_customer_shop (customer_user_id, shop_id),
  CONSTRAINT fk_carts_customer FOREIGN KEY (customer_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_carts_shop     FOREIGN KEY (shop_id)          REFERENCES shops (shop_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cart_items: no price column. PricingService prices every item each time
-- the cart is shown, so the cart always shows today's price.
CREATE TABLE cart_items (
  cart_item_id     INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  cart_id          INT UNSIGNED      NOT NULL,
  service_price_id INT UNSIGNED      NOT NULL,                -- service + size + type + color + sides
  document_id      INT UNSIGNED      NULL,                    -- NULL only for photocopying and scanning
  page_selection   VARCHAR(100)      NULL,                    -- e.g. '1-5, 8, 10-12'; NULL = all pages
  typed_pages      SMALLINT UNSIGNED NULL,                    -- photocopying: pages of the original
  copies           SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  created_at       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cart_item_id),
  CONSTRAINT fk_cart_items_cart          FOREIGN KEY (cart_id)          REFERENCES carts (cart_id)                   ON DELETE CASCADE  ON UPDATE RESTRICT,
  CONSTRAINT fk_cart_items_service_price FOREIGN KEY (service_price_id) REFERENCES service_prices (service_price_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cart_items_document      FOREIGN KEY (document_id)      REFERENCES documents (document_id)           ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_cart_items_copies CHECK (copies BETWEEN 1 AND 100),
  -- exactly one source of pages: a document, or a typed count (photocopying)
  CONSTRAINT chk_cart_items_source CHECK ((document_id IS NULL) XOR (typed_pages IS NULL)),
  CONSTRAINT chk_cart_items_typed  CHECK (typed_pages IS NULL OR (typed_pages > 0 AND page_selection IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cart_item_finishings (
  cart_item_id        INT UNSIGNED NOT NULL,
  finishing_option_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (cart_item_id, finishing_option_id),
  CONSTRAINT fk_cart_item_finishings_item   FOREIGN KEY (cart_item_id)        REFERENCES cart_items (cart_item_id)               ON DELETE CASCADE  ON UPDATE RESTRICT,
  CONSTRAINT fk_cart_item_finishings_option FOREIGN KEY (finishing_option_id) REFERENCES finishing_options (finishing_option_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- favorites: favorite services of a customer (M2-05).
CREATE TABLE favorites (
  customer_user_id INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NOT NULL,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (customer_user_id, service_id),
  CONSTRAINT fk_favorites_customer FOREIGN KEY (customer_user_id) REFERENCES users (user_id)       ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_favorites_service  FOREIGN KEY (service_id)       REFERENCES services (service_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- shop_ratings: a customer's 1-5 star rating of a shop. One per customer
-- and shop; rating again replaces it. PHP allows it only from a completed
-- order at that shop.
CREATE TABLE shop_ratings (
  customer_user_id INT UNSIGNED     NOT NULL,
  shop_id          INT UNSIGNED     NOT NULL,
  stars            TINYINT UNSIGNED NOT NULL,
  created_at       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (customer_user_id, shop_id),
  CONSTRAINT fk_shop_ratings_customer FOREIGN KEY (customer_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_shop_ratings_shop     FOREIGN KEY (shop_id)          REFERENCES shops (shop_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_shop_ratings_stars   CHECK (stars BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- MODULE 10 - CHECKOUT & ORDER PROCESSING
-- =====================================================================

-- orders: one checkout = one order for one shop. Pay at pickup: the shop
-- marks the payment; there is no payment gateway.
CREATE TABLE orders (
  order_id                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  order_number            VARCHAR(20)   NULL,                 -- EPS-YYYYMMDD-000123; set inside the checkout transaction
  customer_user_id        INT UNSIGNED  NOT NULL,
  shop_id                 INT UNSIGNED  NOT NULL,
  status                  ENUM('pending','confirmed','printing','ready_for_pickup','completed','cancelled','unclaimed') NOT NULL DEFAULT 'pending',
  payment_status          ENUM('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  payment_method          ENUM('cash','gcash') NULL,          -- chosen at checkout; the shop confirms it with 'paid'
  payment_reference       VARCHAR(30)   NULL,                 -- GCash reference number, typed by the shop with 'paid'
  payment_proof_file      VARCHAR(40)   NULL,                 -- the customer's GCash receipt screenshot, random name in storage/uploads/payments
  payment_proof_at        DATETIME      NULL,                 -- when the customer sent it
  fulfillment_method      ENUM('pickup') NOT NULL DEFAULT 'pickup',   -- delivery is not built
  customer_type           ENUM('student','faculty','staff') NOT NULL, -- snapshot: decides the discount
  discount_pct            DECIMAL(5,2)  NOT NULL DEFAULT 0.00,        -- snapshot of the shop's rate
  commission_pct          DECIMAL(5,2)  NOT NULL DEFAULT 0.00,        -- snapshot of the platform rate (Q9)
  gcash_fee_pct           DECIMAL(5,2)  NOT NULL DEFAULT 0.00,        -- snapshot of the shop's GCash fee rate
  subtotal                DECIMAL(10,2) NOT NULL,             -- SUM of the items' line_total
  discount_amount         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  gcash_fee_amount        DECIMAL(10,2) NOT NULL DEFAULT 0.00,        -- only on a GCash order: (subtotal - discount) x gcash_fee_pct
  total_amount            DECIMAL(10,2) NOT NULL,             -- amount to pay at pickup
  estimated_ready_at      DATETIME      NOT NULL,             -- an estimate, not a promise
  pickup_deadline         DATETIME      NULL,                 -- set when ready_for_pickup (+3 days)
  pickup_reminder_sent_at DATETIME      NULL,                 -- the reminder job sets it once (idempotent)
  paid_at                 DATETIME      NULL,
  created_at              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (order_id),
  UNIQUE KEY uq_orders_order_number (order_number),
  KEY idx_orders_customer_created (customer_user_id, created_at),   -- customer's order lists (Module 2)
  KEY idx_orders_shop_status_created (shop_id, status, created_at), -- shop's order list (M10-13)
  KEY idx_orders_status_deadline (status, pickup_deadline),         -- reminder / unclaimed job
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_orders_shop     FOREIGN KEY (shop_id)          REFERENCES shops (shop_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_orders_pcts     CHECK (discount_pct BETWEEN 0 AND 100 AND commission_pct BETWEEN 0 AND 100 AND gcash_fee_pct BETWEEN 0 AND 10),
  CONSTRAINT chk_orders_total    CHECK (subtotal >= 0 AND discount_amount >= 0 AND gcash_fee_amount >= 0 AND total_amount >= 0
                                        AND total_amount = subtotal - discount_amount + gcash_fee_amount),
  CONSTRAINT chk_orders_gcash_fee CHECK (payment_method <=> 'gcash' OR gcash_fee_amount = 0),   -- a cash order has no GCash fee
  CONSTRAINT chk_orders_completed_paid CHECK (status <> 'completed' OR payment_status = 'paid'),  -- rule 4
  CONSTRAINT chk_orders_paid_at  CHECK (payment_status NOT IN ('paid','refunded') OR paid_at IS NOT NULL),
  CONSTRAINT chk_orders_paid_method CHECK (payment_status NOT IN ('paid','refunded') OR payment_method IS NOT NULL),
  CONSTRAINT chk_orders_gcash_ref CHECK (IF(payment_method = 'gcash', payment_status NOT IN ('paid','refunded') OR payment_reference IS NOT NULL,
                                            payment_reference IS NULL)),   -- a paid GCash order has its reference; cash never has one
  CONSTRAINT chk_orders_proof    CHECK ((payment_proof_file IS NULL) = (payment_proof_at IS NULL)),
  CONSTRAINT chk_orders_deadline CHECK (status <> 'ready_for_pickup' OR pickup_deadline IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- order_items: what was ordered, copied at checkout (snapshots), so a later
-- price or option change never changes an old order.
-- printed_pages = selected_pages x copies               -> price
-- sheets_used   = (double ? ceil(selected_pages / 2) : selected_pages) x copies -> stock, per_sheet fees
CREATE TABLE order_items (
  order_item_id   INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  order_id        INT UNSIGNED      NOT NULL,
  service_id      INT UNSIGNED      NOT NULL,
  service_name    VARCHAR(100)      NOT NULL,                 -- snapshot (services can be renamed)
  document_id     INT UNSIGNED      NULL,                     -- NULL = photocopying or scanning
  paper_size_id   INT UNSIGNED      NOT NULL,                 -- spec snapshot
  paper_type_id   INT UNSIGNED      NOT NULL,                 -- spec snapshot
  color_mode      ENUM('bw','color')      NOT NULL,           -- spec snapshot
  sides           ENUM('single','double') NOT NULL,           -- spec snapshot
  page_selection  VARCHAR(100)      NULL,                     -- NULL = all pages
  selected_pages  SMALLINT UNSIGNED NOT NULL,                 -- pages per copy that will be printed
  pages_verified  BOOLEAN           NOT NULL,                 -- 0 = merchant must confirm before 'confirmed' (Q13)
  copies          SMALLINT UNSIGNED NOT NULL,
  printed_pages   INT UNSIGNED      NOT NULL,                 -- by PricingService
  sheets_used     INT UNSIGNED      NOT NULL,                 -- by PricingService
  price_per_page  DECIMAL(10,2)     NOT NULL,                 -- price snapshot
  finishing_total DECIMAL(10,2)     NOT NULL DEFAULT 0.00,    -- SUM of order_item_finishings.amount
  line_total      DECIMAL(10,2)     NOT NULL,                 -- printed_pages x price_per_page + finishing_total
  PRIMARY KEY (order_item_id),
  CONSTRAINT fk_order_items_order      FOREIGN KEY (order_id)      REFERENCES orders (order_id)           ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_order_items_service    FOREIGN KEY (service_id)    REFERENCES services (service_id)       ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_order_items_document   FOREIGN KEY (document_id)   REFERENCES documents (document_id)     ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_order_items_paper_size FOREIGN KEY (paper_size_id) REFERENCES paper_sizes (paper_size_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_order_items_paper_type FOREIGN KEY (paper_type_id) REFERENCES paper_types (paper_type_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_order_items_counts CHECK (selected_pages > 0 AND copies BETWEEN 1 AND 100
                                           AND sheets_used BETWEEN 1 AND printed_pages),
  CONSTRAINT chk_order_items_money  CHECK (price_per_page > 0 AND finishing_total >= 0 AND line_total > 0),
  -- photocopying (no document) prints the whole original: no page selection
  CONSTRAINT chk_order_items_photocopy CHECK (document_id IS NOT NULL OR page_selection IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- order_item_finishings: the finishing options of an item, with price snapshots.
CREATE TABLE order_item_finishings (
  order_item_id       INT UNSIGNED  NOT NULL,
  finishing_option_id INT UNSIGNED  NOT NULL,
  option_name         VARCHAR(60)   NOT NULL,                 -- snapshot
  price_unit          ENUM('per_copy','per_sheet') NOT NULL,  -- snapshot
  unit_price          DECIMAL(10,2) NOT NULL,                 -- snapshot
  quantity            INT UNSIGNED  NOT NULL,                 -- copies (per_copy) or sheets_used (per_sheet)
  amount              DECIMAL(10,2) NOT NULL,                 -- unit_price x quantity
  PRIMARY KEY (order_item_id, finishing_option_id),
  CONSTRAINT fk_order_item_finishings_item   FOREIGN KEY (order_item_id)       REFERENCES order_items (order_item_id)             ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_order_item_finishings_option FOREIGN KEY (finishing_option_id) REFERENCES finishing_options (finishing_option_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_order_item_finishings_values CHECK (unit_price > 0 AND quantity > 0 AND amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- page_count_corrections: audit of every page-count confirmation or
-- correction by the shop (Q13): item, old count, new count, user, time.
CREATE TABLE page_count_corrections (
  correction_id        INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  order_item_id        INT UNSIGNED      NOT NULL,
  old_pages            SMALLINT UNSIGNED NOT NULL,
  new_pages            SMALLINT UNSIGNED NOT NULL,            -- may equal old_pages (count confirmed)
  corrected_by_user_id INT UNSIGNED      NOT NULL,            -- merchant or shop staff
  corrected_at         DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (correction_id),
  CONSTRAINT fk_page_count_corrections_item FOREIGN KEY (order_item_id)        REFERENCES order_items (order_item_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_page_count_corrections_user FOREIGN KEY (corrected_by_user_id) REFERENCES users (user_id)             ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_page_count_corrections_pages CHECK (old_pages > 0 AND new_pages > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- order_status_history: every status change (M2-08 timeline). The order
-- lifecycle has no loops, so each status appears at most once per order;
-- the UNIQUE key also stops a double click from logging a step twice.
CREATE TABLE order_status_history (
  history_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id           INT UNSIGNED NOT NULL,
  from_status        ENUM('pending','confirmed','printing','ready_for_pickup','completed','cancelled','unclaimed') NULL,  -- NULL = order created
  to_status          ENUM('pending','confirmed','printing','ready_for_pickup','completed','cancelled','unclaimed') NOT NULL,
  changed_by_user_id INT UNSIGNED NULL,                       -- NULL = the scheduled job (unclaimed)
  note               VARCHAR(255) NULL,                       -- required for cancelled: the reason
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (history_id),
  UNIQUE KEY uq_order_status_history_order_status (order_id, to_status),
  CONSTRAINT fk_order_status_history_order FOREIGN KEY (order_id)           REFERENCES orders (order_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_order_status_history_user  FOREIGN KEY (changed_by_user_id) REFERENCES users (user_id)   ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_order_status_history_reason CHECK (to_status <> 'cancelled' OR note IS NOT NULL),
  CONSTRAINT chk_order_status_history_actor  CHECK (changed_by_user_id IS NOT NULL OR to_status = 'unclaimed')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- stock_adjustments: the paper stock ledger. Manual changes need a reason;
-- automatic ones point to the order. SUM(change_sheets) explains the stock.
CREATE TABLE stock_adjustments (
  adjustment_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  shop_id             INT UNSIGNED NOT NULL,
  paper_size_id       INT UNSIGNED NOT NULL,
  paper_type_id       INT UNSIGNED NOT NULL,
  change_sheets       INT          NOT NULL,                  -- + added, - removed
  kind                ENUM('manual','order_confirmed','order_cancelled') NOT NULL,
  order_id            INT UNSIGNED NULL,                      -- required for the order kinds
  reason              VARCHAR(255) NOT NULL,
  adjusted_by_user_id INT UNSIGNED NOT NULL,
  created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (adjustment_id),
  KEY idx_stock_adjustments_paper (shop_id, paper_size_id, paper_type_id, created_at),
  CONSTRAINT fk_stock_adjustments_stock FOREIGN KEY (shop_id, paper_size_id, paper_type_id)
                                        REFERENCES shop_paper_stock (shop_id, paper_size_id, paper_type_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_stock_adjustments_order FOREIGN KEY (order_id)            REFERENCES orders (order_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_stock_adjustments_user  FOREIGN KEY (adjusted_by_user_id) REFERENCES users (user_id)   ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_stock_adjustments_change CHECK (change_sheets <> 0),
  CONSTRAINT chk_stock_adjustments_reason CHECK (CHAR_LENGTH(TRIM(reason)) > 0),
  CONSTRAINT chk_stock_adjustments_order  CHECK ((kind = 'manual') = (order_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- merchant_payouts: payout requests (M4-11). Record keeping only: no money moves.
CREATE TABLE merchant_payouts (
  payout_id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  shop_id              INT UNSIGNED  NOT NULL,
  amount               DECIMAL(10,2) NOT NULL,
  status               ENUM('requested','paid') NOT NULL DEFAULT 'requested',
  requested_by_user_id INT UNSIGNED  NOT NULL,                -- the merchant
  requested_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_by_user_id      INT UNSIGNED  NULL,                    -- the admin
  paid_at              DATETIME      NULL,
  PRIMARY KEY (payout_id),
  KEY idx_merchant_payouts_shop_status (shop_id, status),
  KEY idx_merchant_payouts_status (status, requested_at),           -- admin's "to pay" list
  CONSTRAINT fk_merchant_payouts_shop      FOREIGN KEY (shop_id)              REFERENCES shops (shop_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_merchant_payouts_requester FOREIGN KEY (requested_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_merchant_payouts_payer     FOREIGN KEY (paid_by_user_id)      REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_merchant_payouts_amount CHECK (amount > 0),
  CONSTRAINT chk_merchant_payouts_paid   CHECK ((status = 'paid') = (paid_at IS NOT NULL AND paid_by_user_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- MODULE 3 - NOTIFICATION & REMINDER MANAGEMENT
-- =====================================================================

-- notifications: in-app messages; the rows are also the history (M3-09).
CREATE TABLE notifications (
  notification_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NOT NULL,                      -- recipient
  order_id        INT UNSIGNED NULL,                          -- NULL = not about an order
  type            ENUM('order_placed','new_order','order_confirmed','order_status','printing_progress',
                       'ready_for_pickup','pickup_reminder','order_unclaimed','order_cancelled',
                       'payment_confirmed','payment_failed','payment_proof','page_count_changed','low_stock',
                       'account','shop','payout','message') NOT NULL,
  title           VARCHAR(100) NOT NULL,
  message         VARCHAR(500) NOT NULL,
  is_read         BOOLEAN      NOT NULL DEFAULT 0,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id),
  KEY idx_notifications_user_read_created (user_id, is_read, created_at),  -- badge + newest-first list
  CONSTRAINT fk_notifications_user  FOREIGN KEY (user_id)  REFERENCES users (user_id)   ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_notifications_order FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- messages: a customer's or merchant's conversation with the admins.
-- One conversation per account (thread_user_id); any admin may reply. PHP
-- checks the roles. No read flag: each message also sends a notification.
CREATE TABLE messages (
  message_id      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  thread_user_id  INT UNSIGNED  NOT NULL,                     -- the customer or merchant
  sender_user_id  INT UNSIGNED  NOT NULL,                     -- that account, or an admin
  body            VARCHAR(1000) NOT NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (message_id),
  KEY idx_messages_thread (thread_user_id),                   -- one conversation, in message_id order
  CONSTRAINT chk_messages_body CHECK (CHAR_LENGTH(TRIM(body)) > 0),
  CONSTRAINT fk_messages_thread FOREIGN KEY (thread_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- order_messages: the chat between the customer and the shop (owner and
-- staff) about one order. PHP checks the sender belongs to the order.
CREATE TABLE order_messages (
  message_id      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  order_id        INT UNSIGNED  NOT NULL,
  sender_user_id  INT UNSIGNED  NOT NULL,                     -- the customer, or the shop's owner or staff
  body            VARCHAR(1000) NOT NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (message_id),
  KEY idx_order_messages_order (order_id),                    -- one chat, in message_id order
  CONSTRAINT chk_order_messages_body CHECK (CHAR_LENGTH(TRIM(body)) > 0),
  CONSTRAINT fk_order_messages_order  FOREIGN KEY (order_id)       REFERENCES orders (order_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_order_messages_sender FOREIGN KEY (sender_user_id) REFERENCES users (user_id)   ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- VIEW - the "can be ordered now" rule, written once
-- =====================================================================

-- v_orderable_options: every price option a customer can order now (the
-- stock amount is checked by PHP, because it depends on the item size).
-- Used by the catalog, the cart availability check and checkout.
CREATE VIEW v_orderable_options AS
SELECT
  sp.service_price_id,
  sh.shop_id,
  sh.shop_name,
  s.service_id,
  s.service_name,
  c.category_id,
  c.category_name,
  c.input_mode,
  ps.paper_size_id,
  ps.size_name,
  pt.paper_type_id,
  pt.type_name,
  sp.color_mode,
  sp.sides,
  sp.price_per_page,
  st.sheets_on_hand
FROM service_prices sp
JOIN services           s  ON s.service_id     = sp.service_id
JOIN shops              sh ON sh.shop_id       = s.shop_id
JOIN users              u  ON u.user_id        = sh.owner_user_id
JOIN service_categories c  ON c.category_id    = s.category_id
JOIN paper_sizes        ps ON ps.paper_size_id = sp.paper_size_id
JOIN paper_types        pt ON pt.paper_type_id = sp.paper_type_id
LEFT JOIN shop_paper_stock st ON st.shop_id     = sh.shop_id
                          AND st.paper_size_id = sp.paper_size_id
                          AND st.paper_type_id = sp.paper_type_id
WHERE sp.is_available = 1
  AND s.is_available = 1
  AND sh.verification_status = 'verified'
  AND sh.is_active = 1
  AND sh.is_temporarily_closed = 0
  AND u.is_active = 1
  AND (pt.is_paper = 0 OR st.sheets_on_hand > 0);   -- scans (PDF file) use no paper


-- Done. Expected: tables_created = 31, views_created = 1.
SELECT
  (SELECT COUNT(*) FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'eprinting' AND TABLE_TYPE = 'BASE TABLE') AS tables_created,
  (SELECT COUNT(*) FROM information_schema.VIEWS
    WHERE TABLE_SCHEMA = 'eprinting') AS views_created;
