#!/usr/bin/env bash
# =====================================================================
# PrintMo database tests: constraints, stock rules, report queries,
# app account rights. Rerun after every change to schema.sql.
#
# Run from Git Bash (installed with Git for Windows), in the project folder:
#     bash database/tests/run_tests.sh
# Options (environment variables):
#     PORT=3306                    MariaDB port (XAMPP default)
#     MYSQL_BIN=/c/xampp/mysql/bin folder of mysql.exe
#     MYSQL_PWD=...                root password, only if root has one
#
# SAFETY
#  * Works ONLY on the database eprinting_test. schema.sql is copied with
#    the database name replaced; the run stops if the copy still names
#    eprinting.
#  * Stops if eprinting_test or the account eprinting_test_app already
#    exists, so it never drops something it did not create.
#  * At the end it drops ONLY eprinting_test and eprinting_test_app.
#  * Prints a checksum of the real eprinting database before and after,
#    to show it was not touched.
# =====================================================================
set -u
HERE=$(cd "$(dirname "$0")" && pwd)
DBDIR=$(dirname "$HERE")
PORT=${PORT:-3306}
BIN=${MYSQL_BIN:-/c/xampp/mysql/bin}
LIVE=eprinting                     # the real database: never touched
DB=eprinting_test                  # the only database this script writes to
APPUSER=eprinting_test_app         # temporary account with the app's rights
APPPASS=$(od -An -tx1 -N12 /dev/urandom | tr -d ' \n')   # new random password each run
# The app's session settings (docs/phase-2-design.md 3.6).
APPMODE='ONLY_FULL_GROUP_BY,STRICT_ALL_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION'
# MariaDB lists sql_mode flags in its own order, so check each flag is present.
MODECHK=$(IFS=,; for f in $APPMODE; do printf "FIND_IN_SET('%s', @@SESSION.sql_mode) > 0 AND " "$f"; done; echo 1)
ROOT="$BIN/mysql.exe -uroot -h127.0.0.1 -P$PORT --default-character-set=utf8mb4"
APP="$BIN/mysql.exe -u$APPUSER -p$APPPASS -h127.0.0.1 -P$PORT"

stop() { echo "STOPPED: $1"; exit 2; }
[ "$DB" != "$LIVE" ] || stop "the test database must not be $LIVE"

