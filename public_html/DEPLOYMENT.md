# USMAN AGRO PROCESSING POS

## Requirements

- PHP 8.1+ with PDO and `pdo_mysql`
- MySQL 8.0+ or a compatible MariaDB release
- Apache with PHP enabled

## Fresh cPanel installation

1. In **MultiPHP Manager**, select PHP 8.1 or newer for the domain. Confirm that PDO and `pdo_mysql` are enabled.
2. In **SSL/TLS Status**, enable AutoSSL for the domain. Finish the setup and use the site over HTTPS.
3. In **MySQL Databases**, create a database and a dedicated database user. cPanel prefixes these names with your account name; use the complete prefixed names in the app configuration, then grant the user privileges on that database.
4. In **phpMyAdmin**, select the new database and import `install.sql`. This creates the tables and seeds starter agro categories and sample products. Do not import this file into an existing production database.
5. Upload `USMAN-AGRO-POS-cPanel.zip` to your account's home directory, outside the web-accessible document root, and extract its contents into the domain's document root (often `public_html`). The archive contains the application files at its root, including the hidden `.htaccess` rules. If uploading files individually, enable **Show Hidden Files** so `.htaccess` is included. Back up or rename any existing site files before replacing them. If you extract the archive inside the document root, remove the ZIP after extraction.
6. In **File Manager**, edit `config/db.php` and replace the database name, user, and password placeholders with the full cPanel credentials. The host is usually `localhost`. Alternatively, configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` as server environment variables. The app deliberately has no usable default database credentials; sign-in will not work until valid values are configured. Do not share the configured file or include it in a public backup.
7. Check that directories are normally `755` and files `644`; do not set permissions to `777`. In **MultiPHP INI Editor**, keep `display_errors` disabled and `log_errors` enabled. The included Apache rules select `index.php`, disable directory listings, add basic security headers, and block direct access to configuration, migration, install, and common backup files.
8. Open the site using its `https://` address and complete the one-time **Create administrator** setup. The first admin is not created by a seeded password. Store the credentials and the generated **one-time emergency recovery code** securely.
9. Sign in, review the sample products, create cash/bank accounts, and update receipt and printer settings before using the system for real transactions.

## Administrator password recovery

- **On the sign-in screen**: Click **Forgot administrator password? Use recovery code**, enter your administrator username, your saved one-time recovery code, and a new password. The used code is rotated to a new one-time code immediately.
- **Inside Administration**: Signed-in administrators can change their password, regenerate their recovery code, and create backup administrator accounts under **Administrator security & backup**.
- **Server / CLI fallback**: If all recovery codes are lost, a server owner with terminal access can run `php bin/reset_admin.php <username> <new_password>` inside `public_html/` (the `bin/` directory is blocked from web access via `.htaccess`). Alternatively, update `password_hash` in the `users` table via phpMyAdmin using a `PASSWORD_DEFAULT` hash from PHP.

The package is `USMAN-AGRO-POS-cPanel.zip` in the project folder. Keep the ZIP outside the live document root after upload or remove it from the server after extraction. Do not put database dumps, backups, or configured credential files in a publicly downloadable location.

## Existing POS database

Before upgrading, create and verify a database backup. Select the existing database in phpMyAdmin and import `migrations/20261217_admin_payments_reconciliation.sql` once. The migration adds staff permissions, accounts/payments, configurable receipt settings, and bank reconciliation tables. For purchase prices and the additional catalogue items, import `migrations/20261219_product_purchase_price.sql` after that migration. Do not run the fresh-install `install.sql` over an existing production database.

When replacing application files, preserve the server's configured `config/db.php` and existing `config/db.example.php`/`.htaccess` protection rules. Apply only the migrations required for that release, and take a verified database backup first.

## Staff and daily operations

- An administrator creates Sales users, sets/reset passwords, activates/deactivates accounts, and assigns permissions. Sales/quotation actions require both POS use and sales-view permissions; payment collection requires sales-view permission.
- Edit or remove sample products and categories before go-live. Category seed values provide a starting catalogue, not a complete list of every agro product. Administrators maintain purchase and sale prices per unit; products with no sale price remain hidden from the POS until priced. New image-listed items start with zero stock and zero prices; enter actual prices and stock before selling.
- Create active Cash or Bank accounts under **Administration** before recording payments. Payments are stored transactionally with each sale. Cash tender above the balance is recorded with its change; non-cash payments cannot exceed the amount due.
- Quotations do not reserve stock. Converting a quotation checks and reduces current stock, and can record an initial partial payment.
- The Overview, Procurement, Processing, Quality Control, Packaging, Inventory, and Distribution preview screens use in-memory sample data only. They are frontend prototypes and are not connected to the operational database; do not use them to record live transactions.
- Import a bank statement as CSV with a header row containing `date,description,reference,amount`. Dates may use `YYYY-MM-DD` or `DD/MM/YYYY`; amounts are signed decimals (credits positive, debits negative). Files are limited to 2 MB and 5,000 transaction rows; the same file cannot be imported twice for the same account. Manual entry is also available.
- Bank statement lines must be matched to ledger transactions, posted as adjustments, or explicitly ignored before finalizing a period. Finalized periods cannot be changed or re-imported.

## Receipt printing and offline behavior

Administrators can configure 58 mm or 80 mm paper and receipt business details. Printing uses the browser/operating-system print dialog; a website cannot silently select an installed printer or override its driver settings. Set the correct paper width in both the POS and printer driver.

The browser stores the current cart and a copy of the product catalogue in local storage to support temporary connection loss. A sale is completed only after the server confirms the database transaction; an offline cart is not a recorded sale. Use a supported modern browser and keep the POS device access-controlled.

## Before go-live

- Use HTTPS and unique, strong passwords. Do not expose a sales terminal publicly without additional access restrictions.
- Rotate any database credentials that were previously included in a development copy or deployment archive.
- Remove sample products and test sales from the live database; verify stock, payment accounts, printed receipts, and statement reconciliation with controlled test data first.
- Back up the database regularly and test restoring those backups.
- Support: WhatsApp **+923712566540**.
