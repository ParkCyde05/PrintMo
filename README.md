# PrintMo: Printing Services Application System

ITP212 final project. Students, faculty and staff order printing from campus shops online and pick the prints up at the shop.

- Stack: PHP 8.2 (plain OOP, no framework), MariaDB 10.4 (XAMPP), Bootstrap 5.3 (local copy), vanilla JavaScript.
- Modules: 1 Customers, 2 Activity and history, 3 Notifications, 4 Shops, 5 Catalog, 7 Files, 8 Cart, 10 Checkout and orders.
- Design and rules: [docs/phase-2-design.md](docs/phase-2-design.md).

## Setup on a Windows PC with XAMPP

The app lives in `C:\xampp\eprinting`, **outside** `htdocs`. Apache shows only its `public` folder, so the code, the configuration and the uploaded files can never be opened from a browser.

1. **Get the code** into `C:\xampp\eprinting` (git clone or copy).
2. **php.ini** (`C:\xampp\php\php.ini`):
   - Remove the `;` in front of `extension=zip` (DOCX page counting needs it).
   - Set `post_max_size=110M` (5 files × 20 MB, plus room for the form).
   - Keep `upload_max_filesize` at 20M or more and `max_file_uploads` at 5 or more.
3. **httpd.conf** (`C:\xampp\apache\conf\httpd.conf`): add these lines at the end.
   ```apache
   Alias /printmo "C:/xampp/eprinting/public"
   <Directory "C:/xampp/eprinting/public">
       AllowOverride All
       Require all granted
   </Directory>
   ```
4. **my.ini** (`C:\xampp\mysql\bin\my.ini`, optional but recommended): under `[mysqld]`, set `bind-address=127.0.0.1` so the database only accepts connections from this PC.
5. **Restart** Apache and MySQL in the XAMPP Control Panel.
6. **Composer**: install it from https://getcomposer.org/download/ (Windows installer, choose `C:\xampp\php\php.exe`). Then, in `C:\xampp\eprinting`:
   ```
   composer install
   ```
   This creates `vendor/` (PDF page counter `smalot/pdfparser`, and PHPUnit for the tests). `vendor/` is never committed.
