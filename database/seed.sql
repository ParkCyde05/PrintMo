-- =====================================================================
-- PrintMo - demo data
-- File: database/seed.sql        Run after schema.sql, before app_user.sql.
-- How:  phpMyAdmin > server home > Import (the file selects the database).
--
-- Demo accounts (password for all of them: Demo1234!)
--   admin@printmo.test             admin
--   juan.student@printmo.test      customer, student, VERIFIED (can check out)
--   maria.faculty@printmo.test     customer, faculty, unverified (waits for the admin)
--   liza.merchant@printmo.test     merchant of "Kopya Hub" (verified, open Mon-Sat)
--   ramon.merchant@printmo.test    merchant of "PrintPoint" (pending: the admin must review it)
--   rhea, tomas .merchant @printmo.test
--                                  merchants of "Pag-asa Print Center" and "Asinan Quick Print"
--                                  (pending, like PrintPoint)
--   ana.staff@printmo.test         shop staff of Kopya Hub
--   carlo, bea, miguel .student, jasmine.faculty, roberto.staff @printmo.test
--                                  customers, VERIFIED
--   paolo, kristine .student, angelica.staff @printmo.test
--                                  customers, unverified (wait for the admin)
--   mark.student@printmo.test      customer, ID REJECTED (blurry photo)
--   jerome, grace, ramil, liezl, noel, joy, dennis .merchant @printmo.test
--                                  merchants of 7 more verified shops in Olongapo City
--                                  (PrintHaus, Inkwell Copy Center, Gordon Heights Xerox,
--                                  Barretto Print & Bind, Sta. Rita PhotoPrint,
--                                  Kalaklan Copy & Print, New Cabalan Print Shop)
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
  (3, 'Photocopying',      'no_file'),
  (4, 'Scanning',          'no_file'),   -- priced on the PDF file type: uses no paper
  (5, 'Sticker Printing',  'any_document'),
  (6, 'Business Cards',    'any_document'),
  (7, 'Certificates & Invitations', 'any_document'),
  (8, 'Tarpaulin Printing', 'any_document');

INSERT INTO paper_sizes (paper_size_id, size_name) VALUES
  (1, 'A4'), (2, 'A3'), (3, 'Short (8.5x11 in)'), (4, 'Legal'), (5, 'Long'), (6, '4R'), (7, '5R'),
  -- ID photo sizes: one photo per printed page, so stock counts photos
  (8, '1x1'), (9, '1.5x1.5'), (10, '2x2'), (11, 'Passport (35x45 mm)'), (12, 'Wallet (2.5x3.5 in)'),
  -- More photo print sizes: 3R 3.5x5 in, 6R 6x8 in, 8R 8x10 in
  (13, '3R'), (14, '6R'), (15, '8R'),
  -- One business card or one tarpaulin per printed page, so stock counts cards and tarpaulins
  (16, 'Business card (2x3.5 in)'), (17, '2x3 ft'), (18, '3x4 ft'), (19, '4x6 ft');

INSERT INTO paper_types (paper_type_id, type_name) VALUES
  (1, 'Bond 70 gsm'), (2, 'Bond 80 gsm'), (3, 'Photo glossy'), (4, 'Photo matte'), (5, 'Cardstock 200 gsm'),
  (7, 'Sticker paper glossy'), (8, 'Vinyl sticker'), (9, 'Tarpaulin');
INSERT INTO paper_types (paper_type_id, type_name, is_paper) VALUES
  (6, 'PDF file', 0);   -- what scanning gives the customer: no paper, no stock

