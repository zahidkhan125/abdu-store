# General Store & Udhar Management System

A small web app for a general store in Pakistan. It tracks customers, sales,
credit (udhar), payments and customer ledgers, and sends WhatsApp messages.

Built with CodeIgniter 3.1.13, PHP 7.4+, MySQL 5.7+ or MariaDB 10.3+,
Bootstrap 4, jQuery and SweetAlert2. It needs no Composer and no internet
connection, because every library is stored in `assets/vendor`.

> **Status:** All 8 phases are done: setup, database, login, dashboard, customers, products, sales, payments, statements, balance adjustments, WhatsApp messages, and settings, users and reports.

---

## Requirements

- PHP 7.4 or newer, with the `mysqli`, `mbstring` and `gd` extensions. `gd` is only needed for the logo upload.
- MySQL 5.7+ or MariaDB 10.3+, with InnoDB tables.
- Apache with `mod_rewrite` turned on. XAMPP and WAMP have it on by default.

## Installation (XAMPP)

1. Copy the `store` folder to `C:\xampp\htdocs\store`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Create the database. Use either option:
   - phpMyAdmin: open `http://localhost/phpmyadmin`, go to **Import**, and choose `database/install.sql`.
   - Command line: `C:\xampp\mysql\bin\mysql.exe -u root < database\install.sql`
4. If your MySQL user is not `root` with an empty password, edit
   `application/config/database.php`.
5. If the address is not `http://localhost/store/`, edit `base_url` in
   `application/config/config.php`.
6. Open `http://localhost/store/` and log in:

   | Username | Password |
   |---|---|
   | `admin` | `admin123` |

   You must choose a new password the first time you log in.

### Upgrading an existing database

If you installed the database before a change, run the new files in
`database/upgrades/` in number order. A fresh `install.sql` already includes them.

```
C:\xampp\mysql\bin\mysql.exe -u root < database\upgrades\001_optional_selling_price.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\upgrades\002_whatsapp_open_with.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\upgrades\003_sale_item_cost.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\upgrades\004_custom_sale_items.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\upgrades\005_adjustment_reversal.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\upgrades\006_whatsapp_roman_urdu.sql
```

### Daily database backups

- **Automatic:** the first page anyone opens each day makes a compressed
  backup (`mysqldump`, `.sql.gz`) in `application/backups/`, which is blocked
  from the web. Backups older than 30 days are deleted, but the newest 7 are
  always kept. If a backup fails, it is retried an hour later.
- **Backups page** (admin, sidebar → Backups, permission `backups.manage`):
  list, **Backup now**, download, and restore steps. Admins see a warning on
  the dashboard if the last backup failed or is more than 2 days old.
- **At a fixed time (optional):** to make a backup even when nobody opens the
  app, schedule `database\backup.bat` once from Command Prompt:
  `schtasks /Create /SC DAILY /ST 22:00 /TN "Store DB backup" /TR "C:\xampp\htdocs\store\database\backup.bat"`
- **Second copy (recommended):** set `backup_copy_dir` in
  `application/config/backup.php` to another drive or a Google Drive / OneDrive
  folder, so a broken disk does not lose both the data and its backups.
- **Restore:** phpMyAdmin → Import (with no database selected) → choose the
  `.sql.gz` file. This replaces all current data.

### Before going live

- Put a new random 32-character `encryption_key` in `application/config/config.php`.
- Set `CI_ENV` to `production` (for Apache, add `SetEnv CI_ENV production`).
  This hides error details from users.
- Give the database a password, and use a dedicated MySQL user instead of `root`.
- Make sure `application/logs` is writable by the web server.

---

## How the money is kept correct

- **The customer ledger (`customer_ledger`) is the source of truth.** Its rows
  are only ever added, never changed or deleted. A mistake is corrected by
  voiding the original and posting reversal entries.
- `customers.current_balance` is a cached copy of the ledger total. It is
  updated in the same database transaction as the ledger row.
- All amounts are calculated on the server in whole paisa (integers), so there
  are no floating-point rounding errors. See `application/helpers/money_helper.php`.
