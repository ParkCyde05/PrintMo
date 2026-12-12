-- Test data for database/tests/run_tests.sh. Loaded ONLY into eprinting_test (never into eprinting).
-- Small, hand-checked rows: every expected number in run_tests.sh comes from these.
SET time_zone = '+08:00';
INSERT INTO users (user_id, email, password_hash, role, first_name, last_name, phone) VALUES
 (1,'admin@ep.test','x','admin','Ada','Admin',NULL),
 (2,'juan@ep.test','x','customer','Juan','Cruz','+639171234567'),
 (3,'maria@ep.test','x','customer','Maria','Santos','+639181234567'),
 (4,'liza@ep.test','x','merchant','Liza','Ramos','+639201234567'),
 (5,'ramon@ep.test','x','merchant','Ramon','Cruz','+639211234567'),
 (6,'ana@ep.test','x','shop_staff','Ana','Reyes',NULL);
INSERT INTO verification_files (file_id, owner_user_id, purpose, original_name, stored_name, file_type, size_bytes) VALUES
 (1,2,'school_id','juan.jpg','a1.jpg','jpg',1000),(2,3,'school_id','maria.png','a2.png','png',1000),
 (3,4,'business_permit','p1.jpg','a3.jpg','jpg',1000),(4,5,'business_permit','p2.jpg','a4.jpg','jpg',1000);
INSERT INTO customer_profiles (user_id, customer_type, school_id_number, id_photo_file_id, verification_status, reviewed_by_user_id, reviewed_at) VALUES
 (2,'student','2021-0001',1,'verified',1,'2026-11-01 10:00:00'),(3,'faculty','EMP-0042',2,'unverified',NULL,NULL);
INSERT INTO shops (shop_id, owner_user_id, shop_name, contact_number, permit_number, permit_file_id, address_line, barangay, city, student_discount_pct, faculty_staff_discount_pct, verification_status, reviewed_by_user_id, reviewed_at) VALUES
 (1,4,'Kopya Hub','+639201234567','BP-1',3,'15 Rizal Ave','East Tapinac','Olongapo City',10,5,'verified',1,'2026-11-01 10:00:00'),
 (2,5,'PrintPoint','+639211234567','BP-2',4,'88 Magsaysay Dr','West Bajac-Bajac','Olongapo City',0,0,'pending',NULL,NULL);
INSERT INTO shop_operating_hours VALUES (1,1,'07:00','19:00'),(1,2,'07:00','19:00'),(1,6,'08:00','12:00');
INSERT INTO shop_staff (user_id, shop_id, created_by_user_id) VALUES (6,1,4);
INSERT INTO service_categories VALUES (1,'Document Printing','any_document'),(2,'Photo Printing','image_only'),(3,'Photocopying','no_file');
INSERT INTO paper_sizes VALUES (1,'A4'),(2,'Letter');
INSERT INTO paper_types (paper_type_id, type_name) VALUES (1,'Bond 70 gsm'),(2,'Photo glossy');
INSERT INTO services (service_id, shop_id, category_id, service_name) VALUES (1,1,1,'Document printing'),(2,1,3,'Photocopy'),(3,2,1,'Docs');
INSERT INTO service_prices (service_price_id, service_id, paper_size_id, paper_type_id, color_mode, sides, price_per_page) VALUES
 (1,1,1,1,'bw','single',2.00),(2,1,1,1,'bw','double',1.75),(3,2,1,1,'bw','single',1.50),(4,3,1,1,'bw','single',1.00),(5,1,2,1,'bw','single',2.50);
INSERT INTO finishing_options (finishing_option_id, shop_id, option_name, kind, price_unit, unit_price) VALUES
 (1,1,'Lamination','lamination','per_sheet',15.00),(2,1,'Staple','binding','per_copy',2.00);
INSERT INTO shop_paper_stock (shop_id, paper_size_id, paper_type_id, sheets_on_hand) VALUES (1,1,1,500),(2,1,1,100),(1,2,1,0);
INSERT INTO documents (document_id, owner_user_id, original_name, stored_name, file_type, size_bytes, page_count, page_count_verified) VALUES
 (1,2,'thesis.pdf','d1.pdf','pdf',5000,10,1),(2,2,'photo.jpg','d2.jpg','jpg',5000,1,1),(3,2,'report.docx','d3.docx','docx',5000,4,0);