-- Accounts ----------------------------------------------------------------
-- password_hash('Demo1234!', PASSWORD_DEFAULT)
INSERT INTO users (user_id, email, password_hash, role, first_name, last_name, phone) VALUES
  (1, 'admin@printmo.test',            '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'admin',      'Admin', 'Office',    NULL),
  (2, 'juan.student@printmo.test',     '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer',   'Juan',  'Dela Cruz', '+639171234567'),
  (3, 'maria.faculty@printmo.test',    '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer',   'Maria', 'Santos',    '+639181234567'),
  (4, 'liza.merchant@printmo.test',    '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant',   'Liza',  'Reyes',     '+639191234567'),
  (5, 'ramon.merchant@printmo.test',   '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant',   'Ramon', 'Garcia',    '+639201234567'),
  (6, 'ana.staff@printmo.test',        '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'shop_staff', 'Ana',   'Lopez',     NULL);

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

-- 9 more demo customers (same password): 5 verified, 3 waiting, 1 rejected.
INSERT INTO users (user_id, email, password_hash, role, first_name, last_name, phone) VALUES
  (7,  'carlo.student@printmo.test',    '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Carlo',    'Mendoza',    '+639171112201'),
  (8,  'bea.student@printmo.test',      '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Bea',      'Villanueva', '+639171112202'),
  (9,  'paolo.student@printmo.test',    '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Paolo',    'Ramos',      NULL),
  (10, 'kristine.student@printmo.test', '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Kristine', 'Aquino',     '+639171112204'),
  (11, 'mark.student@printmo.test',     '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Mark',     'Bautista',   '+639171112205'),
  (12, 'jasmine.faculty@printmo.test',  '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Jasmine',  'Torres',     '+639171112206'),
  (13, 'roberto.staff@printmo.test',    '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Roberto',  'Cruz',       NULL),
  (14, 'angelica.staff@printmo.test',   '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Angelica', 'Flores',     '+639171112208'),
  (15, 'miguel.student@printmo.test',   '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'customer', 'Miguel',   'Navarro',    '+639171112209');

INSERT INTO verification_files (file_id, owner_user_id, purpose, original_name, stored_name, file_type, size_bytes) VALUES
  (5,  7,  'school_id', 'carlo-id.jpg',    'demo00000000000000000000000000005.jpg', 'jpg', 1000),
  (6,  8,  'school_id', 'bea-id.jpg',      'demo00000000000000000000000000006.jpg', 'jpg', 1000),
  (7,  9,  'school_id', 'paolo-id.jpg',    'demo00000000000000000000000000007.jpg', 'jpg', 1000),
  (8,  10, 'school_id', 'kristine-id.jpg', 'demo00000000000000000000000000008.jpg', 'jpg', 1000),
  (9,  11, 'school_id', 'mark-id.jpg',     'demo00000000000000000000000000009.jpg', 'jpg', 1000),
  (10, 12, 'school_id', 'jasmine-id.jpg',  'demo00000000000000000000000000010.jpg', 'jpg', 1000),
  (11, 13, 'school_id', 'roberto-id.jpg',  'demo00000000000000000000000000011.jpg', 'jpg', 1000),
  (12, 14, 'school_id', 'angelica-id.jpg', 'demo00000000000000000000000000012.jpg', 'jpg', 1000),
  (13, 15, 'school_id', 'miguel-id.jpg',   'demo00000000000000000000000000013.jpg', 'jpg', 1000);

INSERT INTO customer_profiles (user_id, customer_type, school_id_number, id_photo_file_id, verification_status, reviewed_by_user_id, reviewed_at, rejection_reason) VALUES
  (7,  'student', '2023-00145', 5,  'verified',   1,    NOW(), NULL),
  (8,  'student', '2024-00211', 6,  'verified',   1,    NOW(), NULL),
  (9,  'student', '2024-00387', 7,  'unverified', NULL, NULL,  NULL),
  (10, 'student', '2025-00012', 8,  'unverified', NULL, NULL,  NULL),
  (11, 'student', '2022-00876', 9,  'rejected',   1,    NOW(), 'The ID photo is blurry. Please upload a clearer photo.'),
  (12, 'faculty', 'FAC-0512',   10, 'verified',   1,    NOW(), NULL),
  (13, 'staff',   'EMP-0231',   11, 'verified',   1,    NOW(), NULL),
  (14, 'staff',   'EMP-0347',   12, 'unverified', NULL, NULL,  NULL),
  (15, 'student', '2023-00562', 13, 'verified',   1,    NOW(), NULL);

INSERT INTO account_activity_logs (user_id, action, detail) VALUES
  (7,  'registered', 'Demo account'), (7,  'id_verified', 'Demo account'),
  (8,  'registered', 'Demo account'), (8,  'id_verified', 'Demo account'),
  (9,  'registered', 'Demo account'),
  (10, 'registered', 'Demo account'),
  (11, 'registered', 'Demo account'), (11, 'id_rejected', 'Demo account'),
  (12, 'registered', 'Demo account'), (12, 'id_verified', 'Demo account'),
  (13, 'registered', 'Demo account'), (13, 'id_verified', 'Demo account'),
  (14, 'registered', 'Demo account'),
  (15, 'registered', 'Demo account'), (15, 'id_verified', 'Demo account');

-- Shops ---------------------------------------------------------------------
INSERT INTO shops (shop_id, owner_user_id, shop_name, description, contact_number, permit_number, permit_file_id,
                   address_line, barangay, city, landmark, maps_url,
                   student_discount_pct, faculty_staff_discount_pct, verification_status, reviewed_by_user_id, reviewed_at) VALUES
  (1, 4, 'Kopya Hub', 'Fast document and photo printing across the main gate. Binding and lamination while you wait.',
   '+639191234567', 'BP-2026-0101', 3, 'Gordon College', 'East Tapinac', 'Olongapo City', 'Across the main gate', NULL,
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

-- 7 more verified shops in Olongapo City, each with its own merchant (same password).
-- IDs follow the rows above, so this block also runs on a database that already has more rows.
SET @u = (SELECT MAX(user_id) FROM users), @f = (SELECT MAX(file_id) FROM verification_files),
    @s = (SELECT MAX(shop_id) FROM shops),  @v = (SELECT MAX(service_id) FROM services);

INSERT INTO users (user_id, email, password_hash, role, first_name, last_name, phone) VALUES
  (@u+1, 'jerome.merchant@printmo.test', '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Jerome', 'Castillo', '+639271112301'),
  (@u+2, 'grace.merchant@printmo.test',  '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Grace',  'Domingo',  '+639271112302'),
  (@u+3, 'ramil.merchant@printmo.test',  '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Ramil',  'Soriano',  '+639271112303'),
  (@u+4, 'liezl.merchant@printmo.test',  '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Liezl',  'Manalo',   '+639271112304'),
  (@u+5, 'noel.merchant@printmo.test',   '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Noel',   'Pascual',  '+639271112305'),
  (@u+6, 'joy.merchant@printmo.test',    '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Joy',    'Santiago', '+639271112306'),
  (@u+7, 'dennis.merchant@printmo.test', '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Dennis', 'Velasco',  '+639271112307');

INSERT INTO verification_files (file_id, owner_user_id, purpose, original_name, stored_name, file_type, size_bytes) VALUES
  (@f+1, @u+1, 'business_permit', 'printhaus-permit.jpg',   CONCAT('demo', LPAD(@f+1, 29, '0'), '.jpg'), 'jpg', 1000),
  (@f+2, @u+2, 'business_permit', 'inkwell-permit.jpg',     CONCAT('demo', LPAD(@f+2, 29, '0'), '.jpg'), 'jpg', 1000),
  (@f+3, @u+3, 'business_permit', 'gordon-xerox-permit.jpg', CONCAT('demo', LPAD(@f+3, 29, '0'), '.jpg'), 'jpg', 1000),
  (@f+4, @u+4, 'business_permit', 'barretto-permit.jpg',    CONCAT('demo', LPAD(@f+4, 29, '0'), '.jpg'), 'jpg', 1000),
  (@f+5, @u+5, 'business_permit', 'starita-permit.jpg',     CONCAT('demo', LPAD(@f+5, 29, '0'), '.jpg'), 'jpg', 1000),
  (@f+6, @u+6, 'business_permit', 'kalaklan-permit.jpg',    CONCAT('demo', LPAD(@f+6, 29, '0'), '.jpg'), 'jpg', 1000),
  (@f+7, @u+7, 'business_permit', 'cabalan-permit.jpg',     CONCAT('demo', LPAD(@f+7, 29, '0'), '.jpg'), 'jpg', 1000);

INSERT INTO account_activity_logs (user_id, action, detail) VALUES
  (@u+1, 'registered', 'Demo account'), (@u+2, 'registered', 'Demo account'), (@u+3, 'registered', 'Demo account'),
  (@u+4, 'registered', 'Demo account'), (@u+5, 'registered', 'Demo account'), (@u+6, 'registered', 'Demo account'),
  (@u+7, 'registered', 'Demo account');

INSERT INTO shops (shop_id, owner_user_id, shop_name, description, contact_number, permit_number, permit_file_id,
                   address_line, barangay, city, landmark, maps_url,
                   student_discount_pct, faculty_staff_discount_pct, verification_status, reviewed_by_user_id, reviewed_at) VALUES
  (@s+1, @u+1, 'PrintHaus', 'Color documents up to A3 and 4R/5R photo prints. Same-day pickup.',
   '+639271112301', 'BP-2026-0303', @f+1, '12 Rizal Avenue', 'East Bajac-Bajac', 'Olongapo City', 'Near the city market', NULL,
   5.00, 5.00, 'verified', 1, NOW()),
  (@s+2, @u+2, 'Inkwell Copy Center', 'Low-cost black and white printing and photocopying for reports and handouts.',
   '+639271112302', 'BP-2026-0404', @f+2, '45 Magsaysay Drive', 'West Bajac-Bajac', 'Olongapo City', NULL, NULL,
   10.00, 5.00, 'verified', 1, NOW()),
  (@s+3, @u+3, 'Gordon Heights Xerox', 'Neighborhood printing and xerox. Opens early on weekdays.',
   '+639271112303', 'BP-2026-0505', @f+3, 'Block 7 Lot 3, Purok 2', 'Gordon Heights', 'Olongapo City', 'Beside the barangay hall', NULL,
   0.00, 0.00, 'verified', 1, NOW()),
  (@s+4, @u+4, 'Barretto Print & Bind', 'Thesis printing on 80 gsm bond with ring, soft and hard binding. Open every day.',
   '+639271112304', 'BP-2026-0606', @f+4, 'National Highway', 'Barretto', 'Olongapo City', 'Across the public market', NULL,
   5.00, 10.00, 'verified', 1, NOW()),
  (@s+5, @u+5, 'Sta. Rita PhotoPrint', 'Photo prints on glossy or matte paper, plus color documents on A4.',
   '+639271112305', 'BP-2026-0707', @f+5, '23 Mabini Street', 'Santa Rita', 'Olongapo City', NULL, NULL,
   0.00, 0.00, 'verified', 1, NOW()),
  (@s+6, @u+6, 'Kalaklan Copy & Print', 'Documents, photos and photocopies near the school.',
   '+639271112306', 'BP-2026-0808', @f+6, '102 Kalaklan Road', 'Kalaklan', 'Olongapo City', 'Near Kalaklan Elementary School', NULL,
   10.00, 10.00, 'verified', 1, NOW()),
  (@s+7, @u+7, 'New Cabalan Print Shop', 'Black and white printing on A4, Short and Long. Open Sundays.',
   '+639271112307', 'BP-2026-0909', @f+7, 'Purok 5, Cabalan Road', 'New Cabalan', 'Olongapo City', NULL, NULL,
   5.00, 0.00, 'verified', 1, NOW());

INSERT INTO shop_operating_hours (shop_id, weekday, opens_at, closes_at) VALUES
  -- PrintHaus: Mon-Sat 8 AM-7 PM
  (@s+1, 1, '08:00', '19:00'), (@s+1, 2, '08:00', '19:00'), (@s+1, 3, '08:00', '19:00'),
  (@s+1, 4, '08:00', '19:00'), (@s+1, 5, '08:00', '19:00'), (@s+1, 6, '08:00', '19:00'),
  -- Inkwell: Mon-Fri 7:30 AM-6 PM, Sat 8 AM-12 noon
  (@s+2, 1, '07:30', '18:00'), (@s+2, 2, '07:30', '18:00'), (@s+2, 3, '07:30', '18:00'),
  (@s+2, 4, '07:30', '18:00'), (@s+2, 5, '07:30', '18:00'), (@s+2, 6, '08:00', '12:00'),
  -- Gordon Heights Xerox: Mon-Sat 6:30 AM-5 PM
  (@s+3, 1, '06:30', '17:00'), (@s+3, 2, '06:30', '17:00'), (@s+3, 3, '06:30', '17:00'),
  (@s+3, 4, '06:30', '17:00'), (@s+3, 5, '06:30', '17:00'), (@s+3, 6, '06:30', '17:00'),
  -- Barretto Print & Bind: every day 9 AM-8 PM
  (@s+4, 1, '09:00', '20:00'), (@s+4, 2, '09:00', '20:00'), (@s+4, 3, '09:00', '20:00'), (@s+4, 4, '09:00', '20:00'),
  (@s+4, 5, '09:00', '20:00'), (@s+4, 6, '09:00', '20:00'), (@s+4, 7, '09:00', '20:00'),
  -- Sta. Rita PhotoPrint: Tue-Sun 10 AM-7 PM, closed Monday
  (@s+5, 2, '10:00', '19:00'), (@s+5, 3, '10:00', '19:00'), (@s+5, 4, '10:00', '19:00'),
  (@s+5, 5, '10:00', '19:00'), (@s+5, 6, '10:00', '19:00'), (@s+5, 7, '10:00', '19:00'),
  -- Kalaklan Copy & Print: Mon-Sat 8 AM-6 PM
  (@s+6, 1, '08:00', '18:00'), (@s+6, 2, '08:00', '18:00'), (@s+6, 3, '08:00', '18:00'),
  (@s+6, 4, '08:00', '18:00'), (@s+6, 5, '08:00', '18:00'), (@s+6, 6, '08:00', '18:00'),
  -- New Cabalan Print Shop: every day 8 AM-5 PM
  (@s+7, 1, '08:00', '17:00'), (@s+7, 2, '08:00', '17:00'), (@s+7, 3, '08:00', '17:00'), (@s+7, 4, '08:00', '17:00'),
  (@s+7, 5, '08:00', '17:00'), (@s+7, 6, '08:00', '17:00'), (@s+7, 7, '08:00', '17:00');

INSERT INTO services (service_id, shop_id, category_id, service_name, description) VALUES
  (@v+1,  @s+1, 1, 'Document printing', 'PDF and Word files in black and white or color, A4 to A3.'),
  (@v+2,  @s+1, 2, 'Photo printing',    '4R and 5R glossy prints.'),
  (@v+3,  @s+1, 3, 'Photocopying',      'Bring your original to the shop. Pay at pickup.'),
  (@v+4,  @s+2, 1, 'Document printing', 'Black and white reports and handouts at low prices.'),
  (@v+5,  @s+2, 3, 'Photocopying',      'Bring your original to the shop. Pay at pickup.'),
  (@v+6,  @s+3, 1, 'Document printing', 'Black and white or color on A4 and Long.'),
  (@v+7,  @s+3, 3, 'Photocopying',      'Bring your original to the shop. Pay at pickup.'),
  (@v+8,  @s+4, 1, 'Document printing', 'Thesis and report printing on 80 gsm bond.'),
  (@v+9,  @s+4, 3, 'Photocopying',      'Bring your original to the shop. Pay at pickup.'),
  (@v+10, @s+5, 2, 'Photo printing',    '3R, 4R, 5R, 6R, 8R and A4 photos on glossy or matte paper.'),
  (@v+11, @s+5, 1, 'Document printing', 'Color documents on A4 bond or cardstock.'),
  (@v+12, @s+6, 1, 'Document printing', 'PDF and Word files. Black and white or color.'),
  (@v+13, @s+6, 2, 'Photo printing',    '4R glossy prints.'),
  (@v+14, @s+6, 3, 'Photocopying',      'Bring your original to the shop. Pay at pickup.'),
  (@v+15, @s+7, 1, 'Document printing', 'Black and white on A4, Short and Long.'),
  (@v+16, @s+7, 3, 'Photocopying',      'Bring your original to the shop. Pay at pickup.');

-- paper_size_id: 1 A4, 2 A3, 3 Short, 5 Long, 6 4R, 7 5R; paper_type_id: 1 Bond 70, 2 Bond 80, 3 glossy, 4 matte, 5 cardstock
INSERT INTO service_prices (service_id, paper_size_id, paper_type_id, color_mode, sides, price_per_page) VALUES
  (@v+1, 1, 1, 'bw', 'single', 2.50), (@v+1, 1, 1, 'bw', 'double', 2.25), (@v+1, 1, 1, 'color', 'single', 9.00),
  (@v+1, 5, 1, 'bw', 'single', 3.00), (@v+1, 2, 1, 'color', 'single', 25.00),
  (@v+2, 6, 3, 'color', 'single', 15.00), (@v+2, 7, 3, 'color', 'single', 22.00),
  (@v+3, 1, 1, 'bw', 'single', 1.50), (@v+3, 5, 1, 'bw', 'single', 2.00),
  (@v+4, 1, 1, 'bw', 'single', 1.50), (@v+4, 1, 1, 'bw', 'double', 1.25), (@v+4, 5, 1, 'bw', 'single', 2.00),
  (@v+4, 1, 1, 'color', 'single', 7.00),
  (@v+5, 1, 1, 'bw', 'single', 1.00), (@v+5, 5, 1, 'bw', 'single', 1.50),
  (@v+6, 1, 1, 'bw', 'single', 2.00), (@v+6, 1, 1, 'color', 'single', 8.00), (@v+6, 5, 1, 'bw', 'single', 2.50),
  (@v+7, 1, 1, 'bw', 'single', 1.25), (@v+7, 5, 1, 'bw', 'single', 1.75),
  (@v+8, 1, 2, 'bw', 'single', 3.00), (@v+8, 1, 2, 'bw', 'double', 2.75), (@v+8, 1, 2, 'color', 'single', 10.00),
  (@v+8, 5, 2, 'bw', 'single', 3.50),
  (@v+9, 1, 1, 'bw', 'single', 1.50), (@v+9, 5, 1, 'bw', 'single', 2.00),
  (@v+10, 6, 3, 'color', 'single', 12.00), (@v+10, 6, 4, 'color', 'single', 14.00), (@v+10, 7, 3, 'color', 'single', 20.00),
  (@v+10, 1, 3, 'color', 'single', 35.00),
  (@v+11, 1, 1, 'color', 'single', 8.00), (@v+11, 1, 5, 'color', 'single', 20.00),
  (@v+12, 1, 1, 'bw', 'single', 2.00), (@v+12, 1, 1, 'bw', 'double', 1.75), (@v+12, 1, 1, 'color', 'single', 8.00),
  (@v+12, 5, 1, 'bw', 'single', 2.50),
  (@v+13, 6, 3, 'color', 'single', 15.00),
  (@v+14, 1, 1, 'bw', 'single', 1.25), (@v+14, 5, 1, 'bw', 'single', 1.75),
  (@v+15, 1, 1, 'bw', 'single', 2.00), (@v+15, 3, 1, 'bw', 'single', 2.00), (@v+15, 5, 1, 'bw', 'single', 2.50),
  (@v+16, 1, 1, 'bw', 'single', 1.50), (@v+16, 5, 1, 'bw', 'single', 2.00);

INSERT INTO finishing_options (shop_id, option_name, kind, price_unit, unit_price, extra_minutes) VALUES
  (@s+1, 'Staple',       'other',      'per_copy',  2.00,   0), (@s+1, 'Lamination',   'lamination', 'per_sheet', 15.00,  5),
  (@s+2, 'Staple',       'other',      'per_copy',  1.00,   0), (@s+2, 'Ring binding', 'binding',    'per_copy',  30.00, 15),
  (@s+3, 'Staple',       'other',      'per_copy',  2.00,   0),
  (@s+4, 'Staple',       'other',      'per_copy',  2.00,   0), (@s+4, 'Ring binding', 'binding',    'per_copy',  35.00, 15),
  (@s+4, 'Soft binding', 'binding',    'per_copy',  60.00, 30), (@s+4, 'Hard binding', 'binding',    'per_copy', 180.00, 120),
  (@s+5, 'Lamination',   'lamination', 'per_sheet', 20.00,  5),
  (@s+6, 'Staple',       'other',      'per_copy',  2.00,   0), (@s+6, 'Ring binding', 'binding',    'per_copy',  35.00, 15),
  (@s+6, 'Lamination',   'lamination', 'per_sheet', 15.00,  5),
  (@s+7, 'Staple',       'other',      'per_copy',  1.50,   0), (@s+7, 'Lamination',   'lamination', 'per_sheet', 12.00,  5);

INSERT INTO shop_paper_stock (shop_id, paper_size_id, paper_type_id, sheets_on_hand, low_stock_threshold) VALUES
  (@s+1, 1, 1, 800, 100), (@s+1, 5, 1, 300, 50), (@s+1, 2, 1, 120, 30), (@s+1, 6, 3, 150, 30), (@s+1, 7, 3, 90, 20),
  (@s+2, 1, 1, 1500, 200), (@s+2, 5, 1, 600, 100),
  (@s+3, 1, 1, 400, 100), (@s+3, 5, 1, 40, 50),
  (@s+4, 1, 2, 1000, 150), (@s+4, 5, 2, 400, 80), (@s+4, 1, 1, 500, 100), (@s+4, 5, 1, 300, 50),
  (@s+5, 6, 3, 300, 50), (@s+5, 6, 4, 200, 40), (@s+5, 7, 3, 150, 30), (@s+5, 1, 3, 60, 15), (@s+5, 1, 1, 200, 50), (@s+5, 1, 5, 80, 20),
  (@s+6, 1, 1, 700, 100), (@s+6, 5, 1, 250, 50), (@s+6, 6, 3, 100, 20),
  (@s+7, 1, 1, 600, 100), (@s+7, 3, 1, 200, 50), (@s+7, 5, 1, 350, 50);

-- More catalog for every shop: extra services, prices, finishing options, paper stock.
-- Rows name their shop and service, so this block does not depend on IDs.
-- category_id: 1 Document, 2 Photo, 3 Photocopying, 4 Scanning, 5 Sticker, 6 Business Cards, 7 Certificates & Invitations, 8 Tarpaulin
-- paper_size_id: 1 A4, 2 A3, 3 Short, 4 Legal, 5 Long, 6 4R, 7 5R, 8 1x1, 9 1.5x1.5, 10 2x2, 11 Passport, 12 Wallet, 13 3R, 14 6R, 15 8R,
--                16 Business card, 17 2x3 ft, 18 3x4 ft, 19 4x6 ft
-- paper_type_id: 1 Bond 70, 2 Bond 80, 3 Photo glossy, 4 Photo matte, 5 Cardstock 200, 6 PDF file (scans, no paper),
--                7 Sticker paper glossy, 8 Vinyl sticker, 9 Tarpaulin
INSERT INTO services (shop_id, category_id, service_name, description)
WITH v (shop, category_id, service_name, description) AS (VALUES
  ('Kopya Hub',              1, 'Poster printing',      'A3 posters on 80 gsm bond or cardstock, in color.'),
  ('Kopya Hub',              2, 'ID photo',             'ID photos priced per photo: 1x1, 1.5x1.5, 2x2, passport or wallet size. Or a whole 4R sheet of them.'),
  ('PrintPoint',             1, 'Poster printing',      'A3 posters on bond or cardstock, black and white or color.'),
  ('PrintPoint',             2, 'Photo printing',       '4R, 5R and A4 prints on glossy paper.'),
  ('PrintHaus',              1, 'Poster printing',      'A3 posters on 80 gsm bond or cardstock, in color.'),
  ('Inkwell Copy Center',    1, 'Thesis printing',      'Thesis and research papers on 80 gsm bond.'),
  ('Gordon Heights Xerox',   2, 'Photo printing',       '3R, 4R, 6R and 8R glossy prints.'),
  ('Barretto Print & Bind',  1, 'Cover printing',       'Thesis and report covers on cardstock.'),
  ('Sta. Rita PhotoPrint',   2, 'ID photo',             'ID photos priced per photo: 1x1, 1.5x1.5, 2x2, passport or wallet size. Or a whole 4R sheet of them.'),
  ('Kalaklan Copy & Print',  7, 'Certificate printing', 'Certificates and awards on A4 cardstock, and 5x7 in (5R) invitation cards.'),
  ('New Cabalan Print Shop', 2, 'Photo printing',       '3R, 4R, 6R and 8R glossy prints.'),
  ('Kopya Hub',              4, 'Scanning',             'Bring your papers. We scan them to PDF and give you the file at pickup, by email or on your USB.'),
  ('Inkwell Copy Center',    4, 'Scanning',             'Bring your papers. We scan them to PDF and give you the file at pickup, by email or on your USB.'),
  ('Kalaklan Copy & Print',  4, 'Scanning',             'Bring your papers. We scan them to PDF and give you the file at pickup, by email or on your USB.'),
  ('Kopya Hub',              5, 'Sticker printing',     'Full-color stickers on A4 sheets: glossy sticker paper, or waterproof vinyl. Each page of your file prints on one sheet.'),
  ('PrintHaus',              5, 'Sticker printing',     'Full-color stickers on A4 sheets: glossy sticker paper, or waterproof vinyl. Each page of your file prints on one sheet.'),
  ('Kalaklan Copy & Print',  5, 'Sticker printing',     'Full-color stickers on A4 sheets: glossy sticker paper, or waterproof vinyl. Each page of your file prints on one sheet.'),
  ('Kopya Hub',              6, 'Business cards',       'Business cards on cardstock, 2x3.5 in. One copy is one card: 100 copies = 100 cards. The price is per printed side. For a back side, upload a 2-page file and choose double-sided.'),
  ('PrintHaus',              6, 'Business cards',       'Business cards on cardstock, 2x3.5 in. One copy is one card: 100 copies = 100 cards. The price is per printed side. For a back side, upload a 2-page file and choose double-sided.'),
  ('Kalaklan Copy & Print',  6, 'Business cards',       'Business cards on cardstock, 2x3.5 in. One copy is one card: 100 copies = 100 cards. The price is per printed side. For a back side, upload a 2-page file and choose double-sided.'),
  ('Kopya Hub',              7, 'Certificates & invitations', 'Certificates and awards on A4 or Short cardstock, and 5x7 in (5R) invitation cards.'),
  ('PrintHaus',              7, 'Certificates & invitations', 'Certificates and awards on A4 cardstock, and 5x7 in (5R) invitation cards.'),
  ('Kopya Hub',              8, 'Tarpaulin printing',   'Full-color tarpaulins for events, birthdays and stores: 2x3, 3x4 or 4x6 ft. Each page of your file prints as one tarpaulin.'),
  ('PrintHaus',              8, 'Tarpaulin printing',   'Full-color tarpaulins for events, birthdays and stores: 2x3, 3x4 or 4x6 ft. Each page of your file prints as one tarpaulin.'),
  ('Kalaklan Copy & Print',  8, 'Tarpaulin printing',   'Full-color tarpaulins for events, birthdays and stores: 2x3, 3x4 or 4x6 ft. Each page of your file prints as one tarpaulin.'))
SELECT sh.shop_id, v.category_id, v.service_name, v.description FROM v JOIN shops sh ON sh.shop_name = v.shop;

INSERT INTO service_prices (service_id, paper_size_id, paper_type_id, color_mode, sides, price_per_page)
WITH v (shop, service_name, paper_size_id, paper_type_id, color_mode, sides, price) AS (VALUES
  ('Kopya Hub', 'Document printing', 2, 1, 'bw',    'single',  5.00),
  ('Kopya Hub', 'Document printing', 2, 1, 'color', 'single', 18.00),
  ('Kopya Hub', 'Document printing', 4, 1, 'bw',    'single',  2.50),
  ('Kopya Hub', 'Document printing', 1, 2, 'bw',    'single',  2.50),
  ('Kopya Hub', 'Document printing', 5, 1, 'color', 'single', 10.00),
  ('Kopya Hub', 'Document printing', 3, 1, 'color', 'single',  8.00),
  ('Kopya Hub', 'Photo printing',    7, 3, 'color', 'single', 22.00),
  ('Kopya Hub', 'Photo printing',    6, 4, 'color', 'single', 17.00),
  ('Kopya Hub', 'Photocopying',      4, 1, 'bw',    'single',  1.75),
  ('Kopya Hub', 'Photocopying',      2, 1, 'bw',    'single',  4.00),
  ('Kopya Hub', 'Poster printing',   2, 2, 'color', 'single', 20.00),
  ('Kopya Hub', 'Poster printing',   2, 5, 'color', 'single', 45.00),
  ('Kopya Hub', 'ID photo',          6, 3, 'color', 'single', 30.00),
  ('Kopya Hub', 'ID photo',          8, 3, 'color', 'single',  8.00),
  ('Kopya Hub', 'ID photo',          9, 3, 'color', 'single', 10.00),
  ('Kopya Hub', 'ID photo',         10, 3, 'color', 'single', 12.00),
  ('Kopya Hub', 'ID photo',         11, 3, 'color', 'single', 15.00),
  ('Kopya Hub', 'ID photo',         12, 3, 'color', 'single', 20.00),
  ('PrintPoint', 'Poster printing',  2, 1, 'bw',    'single',  6.00),
  ('PrintPoint', 'Poster printing',  2, 2, 'color', 'single', 18.00),
  ('PrintPoint', 'Poster printing',  2, 5, 'color', 'single', 40.00),
  ('PrintPoint', 'Photo printing',   6, 3, 'color', 'single', 14.00),
  ('PrintPoint', 'Photo printing',   7, 3, 'color', 'single', 20.00),
  ('PrintPoint', 'Photo printing',   1, 3, 'color', 'single', 32.00),
  ('PrintHaus', 'Document printing', 4, 1, 'bw',    'single',  3.00),
  ('PrintHaus', 'Document printing', 1, 2, 'bw',    'single',  3.00),
  ('PrintHaus', 'Photo printing',    6, 4, 'color', 'single', 17.00),
  ('PrintHaus', 'Photo printing',    1, 3, 'color', 'single', 38.00),
  ('PrintHaus', 'Poster printing',   2, 2, 'color', 'single', 22.00),
  ('PrintHaus', 'Poster printing',   2, 5, 'color', 'single', 45.00),
  ('Inkwell Copy Center', 'Document printing', 3, 1, 'bw', 'single', 1.50),
  ('Inkwell Copy Center', 'Document printing', 4, 1, 'bw', 'single', 2.00),
  ('Inkwell Copy Center', 'Document printing', 5, 1, 'bw', 'double', 1.75),
  ('Inkwell Copy Center', 'Photocopying',      1, 1, 'bw', 'double', 0.85),
  ('Inkwell Copy Center', 'Photocopying',      4, 1, 'bw', 'single', 1.50),
  ('Inkwell Copy Center', 'Thesis printing',   1, 2, 'bw',    'single', 2.50),
  ('Inkwell Copy Center', 'Thesis printing',   1, 2, 'bw',    'double', 2.25),
  ('Inkwell Copy Center', 'Thesis printing',   1, 2, 'color', 'single', 9.00),
  ('Inkwell Copy Center', 'Thesis printing',   3, 2, 'bw',    'single', 2.50),
  ('Inkwell Copy Center', 'Thesis printing',   3, 2, 'bw',    'double', 2.25),
  ('Inkwell Copy Center', 'Thesis printing',   3, 2, 'color', 'single', 9.00),
  ('Inkwell Copy Center', 'Thesis printing',   5, 2, 'bw',    'single', 3.00),
  ('Inkwell Copy Center', 'Thesis printing',   5, 2, 'bw',    'double', 2.75),
  ('Inkwell Copy Center', 'Thesis printing',   5, 2, 'color', 'single', 10.00),
  ('Gordon Heights Xerox', 'Document printing', 1, 1, 'bw',    'double',  1.75),
  ('Gordon Heights Xerox', 'Document printing', 5, 1, 'color', 'single', 10.00),
  ('Gordon Heights Xerox', 'Photocopying',      4, 1, 'bw',    'single',  1.75),
  ('Gordon Heights Xerox', 'Photo printing',    6, 3, 'color', 'single', 15.00),
  ('Gordon Heights Xerox', 'Photo printing',   13, 3, 'color', 'single', 10.00),
  ('Gordon Heights Xerox', 'Photo printing',   14, 3, 'color', 'single', 28.00),
  ('Gordon Heights Xerox', 'Photo printing',   15, 3, 'color', 'single', 35.00),
  ('Barretto Print & Bind', 'Document printing', 5, 2, 'color', 'single', 12.00),
  ('Barretto Print & Bind', 'Document printing', 3, 2, 'bw',    'single',  3.00),
  ('Barretto Print & Bind', 'Photocopying',      1, 1, 'bw',    'double',  1.25),
  ('Barretto Print & Bind', 'Photocopying',      4, 1, 'bw',    'single',  2.00),
  ('Barretto Print & Bind', 'Cover printing',    1, 5, 'bw',    'single', 10.00),
  ('Barretto Print & Bind', 'Cover printing',    1, 5, 'color', 'single', 25.00),
  ('Barretto Print & Bind', 'Cover printing',    3, 5, 'bw',    'single', 10.00),
  ('Barretto Print & Bind', 'Cover printing',    3, 5, 'color', 'single', 25.00),
  ('Barretto Print & Bind', 'Cover printing',    5, 5, 'bw',    'single', 12.00),
  ('Barretto Print & Bind', 'Cover printing',    5, 5, 'color', 'single', 28.00),
  ('Sta. Rita PhotoPrint', 'Photo printing',    7, 4, 'color', 'single', 22.00),
  ('Sta. Rita PhotoPrint', 'Photo printing',   13, 3, 'color', 'single',  8.00),
  ('Sta. Rita PhotoPrint', 'Photo printing',   14, 3, 'color', 'single', 25.00),
  ('Sta. Rita PhotoPrint', 'Photo printing',   15, 3, 'color', 'single', 32.00),
  ('Sta. Rita PhotoPrint', 'Document printing', 5, 1, 'color', 'single', 10.00),
  ('Sta. Rita PhotoPrint', 'ID photo',          6, 3, 'color', 'single', 35.00),
  ('Sta. Rita PhotoPrint', 'ID photo',          8, 3, 'color', 'single',  7.00),
  ('Sta. Rita PhotoPrint', 'ID photo',          9, 3, 'color', 'single',  9.00),
  ('Sta. Rita PhotoPrint', 'ID photo',         10, 3, 'color', 'single', 10.00),
  ('Sta. Rita PhotoPrint', 'ID photo',         11, 3, 'color', 'single', 14.00),
  ('Sta. Rita PhotoPrint', 'ID photo',         12, 3, 'color', 'single', 18.00),
  ('Kalaklan Copy & Print', 'Document printing',    3, 1, 'bw',    'single',  2.00),
  ('Kalaklan Copy & Print', 'Document printing',    4, 1, 'bw',    'single',  2.50),
  ('Kalaklan Copy & Print', 'Photo printing',       7, 3, 'color', 'single', 22.00),
  ('Kalaklan Copy & Print', 'Photo printing',       6, 4, 'color', 'single', 17.00),
  ('Kalaklan Copy & Print', 'Photocopying',         1, 1, 'bw',    'double',  1.00),
  ('Kalaklan Copy & Print', 'Certificate printing', 1, 5, 'color', 'single', 20.00),
  ('New Cabalan Print Shop', 'Document printing', 1, 1, 'bw',    'double', 1.75),
  ('New Cabalan Print Shop', 'Document printing', 1, 1, 'color', 'single', 8.00),
  ('New Cabalan Print Shop', 'Document printing', 4, 1, 'bw',    'single', 2.50),
  ('New Cabalan Print Shop', 'Photocopying',      4, 1, 'bw',    'single', 1.75),
  ('New Cabalan Print Shop', 'Photo printing',    6, 3, 'color', 'single', 14.00),
  ('New Cabalan Print Shop', 'Photo printing',   13, 3, 'color', 'single',  9.00),
  ('New Cabalan Print Shop', 'Photo printing',   14, 3, 'color', 'single', 26.00),
  ('New Cabalan Print Shop', 'Photo printing',   15, 3, 'color', 'single', 32.00),
  ('Kopya Hub',             'Scanning', 1, 6, 'bw',    'single', 3.00),
  ('Kopya Hub',             'Scanning', 1, 6, 'color', 'single', 5.00),
  ('Kopya Hub',             'Scanning', 5, 6, 'bw',    'single', 4.00),
  ('Inkwell Copy Center',   'Scanning', 1, 6, 'bw',    'single', 2.50),
  ('Inkwell Copy Center',   'Scanning', 1, 6, 'color', 'single', 4.50),
  ('Kalaklan Copy & Print', 'Scanning', 1, 6, 'bw',    'single', 3.00),
  ('Kalaklan Copy & Print', 'Scanning', 4, 6, 'bw',    'single', 3.50),
  ('Kopya Hub',             'Sticker printing', 1, 7, 'color', 'single', 30.00),
  ('Kopya Hub',             'Sticker printing', 1, 8, 'color', 'single', 55.00),
  ('PrintHaus',             'Sticker printing', 1, 7, 'color', 'single', 28.00),
  ('PrintHaus',             'Sticker printing', 1, 8, 'color', 'single', 50.00),
  ('Kalaklan Copy & Print', 'Sticker printing', 1, 7, 'color', 'single', 25.00),
  ('Kalaklan Copy & Print', 'Sticker printing', 1, 8, 'color', 'single', 45.00),
  ('Kopya Hub',             'Business cards', 16, 5, 'color', 'single', 2.50),
  ('Kopya Hub',             'Business cards', 16, 5, 'color', 'double', 2.00),
  ('PrintHaus',             'Business cards', 16, 5, 'color', 'single', 2.25),
  ('PrintHaus',             'Business cards', 16, 5, 'color', 'double', 1.75),
  ('Kalaklan Copy & Print', 'Business cards', 16, 5, 'color', 'single', 2.00),
  ('Kalaklan Copy & Print', 'Business cards', 16, 5, 'color', 'double', 1.50),
  ('Kopya Hub',             'Certificates & invitations', 1, 5, 'color', 'single', 20.00),
  ('Kopya Hub',             'Certificates & invitations', 3, 5, 'color', 'single', 20.00),
  ('Kopya Hub',             'Certificates & invitations', 7, 5, 'color', 'single', 15.00),
  ('PrintHaus',             'Certificates & invitations', 1, 5, 'color', 'single', 22.00),
  ('PrintHaus',             'Certificates & invitations', 7, 5, 'color', 'single', 15.00),
  ('Kalaklan Copy & Print', 'Certificate printing',       7, 5, 'color', 'single', 12.00),
  ('Kopya Hub',             'Tarpaulin printing', 17, 9, 'color', 'single',  90.00),
  ('Kopya Hub',             'Tarpaulin printing', 18, 9, 'color', 'single', 180.00),
  ('Kopya Hub',             'Tarpaulin printing', 19, 9, 'color', 'single', 360.00),
  ('PrintHaus',             'Tarpaulin printing', 17, 9, 'color', 'single',  84.00),
  ('PrintHaus',             'Tarpaulin printing', 18, 9, 'color', 'single', 168.00),
  ('PrintHaus',             'Tarpaulin printing', 19, 9, 'color', 'single', 336.00),
  ('Kalaklan Copy & Print', 'Tarpaulin printing', 17, 9, 'color', 'single',  72.00),
  ('Kalaklan Copy & Print', 'Tarpaulin printing', 18, 9, 'color', 'single', 144.00),
  ('Kalaklan Copy & Print', 'Tarpaulin printing', 19, 9, 'color', 'single', 288.00))
SELECT s.service_id, v.paper_size_id, v.paper_type_id, v.color_mode, v.sides, v.price
  FROM v JOIN shops sh ON sh.shop_name = v.shop JOIN services s ON s.shop_id = sh.shop_id AND s.service_name = v.service_name;

INSERT INTO finishing_options (shop_id, option_name, kind, price_unit, unit_price, extra_minutes)
WITH v (shop, option_name, kind, price_unit, unit_price, extra_minutes) AS (VALUES
  ('Kopya Hub',              'Hole punch',          'other',      'per_copy',   1.00,  0),
  ('Kopya Hub',              'Soft binding',        'binding',    'per_copy',  60.00, 30),
  ('Kopya Hub',              'Clear book cover',    'other',      'per_copy',  10.00,  5),
  ('Kopya Hub',              'Folding',             'other',      'per_sheet',  1.00,  5),
  ('PrintPoint',             'Lamination',          'lamination', 'per_sheet', 20.00,  5),
  ('PrintPoint',             'Foam board mounting', 'other',      'per_sheet', 80.00, 30),
  ('PrintPoint',             'Trimming',            'other',      'per_sheet',  2.00,  5),
  ('PrintHaus',              'Ring binding',        'binding',    'per_copy',  35.00, 15),
  ('PrintHaus',              'Clear book cover',    'other',      'per_copy',  10.00,  5),
  ('PrintHaus',              'Folding',             'other',      'per_sheet',  1.00,  5),
  ('Inkwell Copy Center',    'Hole punch',          'other',      'per_copy',   1.00,  0),
  ('Inkwell Copy Center',    'Soft binding',        'binding',    'per_copy',  55.00, 30),
  ('Inkwell Copy Center',    'Lamination',          'lamination', 'per_sheet', 15.00,  5),
  ('Gordon Heights Xerox',   'Ring binding',        'binding',    'per_copy',  30.00, 15),
  ('Gordon Heights Xerox',   'Lamination',          'lamination', 'per_sheet', 15.00,  5),
  ('Gordon Heights Xerox',   'Hole punch',          'other',      'per_copy',   1.00,  0),
  ('Barretto Print & Bind',  'Lamination',          'lamination', 'per_sheet', 15.00,  5),
  ('Barretto Print & Bind',  'Clear book cover',    'other',      'per_copy',  10.00,  5),
  ('Barretto Print & Bind',  'Gold foil title',     'other',      'per_copy',  80.00, 60),
  ('Sta. Rita PhotoPrint',   'Cutting',             'other',      'per_sheet',  2.00,  5),
  ('Sta. Rita PhotoPrint',   'Photo sleeve',        'other',      'per_copy',   5.00,  0),
  ('Sta. Rita PhotoPrint',   'Ref magnet backing',  'other',      'per_sheet', 25.00, 10),
  ('Kalaklan Copy & Print',  'Hole punch',          'other',      'per_copy',   1.00,  0),
  ('Kalaklan Copy & Print',  'Soft binding',        'binding',    'per_copy',  55.00, 30),
  ('Kalaklan Copy & Print',  'Folding',             'other',      'per_sheet',  1.00,  5),
  ('New Cabalan Print Shop', 'Ring binding',        'binding',    'per_copy',  30.00, 15),
  ('New Cabalan Print Shop', 'Hole punch',          'other',      'per_copy',   1.00,  0),
  ('New Cabalan Print Shop', 'Clear book cover',    'other',      'per_copy',  10.00,  5))
SELECT sh.shop_id, v.option_name, v.kind, v.price_unit, v.unit_price, v.extra_minutes FROM v JOIN shops sh ON sh.shop_name = v.shop;

-- Business cards and tarpaulins count pieces, not sheets, so they get their own amounts.
-- An order is often 100 cards. Kalaklan's 4x6 ft tarpaulins start at the warning level.
INSERT INTO shop_paper_stock (shop_id, paper_size_id, paper_type_id, sheets_on_hand, low_stock_threshold)
WITH v (shop, paper_size_id, paper_type_id, on_hand, threshold) AS (VALUES
  ('Kopya Hub',             16, 5, 800, 200), ('Kopya Hub',             17, 9, 20, 3), ('Kopya Hub',             18, 9, 15, 3), ('Kopya Hub',             19, 9, 10, 3),
  ('PrintHaus',             16, 5, 600, 200), ('PrintHaus',             17, 9, 25, 3), ('PrintHaus',             18, 9, 20, 3), ('PrintHaus',             19, 9, 12, 3),
  ('Kalaklan Copy & Print', 16, 5, 400, 200), ('Kalaklan Copy & Print', 17, 9, 15, 3), ('Kalaklan Copy & Print', 18, 9, 10, 3), ('Kalaklan Copy & Print', 19, 9,  3, 3))
SELECT sh.shop_id, v.paper_size_id, v.paper_type_id, v.on_hand, v.threshold FROM v JOIN shops sh ON sh.shop_name = v.shop;

-- Paper stock for every priced paper a shop does not stock yet (not the PDF file of scans).
-- Amounts vary by shop and paper; a few start at or below the warning level.
INSERT INTO shop_paper_stock (shop_id, paper_size_id, paper_type_id, sheets_on_hand, low_stock_threshold)
SELECT x.shop_id, x.paper_size_id, x.paper_type_id,
       IF(x.paper_type_id IN (1, 2), 40, 10) + (x.shop_id * 37 + x.paper_size_id * 53 + x.paper_type_id * 11) % IF(x.paper_type_id IN (1, 2), 600, 160),
       IF(x.paper_type_id IN (1, 2), 100, 40)
  FROM (SELECT DISTINCT s.shop_id, p.paper_size_id, p.paper_type_id
          FROM service_prices p JOIN services s USING (service_id)
          JOIN paper_types t ON t.paper_type_id = p.paper_type_id
         WHERE t.is_paper = 1) x
 WHERE NOT EXISTS (SELECT 1 FROM shop_paper_stock st
                    WHERE st.shop_id = x.shop_id AND st.paper_size_id = x.paper_size_id AND st.paper_type_id = x.paper_type_id);

-- Demo shop ratings from the verified demo customers, so the shop list shows good
-- and poor shops. In the app a customer rates a shop only from a completed order.
-- New Cabalan Print Shop stays unrated on purpose ("No ratings yet").
INSERT INTO shop_ratings (customer_user_id, shop_id, stars)
WITH v (email, shop, stars) AS (VALUES
  ('juan.student@printmo.test',    'Kopya Hub', 5),
  ('carlo.student@printmo.test',   'Kopya Hub', 5),
  ('bea.student@printmo.test',     'Kopya Hub', 4),
  ('miguel.student@printmo.test',  'Kopya Hub', 5),
  ('jasmine.faculty@printmo.test', 'Kopya Hub', 5),
  ('roberto.staff@printmo.test',   'Kopya Hub', 4),
  ('carlo.student@printmo.test',   'Sta. Rita PhotoPrint', 5),
  ('bea.student@printmo.test',     'Sta. Rita PhotoPrint', 5),
  ('jasmine.faculty@printmo.test', 'Sta. Rita PhotoPrint', 4),
  ('roberto.staff@printmo.test',   'Sta. Rita PhotoPrint', 4),
  ('juan.student@printmo.test',    'PrintHaus', 4),
  ('miguel.student@printmo.test',  'PrintHaus', 4),
  ('bea.student@printmo.test',     'PrintHaus', 5),
  ('carlo.student@printmo.test',   'Inkwell Copy Center', 4),
  ('jasmine.faculty@printmo.test', 'Inkwell Copy Center', 3),
  ('roberto.staff@printmo.test',   'Inkwell Copy Center', 4),
  ('juan.student@printmo.test',    'Barretto Print & Bind', 3),
  ('miguel.student@printmo.test',  'Barretto Print & Bind', 4),
  ('bea.student@printmo.test',     'Barretto Print & Bind', 3),
  ('carlo.student@printmo.test',   'Kalaklan Copy & Print', 3),
  ('roberto.staff@printmo.test',   'Kalaklan Copy & Print', 2),
  ('juan.student@printmo.test',    'Gordon Heights Xerox', 2),
  ('bea.student@printmo.test',     'Gordon Heights Xerox', 1),
  ('miguel.student@printmo.test',  'Gordon Heights Xerox', 2),
  ('jasmine.faculty@printmo.test', 'Gordon Heights Xerox', 3))
SELECT u.user_id, sh.shop_id, v.stars FROM v JOIN users u ON u.email = v.email JOIN shops sh ON sh.shop_name = v.shop;

-- GCash fee: these shops add 2% when the customer pays by GCash; the others add none.
UPDATE shops SET gcash_fee_pct = 2.00 WHERE shop_name IN ('Kopya Hub', 'PrintHaus');

-- 2 more shops waiting for the admin, so the verification can be shown (same password).
-- No services or hours yet: the merchant adds them after the admin verifies the shop.
SET @u = (SELECT MAX(user_id) FROM users), @f = (SELECT MAX(file_id) FROM verification_files),
    @s = (SELECT MAX(shop_id) FROM shops);

INSERT INTO users (user_id, email, password_hash, role, first_name, last_name, phone) VALUES
  (@u+1, 'rhea.merchant@printmo.test',  '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Rhea',  'Villamor', '+639271112308'),
  (@u+2, 'tomas.merchant@printmo.test', '$2y$10$oa3./x8ajUUp8vCIfvsAAegy66s0y/Wq1coGVbJ1Y2P3Tp6k/yQoO', 'merchant', 'Tomas', 'Aguilar',  '+639271112309');

INSERT INTO verification_files (file_id, owner_user_id, purpose, original_name, stored_name, file_type, size_bytes) VALUES
  (@f+1, @u+1, 'business_permit', 'pagasa-permit.jpg', CONCAT('demo', LPAD(@f+1, 29, '0'), '.jpg'), 'jpg', 1000),
  (@f+2, @u+2, 'business_permit', 'asinan-permit.jpg', CONCAT('demo', LPAD(@f+2, 29, '0'), '.jpg'), 'jpg', 1000);

INSERT INTO account_activity_logs (user_id, action, detail) VALUES
  (@u+1, 'registered', 'Demo account'), (@u+2, 'registered', 'Demo account');

INSERT INTO shops (shop_id, owner_user_id, shop_name, description, contact_number, permit_number, permit_file_id,
                   address_line, barangay, city, landmark, maps_url,
                   student_discount_pct, faculty_staff_discount_pct, verification_status, reviewed_by_user_id, reviewed_at) VALUES
  (@s+1, @u+1, 'Pag-asa Print Center', 'Document printing, photocopying and ID photos near the Pag-asa covered court.',
   '+639271112308', 'BP-2026-1010', @f+1, '18 Gordon Avenue', 'Pag-asa', 'Olongapo City', 'Near the Pag-asa covered court', NULL,
   5.00, 5.00, 'pending', NULL, NULL),
  (@s+2, @u+2, 'Asinan Quick Print', 'Quick black and white printing and spiral binding for students.',
   '+639271112309', 'BP-2026-1111', @f+2, '56 Fendler Street', 'Asinan', 'Olongapo City', NULL, NULL,
   10.00, 0.00, 'pending', NULL, NULL);

-- Past orders: 12 completed, cash-paid orders per verified shop (August to November 2026),
-- so every verified shop shows more than 5,000 pesos of earnings: each order is at least
-- 500 pesos before a discount of at most 10 %. Pending shops have no orders.
-- One item per order, no finishing, commission 0 % (as in config.example.php).
-- Uploaded files are already deleted, 30 days after the order, as the scheduled job does.
-- Stock is not deducted: the paper stock above is today's.
-- IDs follow the rows above, so this block also runs on a database that already has orders.
SET @o = (SELECT COALESCE(MAX(order_id), 0) FROM orders),
    @d = (SELECT COALESCE(MAX(document_id), 0) FROM documents),
    @c = (SELECT COUNT(*) FROM customer_profiles WHERE verification_status = 'verified');

CREATE TEMPORARY TABLE demo_orders AS
SELECT y.*, y.selected_pages * y.copies AS printed_pages,
       IF(y.sides = 'double', (y.selected_pages + 1) DIV 2, y.selected_pages) * y.copies AS sheets_used,
       y.price_per_page * y.selected_pages * y.copies AS line_total
  FROM (SELECT x.*,
               -- photos: 1 picture, many copies; other items: 1 to 3 copies of enough pages
               IF(x.input_mode = 'image_only', LEAST(100, CEIL(x.target / x.price_per_page)), 1 + x.seq % 3) AS copies,
               IF(x.input_mode = 'image_only', 1, CEIL(x.target / (x.price_per_page * (1 + x.seq % 3)))) AS selected_pages
          FROM (WITH RECURSIVE n (seq) AS (SELECT 0 UNION ALL SELECT seq + 1 FROM n WHERE seq < 11),
                sh AS (SELECT shop_id, owner_user_id, student_discount_pct, faculty_staff_discount_pct, gcash_fee_pct,
                              ROW_NUMBER() OVER (ORDER BY shop_id) - 1 AS shop_no
                         FROM shops WHERE verification_status = 'verified'),
                cu AS (SELECT user_id, customer_type, ROW_NUMBER() OVER (ORDER BY user_id) - 1 AS cust_no
                         FROM customer_profiles WHERE verification_status = 'verified'),
                pr AS (SELECT s.shop_id, s.service_id, s.service_name, c.input_mode, p.paper_size_id, p.paper_type_id,
                              p.color_mode, p.sides, p.price_per_page,
                              ROW_NUMBER() OVER (PARTITION BY s.shop_id ORDER BY p.service_price_id) - 1 AS price_no,
                              COUNT(*) OVER (PARTITION BY s.shop_id) AS prices
                         FROM service_prices p JOIN services s USING (service_id) JOIN service_categories c USING (category_id)
                        WHERE p.is_available = 1 AND s.is_available = 1)
                -- CAST: a user variable here makes the column DECIMAL, which breaks the order number
                SELECT CAST(@o + sh.shop_no * 12 + n.seq + 1 AS UNSIGNED) AS order_id,
                       CAST(@d + sh.shop_no * 12 + n.seq + 1 AS UNSIGNED) AS document_id, n.seq, sh.shop_id, sh.owner_user_id,
                       cu.user_id AS customer_user_id, cu.customer_type,
                       IF(cu.customer_type = 'student', sh.student_discount_pct, sh.faculty_staff_discount_pct) AS discount_pct,
                       sh.gcash_fee_pct, pr.service_id, pr.service_name, pr.input_mode, pr.paper_size_id, pr.paper_type_id,
                       pr.color_mode, pr.sides, pr.price_per_page,
                       500 + (n.seq * 97 + sh.shop_id * 31) % 300 AS target,   -- pesos before the discount, 500 to 799
                       TIMESTAMP('2026-08-01 09:00:00') + INTERVAL (n.seq * 8 + sh.shop_no) DAY
                         + INTERVAL ((n.seq * 5 + sh.shop_no) % 8) HOUR AS created_at
                  FROM sh CROSS JOIN n
                  JOIN cu ON cu.cust_no = (n.seq + sh.shop_no) % @c
                  JOIN pr ON pr.shop_id = sh.shop_id AND pr.price_no = (n.seq * 11 + sh.shop_no) % pr.prices) x) y;

INSERT INTO documents (document_id, owner_user_id, original_name, stored_name, file_type, size_bytes,
                       page_count, page_count_verified, uploaded_at, file_deleted_at)
SELECT document_id, customer_user_id,
       IF(input_mode = 'image_only', CONCAT('photo_', LPAD(seq + 1, 2, '0'), '.jpg'), CONCAT(REPLACE(service_name, ' ', '_'), '.pdf')),
       CONCAT('demo', LPAD(document_id, 29, '0'), IF(input_mode = 'image_only', '.jpg', '.pdf')),
       IF(input_mode = 'image_only', 'jpg', 'pdf'), 40000 + 2000 * selected_pages,
       selected_pages, 1, created_at - INTERVAL 15 MINUTE, created_at + INTERVAL 30 DAY
  FROM demo_orders WHERE input_mode <> 'no_file';

INSERT INTO orders (order_id, order_number, customer_user_id, shop_id, status, payment_status, payment_method,
                    customer_type, discount_pct, commission_pct, gcash_fee_pct, subtotal, discount_amount, total_amount,
                    estimated_ready_at, pickup_deadline, paid_at, created_at, updated_at)
SELECT order_id, CONCAT('EPS-', DATE_FORMAT(created_at, '%Y%m%d'), '-', LPAD(order_id, 6, '0')),
       customer_user_id, shop_id, 'completed', 'paid', 'cash', customer_type, discount_pct, 0.00, gcash_fee_pct,
       line_total, ROUND(line_total * discount_pct / 100, 2), line_total - ROUND(line_total * discount_pct / 100, 2),
       created_at + INTERVAL 2 HOUR, created_at + INTERVAL 2 HOUR + INTERVAL 3 DAY, created_at + INTERVAL 1 DAY,
       created_at, created_at + INTERVAL 1 DAY
  FROM demo_orders;

INSERT INTO order_items (order_id, service_id, service_name, document_id, paper_size_id, paper_type_id, color_mode, sides,
                         page_selection, selected_pages, pages_verified, copies, printed_pages, sheets_used,
                         price_per_page, finishing_total, line_total)
SELECT order_id, service_id, service_name, IF(input_mode = 'no_file', NULL, document_id), paper_size_id, paper_type_id,
       color_mode, sides, NULL, selected_pages, 1, copies, printed_pages, sheets_used, price_per_page, 0.00, line_total
  FROM demo_orders;

-- The customer places the order; the shop owner moves it on, and it is picked up and paid the next day.
INSERT INTO order_status_history (order_id, from_status, to_status, changed_by_user_id, created_at)
WITH st (from_status, to_status, minutes) AS (VALUES
  (NULL, 'pending', 0), ('pending', 'confirmed', 10), ('confirmed', 'printing', 30),
  ('printing', 'ready_for_pickup', 120), ('ready_for_pickup', 'completed', 1440))
SELECT d.order_id, st.from_status, st.to_status, IF(st.to_status = 'pending', d.customer_user_id, d.owner_user_id),
       d.created_at + INTERVAL st.minutes MINUTE
  FROM demo_orders d CROSS JOIN st;

DROP TEMPORARY TABLE demo_orders;

-- Recent orders, counted back from the moment this file is imported, so the merchant
-- dashboards show activity. Per verified shop: 6 completed, cash-paid orders over the
-- 10 days before the import day (imported on Dec 15: Dec 5 to 14), and 4 open, unpaid
-- orders: one placed online just now (pending), and three placed the day before in shop
-- hours (ready for pickup at 8 AM, printing at 2 PM, confirmed at 4 PM).
-- Files: each demo customer has a 10-page handout (PDF) and a photo (JPG), used again in
-- their orders. This file cannot create the files themselves: until they are put in
-- storage/uploads/documents, the shop sees "file missing" when it opens one.
-- Stock is not deducted.
INSERT INTO documents (owner_user_id, original_name, stored_name, file_type, size_bytes, page_count, page_count_verified, uploaded_at)
SELECT u.user_id, f.original_name, CONCAT('demo-', SUBSTRING_INDEX(u.email, '@', 1), f.suffix), f.file_type, f.size_bytes,
       f.pages, 1, CURDATE() - INTERVAL 11 DAY
  FROM users u JOIN customer_profiles cp USING (user_id)
 CROSS JOIN (SELECT 'Print_Job.pdf' AS original_name, '-handout.pdf' AS suffix, 'pdf' AS file_type, 30000 AS size_bytes, 10 AS pages
             UNION ALL SELECT 'Photo.jpg', '-photo.jpg', 'jpg', 60000, 1) f
 WHERE cp.verification_status = 'verified' AND u.email LIKE '%@printmo.test'
   AND NOT EXISTS (SELECT 1 FROM documents d WHERE d.stored_name = CONCAT('demo-', SUBSTRING_INDEX(u.email, '@', 1), f.suffix));

SET @o = (SELECT COALESCE(MAX(order_id), 0) FROM orders),
    @c = (SELECT COUNT(*) FROM customer_profiles cp JOIN users u USING (user_id)
           WHERE cp.verification_status = 'verified' AND u.email LIKE '%@printmo.test');

CREATE TEMPORARY TABLE demo_recent AS
SELECT y.*, y.selected_pages * y.copies AS printed_pages,
       IF(y.sides = 'double', (y.selected_pages + 1) DIV 2, y.selected_pages) * y.copies AS sheets_used,
       y.price_per_page * y.selected_pages * y.copies AS line_total
  FROM (SELECT x.*,
               -- no file: 1 to 3 copies of enough pages; photo, or a handout page that costs a lot
               -- (tarpaulin, certificate): page 1 only, many copies; else all 10 pages
               CASE WHEN x.input_mode = 'no_file' THEN 1 + x.seq % 3
                    WHEN x.input_mode = 'image_only' OR x.price_per_page * 10 > x.target THEN LEAST(100, CEIL(x.target / x.price_per_page))
                    ELSE LEAST(100, CEIL(x.target / (x.price_per_page * 10))) END AS copies,
               CASE WHEN x.input_mode = 'no_file' THEN CEIL(x.target / (x.price_per_page * (1 + x.seq % 3)))
                    WHEN x.input_mode = 'image_only' OR x.price_per_page * 10 > x.target THEN 1
                    ELSE 10 END AS selected_pages,
               IF(x.input_mode = 'any_document' AND x.price_per_page * 10 > x.target, '1', NULL) AS page_selection,
               CASE x.input_mode WHEN 'no_file' THEN NULL WHEN 'image_only' THEN x.photo_id ELSE x.handout_id END AS document_id
          FROM (WITH RECURSIVE n (seq) AS (SELECT 0 UNION ALL SELECT seq + 1 FROM n WHERE seq < 9),
                sh AS (SELECT shop_id, owner_user_id, student_discount_pct, faculty_staff_discount_pct, gcash_fee_pct,
                              ROW_NUMBER() OVER (ORDER BY shop_id) - 1 AS shop_no
                         FROM shops WHERE verification_status = 'verified'),
                cu AS (SELECT cp.user_id, cp.customer_type, hd.document_id AS handout_id, ph.document_id AS photo_id,
                              ROW_NUMBER() OVER (ORDER BY cp.user_id) - 1 AS cust_no
                         FROM customer_profiles cp JOIN users u USING (user_id)
                         JOIN documents hd ON hd.stored_name = CONCAT('demo-', SUBSTRING_INDEX(u.email, '@', 1), '-handout.pdf')
                         JOIN documents ph ON ph.stored_name = CONCAT('demo-', SUBSTRING_INDEX(u.email, '@', 1), '-photo.jpg')
                        WHERE cp.verification_status = 'verified'),
                pr AS (SELECT s.shop_id, s.service_id, s.service_name, c.input_mode, p.paper_size_id, p.paper_type_id,
                              p.color_mode, p.sides, p.price_per_page,
                              ROW_NUMBER() OVER (PARTITION BY s.shop_id ORDER BY p.service_price_id) - 1 AS price_no,
                              COUNT(*) OVER (PARTITION BY s.shop_id) AS prices
                         FROM service_prices p JOIN services s USING (service_id) JOIN service_categories c USING (category_id)
                        WHERE p.is_available = 1 AND s.is_available = 1)
                -- CAST: a user variable here makes the column DECIMAL, which breaks the order number
                SELECT CAST(@o + sh.shop_no * 10 + n.seq + 1 AS UNSIGNED) AS order_id, n.seq, sh.shop_id, sh.owner_user_id,
                       cu.user_id AS customer_user_id, cu.customer_type, cu.handout_id, cu.photo_id,
                       IF(cu.customer_type = 'student', sh.student_discount_pct, sh.faculty_staff_discount_pct) AS discount_pct,
                       sh.gcash_fee_pct, pr.service_id, pr.service_name, pr.input_mode, pr.paper_size_id, pr.paper_type_id,
                       pr.color_mode, pr.sides, pr.price_per_page,
                       150 + (n.seq * 67 + sh.shop_id * 29) % 300 AS target,   -- pesos before the discount, 150 to 449
                       ELT(GREATEST(n.seq - 4, 1), 'completed', 'pending', 'confirmed', 'printing', 'ready_for_pickup') AS status,
                       -- completed: in shop hours, 1, 2, 4, 6, 8 and 10 days ago
                       CASE WHEN n.seq < 6 THEN CURDATE() - INTERVAL (1 + (n.seq * 9) DIV 5) DAY + INTERVAL (8 + (n.seq * 3 + sh.shop_no) % 9) HOUR
                            WHEN n.seq = 6 THEN NOW() - INTERVAL (25 + sh.shop_no * 3) MINUTE
                            ELSE CURDATE() - INTERVAL 1 DAY + INTERVAL ELT(n.seq - 6, 16, 14, 8) HOUR
                       END AS created_at
                  FROM sh CROSS JOIN n
                  JOIN cu ON cu.cust_no = (n.seq + sh.shop_no) % @c
                  JOIN pr ON pr.shop_id = sh.shop_id AND pr.price_no = (n.seq * 7 + sh.shop_no) % pr.prices) x) y;

-- Steps after the order is placed, in minutes: confirmed 10, printing 20, ready 60, completed (picked up and paid) 120.
INSERT INTO orders (order_id, order_number, customer_user_id, shop_id, status, payment_status, payment_method,
                    customer_type, discount_pct, commission_pct, gcash_fee_pct, subtotal, discount_amount, total_amount,
                    estimated_ready_at, pickup_deadline, paid_at, created_at, updated_at)
SELECT order_id, CONCAT('EPS-', DATE_FORMAT(created_at, '%Y%m%d'), '-', LPAD(order_id, 6, '0')),
       customer_user_id, shop_id, status, IF(status = 'completed', 'paid', 'unpaid'), 'cash', customer_type, discount_pct, 0.00,
       gcash_fee_pct, line_total, ROUND(line_total * discount_pct / 100, 2), line_total - ROUND(line_total * discount_pct / 100, 2),
       created_at + INTERVAL 60 MINUTE,
       IF(status IN ('ready_for_pickup', 'completed'), created_at + INTERVAL 60 MINUTE + INTERVAL 3 DAY, NULL),
       IF(status = 'completed', created_at + INTERVAL 120 MINUTE, NULL),
       created_at, created_at + INTERVAL ELT(FIELD(status, 'pending', 'confirmed', 'printing', 'ready_for_pickup', 'completed'), 0, 10, 20, 60, 120) MINUTE
  FROM demo_recent;

INSERT INTO order_items (order_id, service_id, service_name, document_id, paper_size_id, paper_type_id, color_mode, sides,
                         page_selection, selected_pages, pages_verified, copies, printed_pages, sheets_used,
                         price_per_page, finishing_total, line_total)
SELECT order_id, service_id, service_name, document_id, paper_size_id, paper_type_id, color_mode, sides,
       page_selection, selected_pages, 1, copies, printed_pages, sheets_used, price_per_page, 0.00, line_total
  FROM demo_recent;

INSERT INTO order_status_history (order_id, from_status, to_status, changed_by_user_id, created_at)
SELECT d.order_id, st.from_status, st.to_status, IF(st.to_status = 'pending', d.customer_user_id, d.owner_user_id),
       d.created_at + INTERVAL st.minutes MINUTE
  FROM demo_recent d
  JOIN (SELECT NULL AS from_status, 'pending' AS to_status, 0 AS minutes, 1 AS step
        UNION ALL SELECT 'pending', 'confirmed', 10, 2 UNION ALL SELECT 'confirmed', 'printing', 20, 3
        UNION ALL SELECT 'printing', 'ready_for_pickup', 60, 4 UNION ALL SELECT 'ready_for_pickup', 'completed', 120, 5) st
    ON st.step <= FIELD(d.status, 'pending', 'confirmed', 'printing', 'ready_for_pickup', 'completed');

DROP TEMPORARY TABLE demo_recent;

COMMIT;

SELECT 'seed done' AS result,
       (SELECT COUNT(*) FROM users) AS users,
       (SELECT COUNT(*) FROM service_prices) AS price_options,
       (SELECT MIN(e.net) FROM (SELECT SUM(o.total_amount - ROUND(o.total_amount * o.commission_pct / 100, 2)) AS net
                                  FROM shops sh LEFT JOIN orders o ON o.shop_id = sh.shop_id AND o.status = 'completed' AND o.payment_status = 'paid'
                                 WHERE sh.verification_status = 'verified' GROUP BY sh.shop_id) e) AS lowest_shop_earnings;   -- should be over 5000