- Each sale or payment form carries a one-time `request_token`, stored with a
  UNIQUE index. A double-click therefore saves only once.
- The database also checks the rules itself (CHECK constraints). For example,
  a sale with an amount due must have a customer.

---

## Phase 1 test checklist

| # | Test | Expected |
|---|---|---|
| 1 | Open `/store/` without logging in | You are sent to the login page |
| 2 | Log in with a wrong password | "Invalid username or password." |
| 3 | Enter a wrong password 5 times, then try again | "Too many failed attempts. Try again in 15 minute(s)." |
| 4 | Log in as `admin` / `admin123` | You are taken to Change Password, and other pages are blocked until you change it |
| 5 | Change password with a confirmation that does not match | A validation error is shown |
| 6 | Change password correctly | Dashboard opens with "Password changed successfully" |
| 7 | Dashboard | 7 cards (all zero at first) and 3 empty tables |
| 8 | Narrow the browser below 992 px | The sidebar hides behind the ☰ button |
| 9 | Logout (user menu at top right) | You are back at the login page, and `/dashboard` sends you to login again |
| 10 | Open `/store/database/install.sql` in the browser | 403 Forbidden |
| 11 | Run `C:\xampp\php\php.exe tests\helpers_test.php` | `ALL PASSED` |

To unlock a locked account by hand:

```sql
UPDATE users SET failed_logins = 0, locked_until = NULL WHERE username = 'admin';
```

---

## Phase 2: Customers

- **Customers** page: a searchable, sortable list loaded from the server.
  You can search by name, code (`CUST-00001`) or mobile, typed as `0300-12…`.
  Filters: status, and "only with outstanding balance".
- **Add customer**: name, mobile, address, registration date and an optional
  **opening balance** (old udhar). The opening balance is posted to the ledger
  as an `OPENING` entry, in the same transaction that creates the customer.
- **Customer profile**: contact details, current balance, and the full ledger
  with a running balance. If the cached balance ever differs from the ledger
  total, a red warning is shown.
- **Edit / Activate / Deactivate**: admin only (permission `customers.edit`).
  Editing never changes the balance.
- Mobile numbers are stored as `923XXXXXXXXX` and must be unique.

All ledger writes go through `Ledger_service::post()`. It locks the customer
row, appends the ledger entry and updates the cached balance, all inside
`db_transaction()`. Later phases (sales, payments, adjustments) use the same call.

## Phase 2 test checklist

| # | Test | Expected |
|---|---|---|
| 1 | Sidebar → Customers | Empty list with "No customers yet." |
| 2 | Add customer with every field blank | Errors under Name and Mobile |
| 3 | Mobile `0421234567`, opening balance `12.345`, a future date | An error under each of those fields |
| 4 | Add "Ali", `0300-1234567`, opening balance `1,500.50` | Profile opens: code `CUST-00001`, balance Rs. 1,500.50, one ledger row "Opening balance" |
| 5 | Add another customer with `+92 300 1234567` | "This number is already registered to Ali (CUST-00001)." |
| 6 | Add a customer with no opening balance | Balance Rs. 0, ledger empty |
| 7 | List: search `0300-12`, then tick "Only with outstanding balance" | Only Ali is shown |
| 8 | Edit Ali's name and address | Saved; balance unchanged |
| 9 | Deactivate a customer, then set the filter to Inactive | The customer appears with an "Inactive" badge |
| 10 | Log in as a shopkeeper | Can list, add and view; no Edit or Deactivate buttons; `/customers/edit/1` gives 403 |
| 11 | Enter `<b>x</b>` as a name | Shown as plain text, not bold |
| 12 | Dashboard → Top Outstanding → click a customer name | Opens the profile |

---

## Phase 3: Products

- **Products** page: a searchable list with filters for category, status and
  stock ("Stock tracked", "Out of stock"). Stock at or below zero is shown in red.
- **Add / edit product**: name (unique, case is ignored), category, unit, and
  optional selling price, purchase price and **Track stock**. When stock
  is tracked, a new product can have an **opening stock**.
- **Price and quantity are decided at the time of sale.** A product's selling
  price is only a suggestion that fills in the sale line. The shopkeeper can
  type any price and any quantity on every sale line. Products without a price
  show "-" in the list.
