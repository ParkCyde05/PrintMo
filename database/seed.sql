-- =====================================================================
-- E-Printing - demo data
-- File: database/seed.sql        Run after schema.sql, before app_user.sql.
-- How:  phpMyAdmin > server home > Import (the file selects the database).
--
-- Demo accounts (password for all of them: Demo1234!)
--   admin@eprinting.test           admin
--   juan.student@eprinting.test    customer, student, VERIFIED (can check out)
--   maria.faculty@eprinting.test   customer, faculty, unverified (waits for the admin)
--   liza.merchant@eprinting.test   merchant of "Kopya Hub" (verified, open Mon-Sat)
--   ramon.merchant@eprinting.test  merchant of "PrintPoint" (pending: the admin must review it)
--   ana.staff@eprinting.test       shop staff of Kopya Hub
--
-- For a real deployment, deactivate or change these accounts.
-- The demo ID and permit photos have no image file on disk; the admin
-- screen says "file missing" for them. New sign-ups upload real photos.
-- =====================================================================

SET NAMES utf8mb4;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,ONLY_FULL_GROUP_BY,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET time_zone = '+08:00';
USE eprinting;

START TRANSACTION;

-- Fixed lists (no screen edits them) ------------------------------------
INSERT INTO service_categories (category_id, category_name, input_mode) VALUES
  (1, 'Document Printing', 'any_document'),
  (2, 'Photo Printing',    'image_only'),
  (3, 'Photocopying',      'no_file');

INSERT INTO paper_sizes (paper_size_id, size_name) VALUES
  (1, 'A4'), (2, 'A3'), (3, 'Letter'), (4, 'Legal'), (5, 'Long'), (6, '4R'), (7, '5R');

INSERT INTO paper_types (paper_type_id, type_name) VALUES
  (1, 'Bond 70 gsm'), (2, 'Bond 80 gsm'), (3, 'Photo glossy'), (4, 'Photo matte'), (5, 'Cardstock 200 gsm');

