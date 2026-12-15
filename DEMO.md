# PrintMo: Presentation and Demo Script

ITP212 final project, Group 4 (Romar Suero, Clyde Laparan). Our assigned module is **Module 7: Document & File Management**; the app also covers Modules 1, 2, 3, 4, 5, 8 and 10.

Each module below has:
- **Say**: the talking points for the slide or the intro.
- **Do**: the clicks to show on screen, with what the class should see.

Total time: about 30 minutes. Times per module are a guide.

---

## Before the demo (10 minutes before)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open **http://localhost/printmo/** and check that the home page loads.
3. In `app/Config/config.php`, set `'mail' => ['mode' => 'file', ...]`. Emails are then saved in `storage/mail/`, so you can open them in the demo without the Internet.
4. Open **two browser windows**: a normal one and a private (incognito) one. Use one for the customer and one for the shop or admin, so you don't have to log out every time.
5. Have these files ready on the desktop:
   - a PDF with 3 to 5 pages
   - a Word file (.docx)
   - a JPG or PNG photo
   - a file the app must refuse, for example a `.txt` or `.exe`
   - a JPG to use as a school ID photo
6. Make sure Juan's cart is empty (log in as Juan, open **Cart**, click **Empty cart**).

**Demo accounts.** The password for every demo account is `Demo1234!`.

| Role | Email | Use it for |
|---|---|---|
| Admin | admin@printmo.test | Verifications, users, shops, payouts, reports |
| Customer (student, verified) | juan.student@printmo.test | Ordering, files, cart, checkout |
| Merchant (Kopya Hub, verified) | liza.merchant@printmo.test | Shop settings, services, order queue |
| Shop staff (Kopya Hub) | ana.staff@printmo.test | Shows that staff can process orders but not change prices |
| Merchant (PrintPoint, waiting) | ramon.merchant@printmo.test | Shows a shop that waits for the admin |
| Merchants (shops waiting) | rhea.merchant@printmo.test, tomas.merchant@printmo.test | Pag-asa Print Center and Asinan Quick Print, for the admin to verify or reject live |
| Customer (waiting for ID check) | kristine.student@printmo.test | The admin approves this one live |

**Suggested order.** The modules follow one story, so this order flows best: Module 1, then 4, 5, 7, 8, 10, 3, and Module 2 last.

---

## Opening (2 minutes)

**Say**
- PrintMo lets students, faculty and staff order printing online from campus print shops, then pick it up and pay at the shop.
- There are four roles: **customer**, **merchant** (shop owner), **shop staff** and **admin**.
- It is built with PHP 8.2 (plain object-oriented, no framework), MariaDB, Bootstrap 5 and plain JavaScript, and runs on XAMPP.
- Security: every form has a CSRF token, every value on screen is escaped, all SQL uses prepared statements, and passwords are hashed. Uploaded files are stored outside the web folder.

**Do**
1. Show the home page: the search bar, the service categories and the list of shops with their student and faculty discounts.

---

## Module 1: Customer Management (4 minutes)

**Say**
- Students, faculty and staff register with their school ID number and a photo of their school ID.
- The admin checks the ID photo. Only verified customers can place orders.
- Customers manage their profile and password. The admin can deactivate an account.
- After 5 wrong passwords, the account is locked for 15 minutes.
- Forgot password: the customer gets a 6-digit code by email (and by text if a number is on file), and the code works once, within 1 hour.
- Every login, logout and password change is saved in the account history.

**Do**
1. **Registration.** In the private window, click **Sign up**. Show the form: "I am a" (student, faculty or staff), school ID number, ID photo. Fill it in with a new email and submit. The account is created but waits for verification.
2. **Admin verification.** In the other window, log in as **admin** and open **Verifications**.
   - The **Unverified** tab lists the new account and Kristine Aquino.
   - Click **Review** to see the ID photo.
   - Click **Approve** for Kristine. Optionally, type a reason and click **Reject** for the new account, to show the rejection path.
