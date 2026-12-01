# Local quick start

Selected by the user and verified on **27 November 2026**, Asia/Manila. This is the current route for the school project. Use the original `POS System (School Proj)` folder, which contains the prepared local runtime. The GitHub Desktop copy under `Documents/Codex/marto-pos` contains source only; it does not contain this computer's database or private login files.

## Start and sign in

1. Double-click **Start marto.command** in the original project folder. If macOS asks which app should open it, use Terminal. Alternatively, in VS Code's terminal opened at this folder, run `python3 scripts/local_services.py start`.
2. Open **http://127.0.0.1:8000/** in your browser.
3. Read the private app credentials in `work/private/app-access.md` and sign in as Admin or Cashier. Do not upload or share that file. The old shared demo passwords are revoked.
4. Open a shift before completing a sale. The POS saves successful operations to the local MySQL database; closing the browser does not erase them.

## View the database

Open **http://127.0.0.1:8081/** for phpMyAdmin. Use the database login from `work/runtime-v1/access.md` (different from the POS account). Select **marto_v1**, then a table and its Browse tab. For example, `products` contains inventory and prices; `sales`, `sale_items`, and `payments` contain completed transactions. Use the POS for routine changes so its validation and history rules apply.

## Stop and restart

Double-click **Stop marto.command**, or run `python3 scripts/local_services.py stop` from this folder. Stop closes the project's services gracefully; it does not delete saved records. Start them again when needed. Restart the services after rebooting the computer.

## Where everything runs

| Component | Location |
| --- | --- |
| PHP website | 127.0.0.1:8000, serving app/public only |
| Actual MySQL | 127.0.0.1:3310, database marto_v1 |
| phpMyAdmin | 127.0.0.1:8081 |
| Private database files | work/runtime-v1/mysql; managed by MySQL, do not edit or move while running |
| App secrets and local sessions/logs | Outside app/public; excluded from Git and shareable packages |

The setup reuses installed XAMPP PHP with the separately installed MySQL engine. XAMPP Apache and bundled MariaDB are not needed. No paid service or cloud account is required. All three services listen on this computer only; a localhost link cannot be opened by someone on another computer to access your POS.

For another person to test now, let them use the browser on this laptop. For the professor, retain the SQL export, source, README and fresh-XAMPP instructions in document 13. The cloud files are optional reference, not a required school milestone. Nothing automatically synchronizes to GitHub or a hosted database.

## Protect your work

Before significant changes, export `marto_v1` through phpMyAdmin. Keep exports with actual account/transaction data private. Do not rerun the installer, import the clean sample SQL over this database, or delete the runtime folder. The start command only starts existing services.

## Verification

The [27 November report](local-review-2026-11-27.txt) records 33 passing HTTP checks for both account roles, protected pages, receipt downloads and private-file protection. The phpMyAdmin login page returned HTTP 200. PHP connected to local MySQL 9.5.0 and the existing business-table counts and hashes matched before/after verification (12 products and 3 sales). No new checkout or destructive database test was performed in the review database. This recheck does not claim an internet-disconnection test or a new phpMyAdmin authenticated browser test.

## Start with your own products — 28 November 2026

The sample catalog and test transactions have been cleared; the 12-product/3-sale count above is historical. Your accounts, categories and store settings remain. As Admin, open Products → Add product, enter details and optionally choose a JPG/PNG photo. Save, then use Inventory to add stock. Open a new shift before selling. Pictures stay blank until uploaded by Admin. Read [photo and cleanup details](18-product-photos-and-cleanup.md).

## Updating to the group-testing revision — 1 December 2026

The prepared local project has migration 003 applied. On another existing installation, back up its database, update the source and run `php scripts/migrate.php` before using the new app. It adds the presence/retired-account tables without resetting store data. Fresh installations and the clean SQL export already include all 16 tables. Do not import the demo SQL over existing store records.

Refresh any already-open browser page to load the new checkout controls. Function-key shortcuts were removed. Cash received → Enter → review → Enter completes a sale. [Full change guide](19-group-testing-changes.md).
