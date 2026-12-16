# Version one — build, run and review

> Use matching 005 PHP and database versions. Existing stores need a backed-up migration before serving the updated code. See the [005 upgrade guide](23-prefixed-keys.md).


Built 24 November 2026 (Asia/Manila). This is the current implementation record. Earlier proposal sections remain useful design history; this document resolves the defaults used in v1. The instructor PDF is assignment source material, not an instruction to change the computer.

> **Current plan — 27 November 2026:** Local operation is selected. Start with [Local quick start](17-local-quick-start.md). Cloud hosting is deferred. The original verification and review-data descriptions below are dated baseline evidence.

## Open the prepared local app

Open **http://127.0.0.1:8000**. On this Mac, double-click **Start marto.command** if the services are stopped. **Stop marto.command** stops only processes matching this project's runtime paths. Neither command installs or resets a database. Python 3 is needed for these optional Mac launchers only.

**Security update:** shared demonstration passwords have been revoked. Replacement local sign-in details are in `work/private/app-access.md`, outside the public folder and excluded from all packages. See [hosting and privacy](15-hosting-and-privacy.md) for current setup and deployment instructions. The features below describe the original v1 baseline; its old credential/export guidance is superseded.

The prepared environment uses actual **MySQL 9.5.0**, isolated on **127.0.0.1:3310**, and **PHP 8.2.4** on port **8000**. It reuses the PHP executable at `/Applications/XAMPP/xamppfiles/bin/php`; XAMPP Apache and MariaDB are not required or started. A standard PHP installation can replace this executable using `PHP_BIN`.

phpMyAdmin is available on **http://127.0.0.1:8081**. Its database credentials are in the private, local `work/runtime-v1/access.md` file. These are different from app logins. The management tool is a separate copy of the already installed phpMyAdmin 5.2.1; the original XAMPP configuration was not changed. Its vendor files and credentials are not redistributed in the ZIP. No system-wide database service or existing database was migrated.

## Fresh computer setup

1. Install PHP 8.2+ (64-bit) with `pdo_mysql`, `mbstring`, GD, JSON and sessions, and MySQL 8.0.16+ with InnoDB. Tested versions are listed above; other versions still need verification. No Composer, Node or PHP framework is needed for the application.
2. Create an empty UTF-8 database named `marto_v1` in MySQL. Create a dedicated local database account. The installer needs schema creation and insert privileges. For normal operation, SELECT, INSERT, UPDATE and DELETE on this database are sufficient; do not use root as the application account.
3. Copy `app/config/database.example.php` to `app/config/database.php` and set your host, port, database, username and password. Keep it outside the web document root and out of submissions.
4. Make `app/storage/logs` and `app/storage/sessions` writable by PHP. From the project folder run `php scripts/install.php`. It refuses any nonempty database. If installation fails partway, inspect the error before retrying; it will not silently reset tables.
5. Alternatively, import `database/marto-v1-demo.sql` into an empty database using phpMyAdmin. This replaces step 4; do not import and then run the installer on the same populated database. The export contains only sample catalog/disabled accounts/opening-stock data, no local credentials or session records.
6. Run `php -S 127.0.0.1:8000 -t app/public` (or `sh scripts/serve.sh`). Serve **only app/public**, never the whole project. Visit the local URL and sign in.
7. phpMyAdmin is optional for running the POS. To use it, install it separately, use cookie authentication, point its server host/port to the same MySQL server, and sign in with a database account. The browser app never connects directly to MySQL.

The PHP built-in server is for local school demonstration. This version is not a deployment package for a public production server.

## What works in v1

- Session login/logout, remembered-email cookie, password hashing, pending cashier registration and admin approval/disable. Registration cannot select its own role.
- Product and category CRUD. Actual deletion is supported for unused records; stock/history references block deletion. Deactivation preserves completed sale history.
- Search by product name/SKU, category filters, quantities, stock limits and server-saved active baskets. `/` searches, Enter in search adds the first available result, and Enter in cash received opens payment confirmation. A second Enter confirms. Function-key shortcuts are removed.
- Cash checkout with change, or one manually recorded GCash/Maya payment with reference and external-check confirmation. No transfer is processed or independently verified.
- Admin fixed peso discounts below the sale subtotal. Server-authoritative product prices, availability and stock; changed prices must be reviewed.
- Transactions commit the sale, items, payment, basket and stock movements together. Retrying the same checkout returns the same receipt. Basket versions prevent stale-tab edits.
- Operator-owned hold/resume. Resuming holds the current nonempty basket automatically. Holds do not reserve inventory.
- Saved receipt modal from history, PNG generation/download control, printable receipt page and original store/product/cashier snapshots. Receipts are school demo records, not official invoices.
- Admin stock adjustments with reason; low-stock list; admin-only simple daily dashboard, product/category management, team and store settings.
- Opening/closing cash shifts with expected amount, counted amount and variance. Each operator opens their own shift. Cash refunds affect the current refunding admin's shift.
- Admin returns: resalable adds stock back, damaged does not. Refunds use original net prices and preserve centavos across partial returns. Repeat requests do not duplicate refunds.

