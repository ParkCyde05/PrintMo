-- =====================================================================
-- E-Printing - database account for the PHP app
-- File: database/app_user.sql      Run AFTER schema.sql, as root.
-- How:  phpMyAdmin > server home (no database selected) > SQL tab.
--
-- BEFORE RUNNING: replace CHANGE_ME with a strong password,
-- and put the same password in app/Config/config.php (not committed).
-- =====================================================================

-- 1) Remove the leftover account of the old PrintMo project. Its database
--    was already dropped, so nothing uses it.
DROP USER IF EXISTS 'printmo_app'@'localhost';

-- 2) The app's own account: data access on the eprinting database only.
--    No CREATE, DROP, ALTER or GRANT, so a bug or an SQL injection in the
--    app cannot change the tables or reach other databases.
CREATE USER 'eprinting_app'@'localhost' IDENTIFIED BY 'CHANGE_ME';
GRANT SELECT, INSERT, UPDATE, DELETE ON eprinting.* TO 'eprinting_app'@'localhost';

-- Check: expect two lines, "GRANT USAGE ON *.*" (log in only) and
-- "GRANT SELECT, INSERT, UPDATE, DELETE ON `eprinting`.*".
SHOW GRANTS FOR 'eprinting_app'@'localhost';