INSERT INTO orders (order_id, order_number, customer_user_id, shop_id, status, payment_status, payment_method, payment_reference, customer_type, discount_pct, commission_pct, subtotal, discount_amount, total_amount, estimated_ready_at, paid_at, created_at) VALUES
 (1,'EPS-20261120-000001',2,1,'completed','paid','cash',NULL,'student',10,0,44.00,4.40,39.60,'2026-11-20 12:00','2026-11-20 15:00','2026-11-20 10:00'),
 (2,'EPS-20261125-000002',2,1,'completed','paid','gcash','1234567890123','student',10,0,53.75,5.38,48.37,'2026-11-25 12:00','2026-11-25 15:00','2026-11-25 10:00'),
 (3,'EPS-20261202-000003',2,1,'completed','paid','cash',NULL,'student',10,5,20.00,2.00,18.00,'2026-12-02 12:00','2026-12-02 15:00','2026-12-02 10:00'),
 (4,'EPS-20261206-000004',2,1,'pending','unpaid',NULL,NULL,'student',10,0,8.00,0.80,7.20,'2026-12-06 12:00',NULL,'2026-12-06 10:00');
INSERT INTO order_items (order_item_id, order_id, service_id, service_name, document_id, paper_size_id, paper_type_id, color_mode, sides, page_selection, selected_pages, pages_verified, copies, printed_pages, sheets_used, price_per_page, finishing_total, line_total) VALUES
 (1,1,1,'Document printing',1,1,1,'bw','single',NULL,10,1,2,20,20,2.00,4.00,44.00),
 (2,2,1,'Document printing',1,1,1,'bw','double','1-5',5,1,1,5,3,1.75,45.00,53.75),
 (3,3,2,'Photocopy',NULL,1,1,'bw','single',NULL,3,1,4,12,12,1.50,0.00,18.00),
 (4,3,1,'Document printing',2,1,1,'bw','single',NULL,1,1,1,1,1,2.00,0.00,2.00),
 (5,4,1,'Document printing',3,1,1,'bw','single',NULL,4,0,1,4,4,2.00,0.00,8.00);
INSERT INTO order_item_finishings VALUES (1,2,'Staple','per_copy',2.00,2,4.00),(2,1,'Lamination','per_sheet',15.00,3,45.00);
INSERT INTO order_status_history (order_id, from_status, to_status, changed_by_user_id) VALUES
 (1,NULL,'pending',2),(1,'pending','confirmed',6),(4,NULL,'pending',2);
INSERT INTO page_count_corrections (order_item_id, old_pages, new_pages, corrected_by_user_id) VALUES (3,3,3,6);
INSERT INTO stock_adjustments (shop_id, paper_size_id, paper_type_id, change_sheets, kind, order_id, reason, adjusted_by_user_id) VALUES
 (1,1,1,500,'manual',NULL,'Opening stock',4),(1,1,1,-20,'order_confirmed',1,'Order EPS-20261120-000001 confirmed',6);
INSERT INTO merchant_payouts (shop_id, amount, status, requested_by_user_id, paid_by_user_id, paid_at) VALUES
 (1,50.00,'paid',4,1,'2026-12-01 09:00'),(1,20.00,'requested',4,NULL,NULL);
INSERT INTO favorites (customer_user_id, service_id) VALUES (2,1);
INSERT INTO carts (cart_id, customer_user_id, shop_id) VALUES (1,3,1);
INSERT INTO cart_items (cart_item_id, cart_id, service_price_id, document_id, typed_pages, copies) VALUES (1,1,3,NULL,5,2);
INSERT INTO cart_item_finishings VALUES (1,2);
INSERT INTO notifications (user_id, order_id, type, title, message) VALUES (2,1,'order_placed','Order placed','Your order EPS-20261120-000001 was placed.');
INSERT INTO account_activity_logs (user_id, action, ip_address) VALUES (2,'login','127.0.0.1');
INSERT INTO password_reset_tokens (user_id, token_hash, created_by_user_id, expires_at) VALUES (3, REPEAT('a',64), 1, NOW() + INTERVAL 1 HOUR);