## How the files fit together

| Path | Responsibility |
| --- | --- |
| app/public/index.php | Page whitelist, form actions, authentication/authorization and redirects |
| app/public/api.php | Authenticated JSON checkout/receipt endpoints and CSRF checks |
| app/public/receipt-image.php | Ownership-checked PNG export using PHP GD; uses PHP currency text for font compatibility |
| app/includes/functions.php | PDO, validation, escaping, sessions/helpers, transaction wrapper, logging |
| app/includes/actions.php | Account, catalog, stock, shift and settings operations |
| app/includes/sales.php | Basket, checkout, price/stock validation and return rules |
| app/includes/views.php | Reusable PHP-rendered screens and forms |
| app/public/assets/ | Local CSS and small vanilla JS checkout/dialog enhancements |
| database/schema.sql | 16 InnoDB tables (including sessions, optional photos, staff presence and retired accounts), keys, constraints; money stored as integer centavos |
| scripts/install.php | Safe empty-database setup and sample account/product creation |
| tests/ | Repeatable database checks plus HTTP checks |
| docs/, references/, prototypes/ | Included knowledge base, instructor PDF and preserved approved mock UI |

Relationships: categories → products → sale_items → sales; users → shifts/baskets/sales; sales → payments; sale_items → returns; products → stock_movements. Sales reference the shift and basket used. Returns reference the administering user's refund shift. Foreign keys preserve historical references.

## Persistence, review data and limitations

The final PHP app stores records in MySQL. Refreshing or signing out does not erase sales, holds, stock changes or shifts. Cash/reference fields are temporary until checkout succeeds. The old `prototypes/marto-ui` still uses temporary memory and a mock role switch; it remains a design reference only.

The local review database contains two browser-created demonstration sales (cash and GCash), an open admin shift and a two-item unfinished basket. These are persistent sample records. The distributable SQL starts clean with no sales or open shifts.

Deferred: split payments, completed-sale voids, cash-in/out, percentage discounts, gateway integration, password recovery, scanner hardware, suppliers and multi-branch features. No claim is made that the manuscript, class presentation, instructor acceptance or all grading requirements are finished. Fill the existing templates with actual team details and class deadlines.

## Verification and evidence

See `14-verification.md`, `database-test-results.txt` and `http-test-results.txt`. Database tests use **marto_test only** and include a simulated payment failure. To rerun, create/grant access to a separate `marto_test` database and run `PHP_BIN=/path/to/php sh tests/run.sh`. The reset helper deliberately deletes tables only in that exact test database. Never point a real dataset at it.

The HTTP check script (`python3 tests/http_checks.py`) checks a running review app and expects demonstration receipt #1. It signs in/out but does not create or alter sales.

For a demo: sign in as cashier → open shift → search/add products → hold/resume → complete cash sale → reopen receipt from Transactions → sign out → sign in as admin → inspect dashboard, inventory and team → demonstrate an unused category/product CRUD cycle and a return → reconcile a shift.

## Backup and submission

Export `marto_v1` with phpMyAdmin before substantial future changes. Treat exports containing real records as private. Never copy a running MySQL data directory as a backup. The shareable ZIP omits `app/config/database.php`, logs, sessions, the isolated runtime and credentials. Include README, docs, references, prototype, app source, SQL and test evidence in the school project folder. Instructor-specific submission packaging still follows `09-submission-and-presentation.md`.

## Current local workspace — 28 November 2026

Sample products and test transactions were cleared at the user's explicit request after a private backup. Accounts, four categories and store settings remain. Earlier descriptions of seeded sales/open shifts above are historical. Add products through Products → Add product; optional admin photos stay blank until supplied. Use Inventory to add stock and My shift to open a fresh shift. Run `php scripts/migrate.php` when updating an older source checkout to add the photo table; fresh schema/imports already include it. See [photo and cleanup guide](18-product-photos-and-cleanup.md).

## Management reports and transactions — 6 December 2026

Dashboard now supports selectable date/payment sales reports and daily summaries; management lists have type filters except Store settings. Existing sale/refund/stock transactions are strengthened and verified with concurrent independent requests and a measurable rollback demonstration. No migration required. See [document 21](21-management-reports-and-transactions.md) for usage, code, tests and professor demonstration commands.

## Transaction filters and public IDs · 14 December 2026

For an existing install, pause writes, back up and run php scripts/migrate.php before serving the new code. Fresh SQL and installer already include public_id. See [document 22](22-transaction-filters-and-ids.md).