- **Adjust stock** (box button on the list): add or remove a quantity, with a
  required reason. Every change is written to `stock_movements`, and the edit
  page shows the last 50 as "Stock history".
- **Categories** (button on the products page): add, rename, activate or
  deactivate. Inactive categories are hidden when choosing a category, unless
  the product already uses one.
- Setting `allow_negative_stock` (default `1`): when `0`, stock cannot go
  below zero.
- Products that don't track stock (loose items) are never counted.
- Permissions: shopkeepers can only view products. Adding and editing products
  and categories (`products.create`, `products.edit`) and adjusting stock
  (`products.stock`) are admin-only.

All stock changes go through `Stock_service::move()`, which works like
`Ledger_service::post()`: it locks the product row, appends a movement and
updates `stock_qty` in one transaction. Phase 4 (sales) uses it for `sale` and
`sale_void` movements.

## Phase 3 test checklist

| # | Test | Expected |
|---|---|---|
| 1 | Products → Categories → Add "Grocery", then add "grocery" | The second one is refused: "A category with this name already exists." |
| 2 | Add product with everything blank | Error under Name only |
| 2a | Add "Loose Rice", Kg, no selling price | Saved; Price column shows "-" |
| 3 | Price `abc`, purchase price `1.234` | An error under each of those fields |
| 4 | Add "Sugar", Kg, Rs. 150.50, Track stock on, opening stock `25.5` | Listed with stock 25.5; edit page shows one "Opening" row |
| 5 | Add "sugar" again | "A product with this name already exists." |
| 6 | Add "Toffee", Piece, Rs. 5, Track stock off | Stock column shows "-"; no Adjust-stock button |
| 7 | Adjust Sugar: Remove 30, reason "Count" | Stock -4.5 shown in red; appears under "Out of stock" |
| 8 | Set `allow_negative_stock` to `0`, then remove 1 more | "Not enough stock for Sugar…" (set it back to `1` afterwards) |
| 9 | Adjust Sugar: Add 10.25, reason "Delivery" | Stock 5.75; three rows in Stock history |
| 10 | Edit Toffee and turn Track stock on | Stock starts at 0 and can now be adjusted |
| 11 | Deactivate the "Grocery" category | Hidden on Add product; shown as "(inactive)" when editing Sugar |
| 12 | Log in as a shopkeeper | List only; no Add, Edit, Adjust or Categories; `/products/create` gives 403 |

---

## Phase 4: Sales

- **New Sale** (sidebar): type a product name to add it. Every line has a
  **quantity and a price you can type freely**. The product's selling price
  (if set) is only filled in as a starting value. Adding the same product
  again adds 1 to its quantity.
- **Custom item** (item not in the product list): type its name in the search
  box and choose **Sell "…" as a custom item**, or click **Custom item**. Type
  the name, quantity and price on the line. It is saved on the sale, receipt,
  WhatsApp message and reports (`sale_items.product_id` is empty), but no
  product is created and no stock changes. Shopkeepers can use it too. Profit
  is unknown for custom items, because they have no purchase price.
- Clicking the product or customer box while it is empty lists the first 50
  active products / customers (A to Z); typing narrows the list.
- **Customer** is optional. With no customer it is a walk-in sale and must be
  paid in full. With a customer, the whole bill is **udhar by default**
  (Received = 0). If the customer pays something, type the amount received or
  click "Full amount"; "All udhar (0)" goes back to the default. The screen
  shows the customer's previous and new balance.
- **Discount** on the whole bill, and optional notes.
- Saving creates the sale (`S-000001`…), its items, the stock movements (for
  tracked products) and the ledger entries (`SALE` debit, `SALE_RECEIPT`
  credit), all in one transaction. If anything fails, nothing is saved.
- A double-click or resubmitted form saves only once (`request_token`).
- **Receipt** page after saving: printable (80 mm width when printed), and shows
  the previous and current balance for customer sales.
- **Sales** list: filter by date (today by default), payment status
  (paid / partial / udhar) and void, and search by reference or customer.
  The footer shows totals, excluding voided sales.