-- Accounts ----------------------------------------------------------------
-- password_hash('Demo1234!', PASSWORD_DEFAULT)
INSERT INTO users (user_id, email, password_hash, role, first_name, last_name, phone) VALUES
  (1, 'admin@eprinting.test',          '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'admin',      'Admin', 'Office',    NULL),
  (2, 'juan.student@eprinting.test',   '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer',   'Juan',  'Dela Cruz', '+639171234567'),
  (3, 'maria.faculty@eprinting.test',  '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer',   'Maria', 'Santos',    '+639181234567'),
  (4, 'liza.merchant@eprinting.test',  '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant',   'Liza',  'Reyes',     '+639191234567'),
  (5, 'ramon.merchant@eprinting.test', '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant',   'Ramon', 'Garcia',    '+639201234567'),
  (6, 'ana.staff@eprinting.test',      '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'shop_staff', 'Ana',   'Lopez',     NULL);

INSERT INTO verification_files (file_id, owner_user_id, purpose, original_name, stored_name, file_type, size_bytes) VALUES
  (1, 2, 'school_id',       'juan-id.jpg',     'demo00000000000000000000000000001.jpg', 'jpg', 1000),
  (2, 3, 'school_id',       'maria-id.jpg',    'demo00000000000000000000000000002.jpg', 'jpg', 1000),
  (3, 4, 'business_permit', 'kopya-permit.jpg', 'demo00000000000000000000000000003.jpg', 'jpg', 1000),
  (4, 5, 'business_permit', 'printpoint-permit.jpg', 'demo00000000000000000000000000004.jpg', 'jpg', 1000);

INSERT INTO customer_profiles (user_id, customer_type, school_id_number, id_photo_file_id, verification_status, reviewed_by_user_id, reviewed_at) VALUES
  (2, 'student', '2023-00123', 1, 'verified',   1, NOW()),
  (3, 'faculty', 'FAC-0456',   2, 'unverified', NULL, NULL);

INSERT INTO account_activity_logs (user_id, action, detail) VALUES
  (2, 'registered',  'Demo account'),
  (2, 'id_verified', 'Demo account'),
  (3, 'registered',  'Demo account');

-- Shops ---------------------------------------------------------------------
INSERT INTO shops (shop_id, owner_user_id, shop_name, description, contact_number, permit_number, permit_file_id,
                   address_line, barangay, city, landmark, maps_url,
                   student_discount_pct, faculty_staff_discount_pct, verification_status, reviewed_by_user_id, reviewed_at) VALUES
  (1, 4, 'Kopya Hub', 'Fast document and photo printing across the main gate. Binding and lamination while you wait.',
   '+639191234567', 'BP-2026-0101', 3, '12 University Avenue', 'Barangay 1', 'Davao City', 'Across the main gate', NULL,
   10.00, 5.00, 'verified', 1, NOW()),
  (2, 5, 'PrintPoint', 'Large-format and photo prints.',
   '+639201234567', 'BP-2026-0202', 4, '88 Rizal Street', 'Barangay 5', 'Davao City', NULL, NULL,
   0.00, 0.00, 'pending', NULL, NULL);

-- Kopya Hub: open Monday (1) to Saturday (6), 8 AM to 6 PM; closed Sunday.
INSERT INTO shop_operating_hours (shop_id, weekday, opens_at, closes_at) VALUES
  (1, 1, '08:00', '18:00'), (1, 2, '08:00', '18:00'), (1, 3, '08:00', '18:00'),
  (1, 4, '08:00', '18:00'), (1, 5, '08:00', '18:00'), (1, 6, '08:00', '18:00');

INSERT INTO shop_staff (user_id, shop_id, created_by_user_id) VALUES (6, 1, 4);

-- Kopya Hub catalog -----------------------------------------------------------
INSERT INTO services (service_id, shop_id, category_id, service_name, description) VALUES
  (1, 1, 1, 'Document printing', 'PDF and Word files. Black and white or color.'),
  (2, 1, 2, 'Photo printing',    'JPG and PNG photos on glossy photo paper.'),
  (3, 1, 3, 'Photocopying',      'Bring your original to the shop. Pay at pickup.');

INSERT INTO service_prices (service_id, paper_size_id, paper_type_id, color_mode, sides, price_per_page) VALUES
  (1, 1, 1, 'bw',    'single', 2.00),
  (1, 1, 1, 'bw',    'double', 1.75),
  (1, 1, 1, 'color', 'single', 8.00),
  (1, 1, 1, 'color', 'double', 7.50),
  (1, 3, 1, 'bw',    'single', 2.00),
  (1, 5, 1, 'bw',    'single', 2.50),
  (2, 6, 3, 'color', 'single', 15.00),
  (2, 1, 3, 'color', 'single', 35.00),
  (3, 1, 1, 'bw',    'single', 1.50),
  (3, 1, 1, 'bw',    'double', 1.25),
  (3, 5, 1, 'bw',    'single', 2.00);

INSERT INTO finishing_options (shop_id, option_name, kind, price_unit, unit_price, extra_minutes) VALUES
  (1, 'Staple',       'other',      'per_copy',  2.00,  0),
  (1, 'Ring binding', 'binding',    'per_copy',  35.00, 15),
  (1, 'Lamination',   'lamination', 'per_sheet', 15.00, 5);

INSERT INTO shop_paper_stock (shop_id, paper_size_id, paper_type_id, sheets_on_hand, low_stock_threshold) VALUES
  (1, 1, 1, 500, 100),
  (1, 3, 1, 300, 50),
  (1, 5, 1, 250, 50),
  (1, 6, 3, 80,  20),
  (1, 1, 3, 50,  10);

COMMIT;

SELECT 'seed done' AS result,
       (SELECT COUNT(*) FROM users) AS users,
       (SELECT COUNT(*) FROM service_prices) AS price_options;