3. **Activation and deactivation.** Open **Users**. Show the toggle that deactivates an account. A deactivated account cannot log in.
4. **Profile.** Log in as **Juan** and open **Profile**.
   - Show "Your details" (name, mobile number, account type) and **Change password**.
   - Open **Account history** to show the logins and password changes.
5. **Forgot password.**
   - Log out, click **Forgot password?**, enter `carlo.student@printmo.test` and click **Send code**.
   - Open the newest `.eml` file in `storage/mail/` to show the code.
   - Enter the code and a new password on the reset page, then log in with the new password.
   - If you show this, change Carlo's password back to `Demo1234!` afterwards.

---

## Module 2: Customer Activity & Order History (3 minutes)

**Say**
- Customers can see what they printed before and order it again in one click.
- The Activity page shows recently uploaded files, frequently ordered services, the transaction history and how much was paid per month.
- Favorite services are saved with the heart button on a shop's page.

**Do**
1. Log in as **Juan** and open **Activity**. Point out **Recently uploaded**, **Frequently ordered**, **Transaction history** and **Paid per month**.
2. Open **My orders**. Show the list with each order's status.
3. Open an order and click **Order again**. The items go into the cart with today's prices. Files that expired are skipped, with a message to upload them again.
4. Open a shop's page, click the heart on a service, then open **Favorites** to show it there.

---

## Module 3: Notification & Reminder Management (3 minutes)

**Say**
- Every step of an order sends a notification: order placed, confirmed, printing, ready for pickup, picked up, cancelled, payment received and payment failed.
- A scheduled task sends a pickup reminder 24 hours before the deadline. After the deadline (3 days after "ready"), the order is marked unclaimed.
- Notifications can also go out as emails. Customers and shops can message the admin, and a customer can chat with the shop on each order.

**Do**
1. As **Juan**, point to the red count on **Notifications**, then open the page.
2. Show the **unread** filter and **Mark all read**.
3. Click a notification. It opens the order it is about.
4. Open `storage/mail/` and show the email copy of a notification.
5. Show the scheduled task. In a terminal, run:
   ```
   C:\xampp\php\php.exe C:\xampp\eprinting\scripts\scheduled_tasks.php
   ```
   It prints what it did: pickup reminders, unclaimed orders and file expiry. It never sends the same reminder twice.
6. **Messages.** On Juan's order page, type a message to the shop. Then, as **Liza**, open the same order and reply.

---

## Module 4: Merchant / Printing Shop Management (4 minutes)

**Say**
- A shop owner registers the shop with a business permit photo. The admin verifies the shop before it appears to customers.
- The merchant manages the shop details, address and landmark, opening hours, discounts and staff accounts.
- The merchant sees every transaction, their earnings, and can request a payout, which the admin marks as paid.

**Do**
1. **Registration.** Log out and show **Register your printing shop** on the home page. Point out the owner account, the shop details and the business permit. Submitting is optional; Ramon's shop already waits.
2. **Admin verification.** As **admin**, open **Shops**. Three shops are waiting: PrintPoint, Pag-asa Print Center and Asinan Quick Print. Open a permit photo, click **Verify** for Pag-asa Print Center, and reject Asinan Quick Print with a reason. Show that a verified shop can also be deactivated.
3. **Shop settings.** Log in as **Liza** and open **Shop settings**. Show the name, address, landmark, contact number, the student and faculty/staff discount, and the GCash fee (at most 10%).
4. **Opening hours.** Open **Opening hours** and show the days and times. The ready-time estimate uses these hours.
5. **Staff.** Open **Staff**. Show **Create staff account** and the toggle that turns a staff account off.
6. **Money.** Open **Transactions**, then **Earnings**, and click **Request payout**. As **admin**, open **Payouts** and click **Mark paid**. Do this step after Module 10, once an order is completed, so the shop has earnings to pay out.

---

## Module 5: Printing Services & Product Catalog (4 minutes)