- **Void** (admin only, permission `sales.void`): needs a reason. It posts
  `SALE_VOID` / `SALE_RECEIPT_VOID` reversal entries and returns the stock.
  The sale stays visible with a VOID mark. Nothing is deleted.
- Each line keeps the product's price at the time (`list_price`) and marks
  lines sold at a different price (`price_overridden`). Lines whose product
  has no selling price are never marked.
- Customer ledger and dashboard references link to the sale.

## Phase 4 test checklist

| # | Test | Expected |
|---|---|---|
| 1 | New Sale → type part of a product name | Matching active products appear; ↑/↓ and Enter choose one |
| 2 | Add a product with no selling price | Line added; cursor goes to Price, which is empty |
| 3 | Qty `1.5`, price `120.33` | Line total 180.50 |
| 4 | Add the same product again | Its quantity goes up by 1 instead of a new line |
| 5 | No customer, change Received to less than the total, Save | "A walk-in sale must be paid in full…" |
| 6 | No customer, Save | Receipt opens, Walk-in, status Paid |
| 7 | Choose a customer, add items, Save (Received stays 0) | Udhar sale; receipt shows previous and current balance; customer balance increased |
| 8 | Customer sale with Received less than Total | Status Partial; ledger shows Sale (debit) and Cash received (credit) |
| 9 | Discount larger than the items total | "Discount cannot be more than the items total." |
| 10 | Received more than the total | "Received cannot be more than the sale total…" |
| 11 | Tracked product: check stock before and after a sale | Stock reduced by the quantity sold |
| 12 | Receipt → Print | Only the receipt prints |
| 13 | Admin: Receipt → Void, with no reason, then with a reason | Asks for a reason; then VOID mark, balance and stock reversed, sale crossed out in the list |
| 14 | Void the same sale again (second browser tab) | "This sale is already void." |
| 15 | Shopkeeper: open a receipt | No Void button; can create sales |
| 15a | Type a name not in the product list, choose **Sell "…" as a custom item**, enter price | Line with that name; total updates; receipt shows it; no product created; stock unchanged |
| 15b | **Custom item** button, leave the name empty, Save | "Enter the item name." under the line |
| 15c | Void a sale that has custom items | Works; only real products get their stock back |
| 16 | Sales list: change dates or payment filter | List and footer totals update |

---

## Phase 5: Payments (udhar recovery)

- **Receive Payment** (sidebar, or the green button on a customer's profile,
  which opens with that customer already chosen): pick a customer, enter the
  amount, method (Cash / Bank or mobile wallet / Other), an optional reference
  (e.g. JazzCash transaction id) and notes. The form shows the balance after
  the payment before you save.
- **Inactive customers can still pay**, so old udhar can always be recovered.
- Paying **more than the balance** asks for confirmation. The extra is kept as
  an **advance** (negative balance, shown in green on the profile).
- Saving creates the payment (`P-000001`…) and a `PAYMENT` ledger credit in
  one transaction. A double-click saves only once (`request_token`).
- **Payment receipt**: printable, showing previous balance, amount and
  remaining balance.
- **Payments** list: filter by date (today by default), method and
  reversed / active, and search by reference, customer or transaction id. The
  footer shows the total received, excluding reversed payments.
- **Reverse** (admin only, permission `payments.reverse`): needs a reason.
  It posts a `PAYMENT_REVERSAL` debit, so the customer owes the amount again.
  The payment stays visible, marked REVERSED.
- Payment references in the customer ledger and on the dashboard link to the
  receipt.

## Phase 5 test checklist