7. **Database** (phpMyAdmin, http://localhost/phpmyadmin, server home with no database selected → Import):
   1. `database/schema.sql`: creates the `eprinting` database (31 tables, 1 view).
   2. `database/seed.sql`: demo shops, services, prices and accounts.
   3. `database/app_user.sql`: open it in a text editor, copy it into the **SQL** tab, replace `CHANGE_ME` with a strong password **there** (not in the file), and run it. It creates the `eprinting_app` account and removes the old `printmo_app` account.
8. **Configuration**: copy `app/Config/config.example.php` to `app/Config/config.php` and put the same password in `'password'`. `config.php` is git-ignored.
9. Open **http://localhost/printmo/**.
10. **Scheduled tasks** (pickup reminders, unclaimed orders, file expiry). In Windows Task Scheduler, create a task that runs every 15 minutes:
    - Program: `C:\xampp\php\php.exe`
    - Arguments: `C:\xampp\eprinting\scripts\scheduled_tasks.php`
    - It is safe to run more than once: it never sends the same reminder twice.
11. **Email and text** (optional): "Forgot password?" emails a 6-digit code, and texts it if the account has a mobile number. Every notification can also go out as an email. In `config.php`, set `'mail' => ['mode' => ...]`:
    - `'file'`: each email is saved as an `.eml` file in `storage/mail/`. Open it in Outlook or Thunderbird to show it. No email account needed.
    - `'smtp'`: sent from a Gmail account. Fill in `mail.smtp.user` with the Gmail address and `mail.smtp.password` with a Gmail app password (Google account > Security > 2-Step Verification > App passwords).
    - `'mail'`: sent with PHP `mail()`, on a server whose PHP can send email (most web hosts).
    - `'off'`: no emails (the default).

    For texts, put a Semaphore API key (semaphore.co, paid per message) in `sms.api_key`. With no email and no text set up, a reset request goes to the admin, who makes the code on the Users page.

### Demo accounts (from seed.sql)

Password for every demo account: `Demo1234!`

**Admin**

| Email | Name |
|---|---|
| admin@printmo.test | Admin Office |

**Merchants and shop staff** (shop verified)

| Email | Name | Shop |
|---|---|---|
| liza.merchant@printmo.test | Liza Reyes | Kopya Hub, Olongapo City |
| ana.staff@printmo.test | Ana Lopez | Kopya Hub, Olongapo City (shop staff) |
| jerome.merchant@printmo.test | Jerome Castillo | PrintHaus, Olongapo City |
| grace.merchant@printmo.test | Grace Domingo | Inkwell Copy Center, Olongapo City |
| ramil.merchant@printmo.test | Ramil Soriano | Gordon Heights Xerox, Olongapo City |
| liezl.merchant@printmo.test | Liezl Manalo | Barretto Print & Bind, Olongapo City |
| noel.merchant@printmo.test | Noel Pascual | Sta. Rita PhotoPrint, Olongapo City |
| joy.merchant@printmo.test | Joy Santiago | Kalaklan Copy & Print, Olongapo City |
| dennis.merchant@printmo.test | Dennis Velasco | New Cabalan Print Shop, Olongapo City |

**Customers** (ID verified, can check out)

| Email | Name | Type |
|---|---|---|
| juan.student@printmo.test | Juan Dela Cruz | Student |
| carlo.student@printmo.test | Carlo Mendoza | Student |
| bea.student@printmo.test | Bea Villanueva | Student |
| miguel.student@printmo.test | Miguel Navarro | Student |
| jasmine.faculty@printmo.test | Jasmine Torres | Faculty |
| roberto.staff@printmo.test | Roberto Cruz | School staff |

**Unverified** (not approved by the admin yet, or rejected)

| Email | Name | Role | Status |
|---|---|---|---|
| ramon.merchant@printmo.test | Ramon Garcia | Merchant of PrintPoint, Davao City | Shop waiting for the admin |
| rhea.merchant@printmo.test | Rhea Villamor | Merchant of Pag-asa Print Center, Olongapo City | Shop waiting for the admin |
| tomas.merchant@printmo.test | Tomas Aguilar | Merchant of Asinan Quick Print, Olongapo City | Shop waiting for the admin |
| maria.faculty@printmo.test | Maria Santos | Customer (Faculty) | Waiting for ID verification |
| paolo.student@printmo.test | Paolo Ramos | Customer (Student) | Waiting for ID verification |
| kristine.student@printmo.test | Kristine Aquino | Customer (Student) | Waiting for ID verification |
| angelica.staff@printmo.test | Angelica Flores | Customer (School staff) | Waiting for ID verification |
| mark.student@printmo.test | Mark Bautista | Customer (Student) | ID rejected (asked for a clearer photo) |

The demo ID and permit photos are sample images marked "SAMPLE" in `storage/uploads/verification/`; new sign-ups upload real photos. Deactivate or change the demo accounts before any real use.

## Tests

- **Business rules (PHPUnit)**: `vendor/bin/phpunit` in `C:\xampp\eprinting`. Covers PricingService, the page-range parser, the ready-time estimate, the order cancellation and payment rules, the order number, which "As …" sign-in button fits which account role, and when a login expires (24 idle minutes, or 30 days with "Remember me").
- **Database rules**: `bash database/tests/run_tests.sh` in Git Bash. It works only on a separate `eprinting_test` database and never touches `eprinting`.

## Folder map

| Folder | What is in it |
|---|---|
| `public/` | The only web folder: `index.php` (front controller), CSS, JS, Bootstrap |
| `app/Core/` | Router, Database (PDO), Session, Csrf, Validator, View, Auth |
| `app/Controllers/` | One controller per screen area (`Merchant/`, `Admin/` subfolders) |
| `app/Models/` | SQL only, one class per table group |
| `app/Services/` | Business rules: pricing, orders, stock, files, notifications |
| `app/Views/` | HTML templates; every value is escaped with `e()` |
| `storage/` | Uploaded files and the error log (not web-reachable) |
| `database/` | Schema, demo data, app account, report queries, database tests |
| `scripts/` | `scheduled_tasks.php` for Windows Task Scheduler |
| `tests/` | PHPUnit tests for the services |