**Say**
- Each shop sets up its own services, such as document printing, photo printing, photocopying and scanning.
- Each service has prices per paper size (A4, Short, Long, Legal, A3 and more), paper type, color or black-and-white, and single- or double-sided.
- Finishing options, like binding and lamination, cost either per copy or per sheet.
- The shop tracks its paper stock. Paper is taken from stock when an order is confirmed and given back if a confirmed order is cancelled. A low-stock alert appears at the shop's limit.

**Do**
1. Log out and open **Shops**. Guests can browse shops and services. Open **Kopya Hub** to show its services and prices.
2. Log in as **Liza** and open **Services & pricing**.
   - Click **Add service** to show the categories.
   - Open a service and show its price rows, then **Add price** with a paper size, paper type, color, sides and price per page.
   - Show the **Available to customers** switch that hides a service.
3. Open **Finishing options** and show binding and lamination with "per copy" and "per sheet" prices.
4. Open **Inventory**. Show the sheets on hand per paper, the low-stock limit, and **Save change** with a reason (for example, "New delivery").
5. Optional: log in as **Ana** (staff). She can see the stock but has no menu to change prices.

---

## Module 7: Document & File Management (6 minutes, our module)

**Say**
- Customers upload the files they want printed: PDF, Word (.docx), JPG and PNG.
- Up to 5 files at once, 20 MB each. The app checks the size and also the real file type, not only the file name, so a renamed file is refused.
- The app counts the pages by itself: PDF pages, the page count saved in a Word file, and 1 page for a photo. If it can't count, the customer types the number and the shop checks it before confirming.
- Files are saved outside the web folder under random names. Only the customer who uploaded a file and the shop handling the order can open it.
- A file can be replaced or deleted until it is part of an order.
- Old files are deleted automatically: 30 days after the order is completed or cancelled, or after 7 days if the file was never ordered.

**Do**
1. Log in as **Juan** and open **My files**.
2. **Multiple upload.** Click the file picker and choose the PDF and the Word file. Click the picker again and add the photo. The list keeps all three; each one has a **Remove** button. Upload them.
3. **Page detection.** Each file in the list shows its page count. Point out that the PDF and the Word file were counted.
4. **Validation.** Try to upload the `.txt` or `.exe` file. The app refuses it with a message.
5. **Preview.** Open the PDF. It shows in the browser. Click **Download**. A Word file downloads instead of opening.
6. **Replace.** On the same page, use **Replace this file** to put a new version in its place.
7. **Delete.** Delete one file from the list.
8. **Link to orders.** Open order EPS-20261206-000001. Each item shows the file it prints ("File: five.pdf").
9. **Shop download.** As **Liza**, open the same order from the **Order queue** and download the print-ready file.
10. **Access check.** Copy the file's address (`/files/documents/{id}`). Paste it into the private window logged in as another customer: the page says "not found". Another person's file cannot be opened.
11. **Expiry.** Run the scheduled task from Module 3. Its "file expiry" line shows how many old files it deleted. An expired file still shows its name on old orders, marked as deleted.

---

## Module 8: Shopping Cart & Print Configuration (4 minutes)

**Say**
- The customer picks a shop and a service, attaches files, and chooses the paper, color, sides, copies, pages and finishing.
- The price is calculated by the server, never taken from the browser. The cart shows an estimated ready time based on the shop's opening hours.
- Items stay in the cart until the customer checks out, even across several shops (like Shopee). The cart groups them by shop, and each shop is checked out as its own order.

**Do**
1. As **Juan**, open **Kopya Hub** and choose **Document printing**.
2. On the order page:
   - Under **File**, choose one or more files. Each file becomes its own cart item.
   - Under **Pages to print**, type `1-3,5`.
   - Under **Paper, color and sides**, pick A4, a paper type, black-and-white and double-sided.
   - Set **Copies** to 2 and tick a finishing option, such as lamination.
   - Click **Add to cart**.