| # | Test | Expected |
|---|---|---|
| 1 | Receive Payment, Save with nothing entered | "Choose a customer", "Amount is required" |
| 2 | Amount `0` or `1.234` | "Enter an amount greater than 0…" |
| 3 | Customer with balance 1,000 → "Pay full balance" | Amount 1000; preview shows balance after Rs. 0 |
| 4 | Pay 400 cash, Save | Receipt: previous 1,000, received 400, remaining 600; profile balance 600 |
| 5 | Pay 700 to the same customer | Asks to confirm the Rs. 100 advance; after saving, balance -100 (green, "Advance") |
| 6 | Deactivate a customer who owes money, then search for them on Receive Payment | Found and marked "inactive"; payment can be saved |
| 7 | Customer profile → Receive payment | Form opens with that customer and their balance |
| 8 | Admin: receipt → Reverse, with no reason, then with a reason | Asks for a reason; then REVERSED mark, balance back up by the amount |
| 9 | Reverse the same payment again (second tab) | "This payment is already reversed." |
| 10 | Shopkeeper | Can receive payments; no Reverse button |
| 11 | Payments list: filter Bank, then Reversed | List and footer total update; reversed rows crossed out |
| 12 | Dashboard → Recent Payments → ref # | Opens the receipt |

---

## Phase 6: Statements and balance adjustments