# --- before: is the server there, and what does eprinting look like? ---
$ROOT -N -e "SELECT 1" >/dev/null 2>&1 || stop "cannot connect as root to 127.0.0.1:$PORT"
fingerprint() {
  local n tables
  n=$($ROOT -N -B -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$LIVE'")
  [ "$n" = 0 ] && { echo "does not exist"; return; }
  tables=$($ROOT -N -B -e "SELECT IFNULL(GROUP_CONCAT(CONCAT('\`',TABLE_NAME,'\`') ORDER BY TABLE_NAME),'') FROM information_schema.TABLES WHERE TABLE_SCHEMA='$LIVE' AND TABLE_TYPE='BASE TABLE'")
  [ -z "$tables" ] && { echo "exists, no tables"; return; }
  echo "exists, checksum $($ROOT -N -B "$LIVE" -e "CHECKSUM TABLE $tables" | md5sum | cut -c1-16)"
}
BEFORE=$(fingerprint)
echo "server: $($ROOT -N -e 'SELECT VERSION()')   port: $PORT"
echo "$LIVE before: $BEFORE"

[ "$($ROOT -N -B -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$DB'")" = 0 ] \
  || stop "$DB already exists (a leftover?). Check it, drop it yourself, then rerun."
[ "$($ROOT -N -B -e "SELECT COUNT(*) FROM mysql.user WHERE User='$APPUSER'")" = 0 ] \
  || stop "account $APPUSER already exists. Check it, drop it yourself, then rerun."

# --- clean up only what this run created, even if a test crashes ---
CREATED_DB=0; CREATED_USER=0
cleanup() {
  [ "$CREATED_USER" = 1 ] && $ROOT -e "DROP USER '$APPUSER'@'localhost'" && echo "dropped account $APPUSER"
  [ "$CREATED_DB" = 1 ]   && $ROOT -e "DROP DATABASE \`$DB\`" && echo "dropped database $DB"
  AFTER=$(fingerprint)
  echo "$LIVE after:  $AFTER"
  [ "$AFTER" = "$BEFORE" ] && echo "$LIVE unchanged: yes" || echo "$LIVE unchanged: NO - CHECK IT"
}
trap cleanup EXIT

# --- load schema.sql under the test name ---
SCHEMA=$(sed -e "s/^CREATE DATABASE $LIVE /CREATE DATABASE $DB /" \
             -e "s/^USE $LIVE;/USE $DB;/" \
             -e "s/TABLE_SCHEMA = '$LIVE'/TABLE_SCHEMA = '$DB'/g" "$DBDIR/schema.sql")
grep -Eq "^(CREATE DATABASE|USE) $LIVE[ ;]" <<<"$SCHEMA" && stop "the schema copy still names $LIVE"
grep -q  "^CREATE DATABASE $DB " <<<"$SCHEMA"            || stop "the schema copy does not create $DB"
CREATED_DB=1
LOAD=$($ROOT -N -B <<<"$SCHEMA" 2>&1) || stop "schema.sql failed: $LOAD"
echo "schema.sql loaded into $DB: tables, views = $LOAD"

# --- temporary account with the SAME rights as app_user.sql ---
GRANT=$(grep -E "^GRANT .* ON $LIVE\.\* TO 'eprinting_app'@'localhost';" "$DBDIR/app_user.sql" \
        | sed -e "s/ ON $LIVE\.\* / ON $DB.* /" -e "s/'eprinting_app'/'$APPUSER'/")
[ -n "$GRANT" ] || stop "no GRANT line found in app_user.sql"
CREATED_USER=1
$ROOT -e "CREATE USER '$APPUSER'@'localhost' IDENTIFIED BY '$APPPASS'; $GRANT" || stop "could not create $APPUSER"
echo "temporary account: $GRANT"

# --- helpers ---
PASS=0; FAIL=0
ok()  { echo "PASS  $1"; PASS=$((PASS+1)); }
bad() { echo "FAIL  $1"; FAIL=$((FAIL+1)); }
q()   { $ROOT -N -B "$DB" -e "SET SESSION sql_mode='$APPMODE', time_zone='+08:00'; $1" 2>&1; }
eq()  { local got; got=$(q "$2"); if [ "$got" = "$3" ]; then ok "$1"; else bad "$1  [got '$got', want '$3']"; fi; }
rej() { local out; out=$(q "$2"); if grep -q "ERROR $3" <<<"$out"; then ok "$1 ($3)"; else bad "$1  [want ERROR $3, got: ${out:-success}]"; fi; }

$ROOT "$DB" < "$HERE/testdata.sql" && ok "test data loads" || bad "test data loads"

echo "== session settings"
eq  "app mode is active (all 6 flags)"   "SELECT $MODECHK" "1"
eq  "+08:00 session = UTC + 8 hours"     "SELECT TIMESTAMPDIFF(HOUR, UTC_TIMESTAMP(), NOW())" "8"
rej "ONLY_FULL_GROUP_BY: loose GROUP BY refused" "SELECT shop_id, shop_name, COUNT(*) FROM services JOIN shops USING (shop_id) GROUP BY shop_id" 1055
o=$($ROOT -N -B "$DB" -e "SET SESSION sql_mode='NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'; START TRANSACTION; INSERT INTO users (email,password_hash,role,first_name,last_name) VALUES ('m@x.t','x','boss','A','B'); SELECT CONCAT('[', role, ']') FROM users WHERE email='m@x.t'; ROLLBACK" 2>&1)
[ "$o" = "[]" ] && ok "why 3.6: with XAMPP's my.ini mode, a bad role is silently saved as ''" || bad "XAMPP mode demo [$o]"

echo "== users / profiles"
rej "phone must be +639XXXXXXXXX"        "INSERT INTO users (email,password_hash,role,first_name,last_name,phone) VALUES ('p@x.t','x','customer','A','B','09171234567')" 4025
rej "email unique, case ignored"         "INSERT INTO users (email,password_hash,role,first_name,last_name) VALUES ('JUAN@EP.TEST','x','customer','A','B')" 1062
rej "unknown role refused"               "INSERT INTO users (email,password_hash,role,first_name,last_name) VALUES ('r@x.t','x','staff','A','B')" 1265
rej "rejected needs a reason"            "UPDATE customer_profiles SET verification_status='rejected', reviewed_at=NOW() WHERE user_id=3" 4025
rej "reviewed needs reviewed_at"         "UPDATE customer_profiles SET verification_status='verified' WHERE user_id=3" 4025
rej "school ID number unique"            "INSERT INTO customer_profiles (user_id,customer_type,school_id_number,id_photo_file_id) VALUES (5,'staff','2021-0001',4)" 1062
eq  "reset request can be logged"        "INSERT INTO account_activity_logs (user_id,action) VALUES (3,'reset_requested'); SELECT ROW_COUNT()" "1"
rej "reset code max 1 hour"              "INSERT INTO password_reset_tokens (user_id,code_hash,created_by_user_id,expires_at) VALUES (3,REPEAT('b',60),1,NOW() + INTERVAL 2 HOUR)" 4025

echo "== shops / catalog / stock"
rej "discount above 100 refused"         "UPDATE shops SET student_discount_pct=150 WHERE shop_id=1" 4025
rej "maps link must be https"            "UPDATE shops SET maps_url='javascript:alert(1)' WHERE shop_id=1" 4025
rej "closing before opening refused"     "INSERT INTO shop_operating_hours VALUES (1,3,'19:00','07:00')" 4025
rej "weekday 8 refused"                  "INSERT INTO shop_operating_hours VALUES (1,8,'07:00','19:00')" 4025
rej "duplicate price option refused"     "INSERT INTO service_prices (service_id,paper_size_id,paper_type_id,color_mode,sides,price_per_page) VALUES (1,1,1,'bw','single',3)" 1062
rej "price 0 refused"                    "UPDATE service_prices SET price_per_page=0 WHERE service_price_id=1" 4025
rej "rating 6 stars refused"             "INSERT INTO shop_ratings (customer_user_id,shop_id,stars) VALUES (2,1,6)" 4025
RATE="INSERT INTO shop_ratings (customer_user_id,shop_id,stars) VALUES (2,1,@s) ON DUPLICATE KEY UPDATE stars = VALUES(stars)"
eq  "rating again replaces it: 1 row, 4 stars" "SET @s=2; $RATE; SET @s=4; $RATE; SELECT CONCAT(COUNT(*), ' ', MAX(stars)) FROM shop_ratings WHERE shop_id=1" "1 4"
rej "stock below 0: last line of defense" "UPDATE shop_paper_stock SET sheets_on_hand = sheets_on_hand - 1000 WHERE shop_id=1 AND paper_size_id=1" 1690
STOCK="SELECT sheets_on_hand FROM shop_paper_stock WHERE shop_id=1 AND paper_size_id=1 AND paper_type_id=1"
DEDUCT="UPDATE shop_paper_stock SET sheets_on_hand = sheets_on_hand - @n WHERE shop_id=1 AND paper_size_id=1 AND paper_type_id=1 AND sheets_on_hand >= @n"
eq  "deduct: enough paper -> 1 row, 500 -> 480"   "SET @n=20;  $DEDUCT; SELECT CONCAT(ROW_COUNT(), ' ', ($STOCK))" "1 480"
eq  "deduct: not enough -> 0 rows, unchanged"     "SET @n=481; $DEDUCT; SELECT CONCAT(ROW_COUNT(), ' ', ($STOCK))" "0 480"
eq  "deduct: exactly the last sheets -> 1 row, 0" "SET @n=480; $DEDUCT; SELECT CONCAT(ROW_COUNT(), ' ', ($STOCK)); UPDATE shop_paper_stock SET sheets_on_hand = 500 WHERE shop_id=1 AND paper_size_id=1 AND paper_type_id=1" "1 0"
rej "manual adjustment has no order"     "INSERT INTO stock_adjustments (shop_id,paper_size_id,paper_type_id,change_sheets,kind,order_id,reason,adjusted_by_user_id) VALUES (1,1,1,5,'manual',1,'x',4)" 4025
rej "order adjustment needs an order"    "INSERT INTO stock_adjustments (shop_id,paper_size_id,paper_type_id,change_sheets,kind,reason,adjusted_by_user_id) VALUES (1,1,1,5,'order_cancelled','x',4)" 4025
rej "blank reason refused"               "INSERT INTO stock_adjustments (shop_id,paper_size_id,paper_type_id,change_sheets,kind,reason,adjusted_by_user_id) VALUES (1,1,1,5,'manual','   ',4)" 4025
rej "zero change refused"                "INSERT INTO stock_adjustments (shop_id,paper_size_id,paper_type_id,change_sheets,kind,reason,adjusted_by_user_id) VALUES (1,1,1,0,'manual','count',4)" 4025
rej "adjustment needs a stock row"       "INSERT INTO stock_adjustments (shop_id,paper_size_id,paper_type_id,change_sheets,kind,reason,adjusted_by_user_id) VALUES (2,2,2,5,'manual','x',5)" 1452

echo "== documents / cart"
rej "image must be 1 verified page"      "INSERT INTO documents (owner_user_id,original_name,stored_name,file_type,size_bytes,page_count,page_count_verified) VALUES (2,'a.png','z1.png','png',10,2,1)" 4025
rej "cart: document AND typed pages"     "INSERT INTO cart_items (cart_id,service_price_id,document_id,typed_pages,copies) VALUES (1,1,1,3,1)" 4025
rej "cart: no document, no pages"        "INSERT INTO cart_items (cart_id,service_price_id,copies) VALUES (1,1,1)" 4025
rej "cart: 101 copies refused"           "INSERT INTO cart_items (cart_id,service_price_id,document_id,copies) VALUES (1,1,1,101)" 4025
rej "cart: typed pages + selection"      "INSERT INTO cart_items (cart_id,service_price_id,typed_pages,page_selection,copies) VALUES (1,3,3,'1-2',1)" 4025
rej "one cart per customer and shop"     "INSERT INTO carts (customer_user_id,shop_id) VALUES (3,1)" 1062
rej "linked document cannot be deleted"  "DELETE FROM documents WHERE document_id=1" 1451
eq  "deleting the cart deletes its items" "DELETE FROM carts WHERE cart_id=1; SELECT (SELECT COUNT(*) FROM cart_items) + (SELECT COUNT(*) FROM cart_item_finishings)" "0"

echo "== orders"
rej "total must be subtotal - discount"  "UPDATE orders SET total_amount=1.00 WHERE order_id=4" 4025
rej "a cash order has no GCash fee"      "UPDATE orders SET gcash_fee_amount=0.14, total_amount=39.74 WHERE order_id=1" 4025
rej "GCash fee must be in the total"     "UPDATE orders SET gcash_fee_amount=0.97 WHERE order_id=2" 4025
eq  "GCash order: total = subtotal - discount + fee" "UPDATE orders SET gcash_fee_amount=0.97, total_amount=49.34 WHERE order_id=2; SELECT ROW_COUNT(); UPDATE orders SET gcash_fee_amount=0, total_amount=48.37 WHERE order_id=2" "1"
rej "shop GCash fee at most 10%"         "UPDATE shops SET gcash_fee_pct=10.01 WHERE shop_id=1" 4025
rej "GCash receipt needs its time"       "UPDATE orders SET payment_proof_file='abc.png' WHERE order_id=4" 4025
rej "completed requires paid (rule 4)"   "UPDATE orders SET status='completed' WHERE order_id=4" 4025
rej "ready needs a pickup deadline"      "UPDATE orders SET status='ready_for_pickup' WHERE order_id=4" 4025
rej "paid needs paid_at"                 "UPDATE orders SET payment_status='paid' WHERE order_id=4" 4025
rej "paid needs a payment method"        "UPDATE orders SET payment_status='paid', paid_at=NOW() WHERE order_id=4" 4025
rej "GCash needs a reference number"     "UPDATE orders SET payment_method='gcash' WHERE order_id=1" 4025
rej "cash has no reference number"       "UPDATE orders SET payment_reference='123456' WHERE order_id=1" 4025
eq  "unpaid order may choose GCash before the reference" "UPDATE orders SET payment_method='gcash' WHERE order_id=4; SELECT ROW_COUNT(); UPDATE orders SET payment_method=NULL WHERE order_id=4" "1"
rej "order number unique"                "UPDATE orders SET order_number='EPS-20261120-000001' WHERE order_id=4" 1062
rej "sheets cannot exceed printed pages" "UPDATE order_items SET sheets_used=99 WHERE order_item_id=5" 4025
rej "item with unknown document"         "UPDATE order_items SET document_id=999 WHERE order_item_id=5" 1452
rej "status logged once per order"       "INSERT INTO order_status_history (order_id,from_status,to_status,changed_by_user_id) VALUES (1,'pending','confirmed',4)" 1062
rej "cancel needs a reason"              "INSERT INTO order_status_history (order_id,from_status,to_status,changed_by_user_id) VALUES (4,'pending','cancelled',2)" 4025
rej "only 'unclaimed' may have no user"  "INSERT INTO order_status_history (order_id,from_status,to_status) VALUES (4,'pending','confirmed')" 4025
rej "paid payout needs admin + time"     "INSERT INTO merchant_payouts (shop_id,amount,status,requested_by_user_id) VALUES (1,5,'paid',4)" 4025
rej "payout amount > 0"                  "INSERT INTO merchant_payouts (shop_id,amount,requested_by_user_id) VALUES (1,0,4)" 4025

echo "== messages"
rej "blank message refused"              "INSERT INTO messages (thread_user_id,sender_user_id,body) VALUES (2,2,'   ')" 4025
rej "message from unknown user refused"  "INSERT INTO messages (thread_user_id,sender_user_id,body) VALUES (2,999,'Hi')" 1452
rej "blank order message refused"        "INSERT INTO order_messages (order_id,sender_user_id,body) VALUES (1,2,' ')" 4025
rej "message on unknown order refused"   "INSERT INTO order_messages (order_id,sender_user_id,body) VALUES (999,2,'Hi')" 1452
eq  "message notification type accepted" "INSERT INTO notifications (user_id,type,title,message) VALUES (1,'message','Message from Juan','Hi'); SELECT ROW_COUNT()" "1"

echo "== view"
eq  "pending shop hidden, out-of-stock hidden" "SELECT GROUP_CONCAT(service_price_id ORDER BY service_price_id) FROM v_orderable_options" "1,2,3"
eq  "temporarily closed shop hidden"     "UPDATE shops SET is_temporarily_closed=1 WHERE shop_id=1; SELECT COUNT(*) FROM v_orderable_options; UPDATE shops SET is_temporarily_closed=0 WHERE shop_id=1" "0"

echo "== report queries (report_queries.sql, its own session settings)"
R=$( { sed "s/^USE $LIVE;/USE $DB;/" "$DBDIR/report_queries.sql"; echo "SELECT CONCAT('mode ok: ', $MODECHK);"; } | $ROOT -N -B 2>&1)
echo "$R" | sed 's/^/      /'
grep -q "^mode ok: 1$" <<<"$R" && ok "report queries ran under ONLY_FULL_GROUP_BY + strict" || bad "report session mode"
grep -q "^1	Document printing	Kopya Hub	Document Printing	3	4	2026-12-02 10:00:00	1$" <<<"$R" && ok "R1 frequent: service 1, 3 orders, 4 copies, favorite" || bad "R1 frequent"
[ "$(grep -c '^EPS-' <<<"$R")" = 4 ] && ok "R2 history: 4 orders" || bad "R2 history"
grep -q "^2026-11	2	87.97	43.99	35.32$" <<<"$R" && ok "R3 monthly: Nov 2 orders 87.97, avg 35.32" || bad "R3 monthly"
grep -q "^2026-12	1	18.00	0.90	17.10$" <<<"$R" && ok "R4 earnings: Dec net 17.10 after 5% commission" || bad "R4 earnings Dec"
grep -q "^1	Kopya Hub	105.07	50.00	20.00	35.07$" <<<"$R" && ok "R5 balance: 105.07 - 50 - 20 = 35.07" || bad "R5 balance"
grep -q "^2026-12	1	1	18.00	0.90	17.10$" <<<"$R" && ok "R6 platform: Dec 1 order, commission 0.90" || bad "R6 platform Dec"
grep -q "^2026-11	2	1	87.97	0.00	87.97$" <<<"$R" && ok "R6 platform: Nov 2 orders, no commission" || bad "R6 platform Nov"
grep -q "^1	1	1	20.00	6	1$" <<<"$R" && ok "R7 overview: 1 customer, 1 shop, 1 payout of 20.00, 6 accounts, 1 open order" || bad "R7 overview"
grep -q "ERROR" <<<"$R" && bad "report queries ran without errors" || ok "report queries ran without errors"

echo "== app account (rights copied from app_user.sql)"
o=$($APP -N "$DB" -e "SELECT COUNT(*) FROM users" 2>&1); [ "$o" = 6 ] && ok "app account can read" || bad "app account read [$o]"
o=$($APP "$DB" -e "CREATE TABLE t (x INT)" 2>&1); grep -q "ERROR 1142" <<<"$o" && ok "app account cannot CREATE (1142)" || bad "app account CREATE [$o]"
o=$($APP "$DB" -e "DROP TABLE favorites" 2>&1);   grep -q "ERROR 1142" <<<"$o" && ok "app account cannot DROP (1142)" || bad "app account DROP [$o]"
o=$($APP mysql -e "SELECT 1" 2>&1);               grep -q "ERROR 1044" <<<"$o" && ok "app account cannot open other databases (1044)" || bad "app account other DB [$o]"

echo; echo "RESULT: $PASS passed, $FAIL failed"
[ "$FAIL" = 0 ]