3. Open **Cart**. Show each item's price, the summary and the estimated ready time.
4. Click **Edit** on an item, change the copies and click **Save**. The price updates.
5. Click **Remove** on an item, or **Replace file** to attach a different file.
6. **One shop per cart.** Open another shop and try to add a service. A warning says the cart has items from Kopya Hub.

---

## Module 10: Checkout & Order Processing (5 minutes)

**Say**
- Checkout turns the cart into an order. Orders are pickup only, and the customer pays at the shop with cash or GCash.
- A shop can add a GCash fee (Kopya Hub adds 2%). It is added to the total after the discount, only when the customer pays by GCash.
- The shop's student or faculty/staff discount is applied by itself, based on the customer's account type.
- Every order gets a number like `EPS-20261206-000001`.
- The order moves through: pending, confirmed, printing, ready for pickup, completed. It can also be cancelled, or marked unclaimed after the pickup deadline.
- The customer can cancel while the order is pending or confirmed. Once printing starts, only the shop can cancel.
- An order can only be completed after the shop marks it paid.

**Do**
1. As **Juan**, open **Cart** and click **Check out**.
   - Show the summary, the pickup address, the payment method (cash or GCash), the discount and the total.
   - Click **GCash**: a "GCash fee (2%)" line appears and the total goes up. Click **Cash** and it goes away.
   - Click **Place order**. The order number appears, and Juan gets an "order placed" notification.
   - If he picked GCash, the order page has a **GCash receipt** card. Upload a screenshot of the receipt (JPG or PNG). The shop gets a notification and sees "GCash receipt sent" in the queue, with a link to view it.
2. **Pricing example.** Open order EPS-20261206-000001. The math checks out:
   - 5 pages, double-sided, 2 copies = 10 printed pages on 6 sheets.
   - 10 × ₱1.75 = ₱17.50, plus lamination 6 × ₱15 = ₱90.00, so the subtotal is ₱107.50.
   - The 10% student discount is ₱10.75, so the total is ₱96.75.
3. **Shop side.** As **Liza**, open **Order queue**. Each row has the next-step button and a **Payment** menu, so you can work from the list. Or open the order and click through:
   1. **Confirm order**: the paper is taken from stock.
   2. **Start printing**.
   3. **Mark ready for pickup**: sets the pickup deadline to 3 days from now.
   4. Try **Complete: picked up**. It refuses: "Mark the payment received first."
   5. Choose how it was paid (for GCash, type the reference number) and click **Payment received**. The card shows the cash and GCash totals; if the customer pays another way than they picked, the GCash fee is added or removed.
   6. **Complete: picked up**.
4. As **Juan**, refresh the order. The **Timeline** shows every step, with who did it and when, and the notifications arrived for each step.
5. **Cancellation.** Place a second small order and cancel it as Juan with a reason. The shop gets a notification.
6. **Records.** As **admin**, open **Reports** and **Overview** to show the order records across all shops.

---

## Closing (1 minute)

**Say**
- All required functions of Modules 1, 2, 3, 4, 5, 7, 8 and 10 are in the app.
- Business rules are covered by automated tests: 58 PHPUnit tests for pricing, page ranges, ready-time estimates, cancellation and payment rules, and 75 database tests for the constraints.
- Thank the class and open the floor for questions.

## Likely questions

- **Why pickup only?** Campus shops are walking distance from school. The instructor approved pickup as the default.
- **Why no online payment?** Customers pay at the shop. The shop records cash or the GCash reference number. Payment is not done through a payment gateway.
- **What if two staff confirm at the same time and there is not enough paper?** The stock check and the subtraction are one database statement, so only one confirm can take the last sheets. The other gets "Not enough paper".
- **Can a customer open another customer's file?** No. Every file request checks who owns the file or which shop handles the order. Files are also stored outside the public web folder.
- **What happens to old files?** The scheduled task deletes them: 30 days after the order ends, or 7 days if the file was never ordered.