- **Statement** (button on the customer's Ledger card): a printable ledger for
  any date range. It starts with the **opening balance** (all entries before the
  start date), lists every entry with a running balance, and ends with the
  period's debit and credit totals and the **closing balance**. The default
  period is from the registration date to today; "This month" is one click.
- The customer profile now shows the **latest 50** ledger entries. Older
  entries are in the statement.
- **Adjust balance** (admin only, permission `adjustments.create`): increase or
  decrease a customer's balance with a required reason, e.g. a returned item,
  a write-off or a wrong opening balance. It creates `A-000001`… in
  `customer_adjustments` and an `ADJUSTMENT` ledger entry, in one
  transaction. An adjustment is never edited or deleted. To undo one entered
  by mistake, click the undo button on its ledger row (**Reverse**, reason
  required): the adjustment is marked reversed and an opposite
  `ADJUSTMENT_REVERSAL` ledger entry is posted. It can be reversed only once.

## Phase 6 test checklist

| # | Test | Expected |
|---|---|---|
| 1 | Customer profile → Statement | Opening balance 0 on the registration date, every entry, closing balance = profile balance |
| 2 | Statement for a later period | Opening balance = balance at the end of the previous day; closing = opening + debits − credits |
| 3 | Statement → Print | Only the statement prints, with store and customer details |
| 4 | Admin: Adjust balance → Save with nothing entered | Error under Amount and Reason |
| 5 | Decrease by 250, reason "Written off" | Confirmation, then balance down by 250; ledger row "Adjustment: Written off" with ref A-… |
| 6 | Increase by 75.50, reason "Correction" | Balance up by 75.50 |
| 7 | Shopkeeper | Can open the statement; no Adjust balance button; posting to `/customers/adjust/1` gives a permission error |
| 8 | Customer with more than 50 entries | Profile shows the latest 50 and a link to the full statement |
| 9 | Admin: undo button on the "Adjustment: Written off" row → give a reason | Balance back up by 250; new row "Adjustment A-… reversed: …"; original row shows "Reversed", no undo button |
| 10 | Post the same reversal again (e.g. two tabs) | Error "This adjustment is already reversed." |

---

## Phase 7: WhatsApp messages

Messages are sent with WhatsApp **click-to-chat**: the app writes the message
and opens WhatsApp with it filled in; the shopkeeper presses **Send**. No API
account is needed. The computer or phone needs WhatsApp, not the server.

**How WhatsApp is opened** (setting `whatsapp_open_with`):

| Value | Opens | Use when |
|---|---|---|
| `auto` (default) | the WhatsApp app on phones and tablets, WhatsApp Web on computers | normally |
| `web` | `https://web.whatsapp.com/send…` in one reused browser tab | computers |
| `app` | `whatsapp://send…`, the installed WhatsApp app | the WhatsApp Desktop app is installed |
| `wame` | `https://wa.me/…` | only if your network allows `api.whatsapp.com` |

`wa.me` links redirect to `api.whatsapp.com`. Some office and ISP networks
block that address, and the browser then shows `ERR_CONNECTION_RESET`.
That is why `wa.me` is not the default.

- **Buttons** (green, permission `whatsapp.prepare`, shopkeepers included):
  - Sale receipt → **purchase details** (customer sales only, not walk-in or void)
  - Payment receipt → **payment received** (not reversed)
  - Customer profile → **balance reminder**
  - New Sale screen → **Save & WhatsApp** (shown once a customer is chosen):
    saves the sale and opens WhatsApp with the purchase details in one click,
    then shows the receipt. The message is sent as the template writes it (no
    edit step); to edit first, use **Save sale** and the receipt's button.
    If WhatsApp cannot be prepared, the sale stays saved and a warning says why.
- The message is built from the templates in `store_settings`
  (`whatsapp_sale_template`, `whatsapp_payment_template`,
  `whatsapp_balance_template`). It can be **edited before sending**.
  Placeholders: `{{customer_name}} {{store_name}} {{reference_no}} {{item_list}}
  {{sale_amount}} {{received_amount}} {{payment_amount}} {{previous_balance}}
  {{current_balance}} {{date}}`. The amounts come from the receipt's snapshot,
  so a later message still shows the figures at the time of that sale or payment.
- Every message opened is saved in `whatsapp_logs` with status `prepared`.
  The app cannot see whether Send was pressed. The customer profile lists the
  last 3 messages.
- The phone number always comes from the database, never from the browser.
- Turn the feature off with setting `whatsapp_enabled` = `0`. The buttons
  disappear and the endpoints refuse.
- If the browser blocks the new tab, or the app does not open, a dialog offers
  **WhatsApp Web** and **WhatsApp app** links instead.
- When WhatsApp Web is already open in another tab, it may ask
  **"Use here"**. Click it once; later messages reuse the same tab.

## Phase 7 test checklist

| # | Test | Expected |
|---|---|---|
| 1 | Receipt of a customer sale → WhatsApp | Dialog shows the customer, number and message with items, totals and balances |
| 2 | Edit the text, then Open WhatsApp | New tab opens WhatsApp to that number with the edited text |
| 3 | Walk-in sale receipt | No WhatsApp button |
| 4 | Payment receipt → WhatsApp | Payment message with previous and remaining balance |
| 5 | Customer profile → Send balance reminder | Reminder with the current balance; afterwards "Recent WhatsApp messages" lists it |
| 6 | Clear the whole message, then Open WhatsApp | "The message is empty." |
| 7 | Urdu text in the message | Arrives unchanged in WhatsApp |
| 8 | Set `whatsapp_enabled` to `0` | No WhatsApp buttons anywhere |
| 9 | Void sale / reversed payment | No WhatsApp button on its receipt |
| 10 | New Sale: choose a customer, add items, **Save & WhatsApp** | WhatsApp tab opens with the purchase message; this page shows the receipt; profile lists the message |
| 11 | New Sale with no customer (walk-in) | No **Save & WhatsApp** button |
| 12 | **Save & WhatsApp** with a line quantity of 0 | Error shown on the line; the blank WhatsApp tab closes; nothing saved |

---

## Phase 8: Settings, users and reports

All three are **admin only** (permissions `settings.edit`, `users.manage`,
`reports.view`); shopkeepers do not see them in the menu and get "Access denied".

**Settings** (sidebar → Settings)
- Store name, address, phone(s) and receipt footer: printed on receipts and statements.
- **Logo**: PNG, JPG, GIF or WebP up to 1 MB. The file is checked to be a real
  image and saved in `uploads/` under a generated name; the old one is deleted.
  `uploads/.htaccess` stops scripts from running there.
- Currency symbol, **low stock level** (used by the stock report) and
  **allow selling more than the stock in hand**.
- WhatsApp: turn the buttons on/off, choose how WhatsApp opens, and edit the
  three message templates. Click a `{{placeholder}}` under a template to insert it.

**Users** (sidebar → Users)
- Add a user with a name, username (login), role and password. "Ask for a new
  password at first login" is on by default.
- **Reset password**: the admin types a temporary password; the user must
  choose a new one after logging in. This also unlocks an account locked by
  too many wrong passwords.
- **Deactivate**: the user is logged out at their next click and cannot log in.
  Users are never deleted, so their name stays on old sales and payments.
- Safety rules: you cannot change your own role or deactivate yourself, and
  the store always keeps at least one active admin.

**Reports** (sidebar → Reports). Each has a date filter (Today, Yesterday,
This month, Last month or any dates), **Print**, and **Excel (CSV)** download.
Void sales and reversed payments are never counted.

| Report | Shows |
|---|---|
| Daily sales & collections | Per day: number of sales, sales total, discount, cash taken at sale, udhar given, udhar payments received, total cash in |
| Product sales & profit | Per product: quantity sold, sales, cost, profit and margin; totals, discounts and profit after discounts |
| Outstanding udhar | Every customer who owes money, with last sale and last payment (red after 30 days); total due and advances held |
| Stock report | Stock-tracked products: stock in hand, Low / Out badges, prices and stock value at purchase price |

**Profit** needs the product's **purchase price**. Each sale line now keeps
the purchase price at the moment of sale (`sale_items.cost_price`), so changing
a price later does not change past profit. Sales of products without a purchase
price are listed as "no purchase price" and left out of profit. Upgrade 003
filled this in for older sales from the products' current purchase price.

## Phase 8 test checklist

| # | Test | Expected |
|---|---|---|
| 1 | Settings: change store name and footer, Save | New name in the sidebar and on a receipt; new footer on receipts |
| 2 | Upload a logo, then open a receipt | Logo at the top; upload a text file renamed `.png` → "Choose a PNG, JPG, GIF or WebP image." |
| 3 | Tick "Remove the logo", Save | Logo gone from receipts |
| 4 | Empty the store name, Save | Error under the field; nothing changes |
| 5 | Turn "Allow selling more than the stock" off, sell more than the stock of a tracked product | Sale refused |
| 6 | Edit the sale template, send a sale on WhatsApp | Message uses the new text |
| 7 | Users: add a shopkeeper, log in as them in another browser | Asked for a new password; no Reports, Users or Settings in the menu |
| 8 | Open `/settings` as the shopkeeper | Access denied |
| 9 | Try to change your own role / deactivate yourself | Refused with a message |
| 10 | Reset the shopkeeper's password | They must log in with it and then choose a new one |
| 11 | Deactivate the shopkeeper while they are logged in | Their next click goes to the login page; they cannot log in |
| 12 | Daily report for today | Matches the dashboard's today figures; Cash in = cash at sale + payments |
| 13 | Give a product a purchase price, sell it, open Product sales | Cost, profit and margin shown; a product without purchase price shows "no purchase price" |
| 14 | Void that sale and reload the report | It disappears from all reports |
| 15 | Outstanding udhar | Total equals the dashboard's total outstanding |
| 16 | Stock report → Low stock | Products at or below the low stock level, marked Low / Out |
| 17 | Excel (CSV) on each report, open in Excel | Columns correct; Urdu names readable |
| 18 | Print a report | Store name, report title and period at the top; menu, filters and buttons are not printed |

---

## Project structure

```
application/
  config/app.php          roles and permissions, units, sidebar menu, login limits
  core/MY_Controller.php  MY_Controller (JSON helpers) and Auth_Controller (login and permission check)
  core/MY_Model.php       query helpers that raise an exception on any DB error
  core/App_exceptions.php App_exception (message shown to user) and Db_exception
  controllers/            Auth, Profile, Dashboard, Customers, Products, Sales, Payments, Whatsapp,
                          Settings, Users, Reports
  models/                 Setting_model, User_model, Dashboard_model, Customer_model, Ledger_model, Product_model, Sale_model,
                          Payment_model, Adjustment_model, Whatsapp_model, Report_model
  libraries/              Ledger_service (only writer of the ledger), Stock_service (only writer of stock),
                          Customer_service, Product_service, Sale_service, Payment_service,
                          Adjustment_service, Whatsapp_service, Settings_service, User_service
  helpers/                app_helper (e(), user_can(), setting(), db_transaction()), money_helper, phone_helper
  views/                  layouts/main, auth, dashboard, profile, customers, products, sales, payments,
                          settings, users, reports, errors
assets/css/app.css, assets/js/app.js, assets/js/pages/, assets/vendor/   (stored locally)
database/install.sql, database/upgrades/
uploads/                  store logo (scripts cannot run here)
tests/helpers_test.php
```
