# Transactions and public IDs · 14 December 2026

> Historical 004 instructions. The current update ZIP requires migration 005 first. See the [005 upgrade guide](23-prefixed-keys.md).


Transactions opens with All dates and All payments. Choose Cash or Online (GCash and Maya) and a Dashboard period, or Custom dates for an inclusive Manila date range of up to 366 days. Receipt number and public ID search work together with those filters. Reset clears all selections. The latest 100 matches are grouped by day. Cashiers see only their own sales.

## What changed in phpMyAdmin

Browse any of the 16 tables. The first column is public_id. Each row receives 16 random bytes displayed as 32 lowercase hexadecimal characters. A unique index on each table rejects duplicates. Existing primary keys, foreign keys, checkout tokens, session hashes and MT receipt numbers remain in place. The numeric keys were already unique within each table. Random references make receipt URLs harder to guess. Authorization still depends on PHP checking the signed-in user.

Receipt details, previews, downloads and links to the return form now use the sale's public ID. Old numeric receipt links return 404. Find the original MT number in Transactions to reopen it. Other workflows such as product editing still use their internal keys. The application does not hide all numeric values.

## Upgrade

The prepared local store was backed up and migrated. For another existing local MySQL installation, pause writes, back up, run `php scripts/migrate.php` and verify the new column before resuming. The installer and demo SQL already include the column for fresh installations. The SQL uses random defaults and a staged backfill. Each ALTER commits independently. The CLI migration skips completed tables and resumes incomplete ones.

For the existing InfinityFree site, export a backup in phpMyAdmin and pause activity. Test [migration 004](../database/migrations/004-public-ids.sql) on a disposable copy of the hosted database first. Its MariaDB 11.8.10 environment has not been tested here. Import that migration once into the existing database after verifying the copy. Never reimport the fresh-install schema over current data. If interrupted, check which statements succeeded before continuing. Verify public_id on all 16 tables. Upload the contents of `outputs/marto-infinityfree-update.zip` directly into htdocs, keeping the folder structure. It contains only the changed runtime files and leaves private/config/hosting.php intact. Refresh the browser, open Transactions and check a receipt and PNG download.

## Evidence

The local checks used PHP 8.2.4 and MySQL 9.5.0. The existing 114 database checks and a fresh SQL import passed. Fourteen targeted checks passed on both an upgraded database and a fresh installation. They covered unique indexes, rerun stability, random receipt lookup, role restrictions, combined payment and receipt filters, and the Manila midnight boundary. Forty-one Chrome checks passed including the receipt preview, PNG response, return form, mobile layout and existing management screens.

A before/after comparison caught automatic basket timestamp changes in the first local backfill. The private backup restored those timestamps. The migration now explicitly preserves updated_at. The corrected upgrade passed a repeat test against populated marto_test with historical timestamps. All original values in all 16 local tables matched the pre-upgrade hashes after excluding the new column. No hosted data was accessed.

## Changed files and line numbers

The following list uses the final source line numbers. Generated packages and private backups are excluded. The line numbers refer to the local source before InfinityFree packaging adds its PHP entry guard.

| File | Changed lines |
| --- | --- |
| [`README.md`](../README.md) | 114–117 |
| [`app/includes/functions.php`](../app/includes/functions.php) | 227–238, 240, 243 |
| [`app/includes/sales.php`](../app/includes/sales.php) | 195–204 |
| [`app/includes/views.php`](../app/includes/views.php) | 184–185, 190–194, 197–217, 223–224, 228–229, 248 |
| [`app/public/api.php`](../app/public/api.php) | 8 |
| [`app/public/assets/app.js`](../app/public/assets/app.js) | 172 |
| [`app/public/index.php`](../app/public/index.php) | 31 |
| [`app/public/receipt-image.php`](../app/public/receipt-image.php) | 6 |
| [`database/marto-v1-demo.sql`](../database/marto-v1-demo.sql) | 6, 16, 22, 39, 52, 65, 83, 99, 110, 127, 142, 148, 157, 166, 174, 184 |
| [`database/migrations/004-public-ids.sql`](../database/migrations/004-public-ids.sql) | 1–49 |
| [`database/schema.sql`](../database/schema.sql) | 4, 14, 20, 37, 50, 63, 81, 97, 108, 125, 140, 146, 155, 164, 172, 182 |
| [`docs/02-system-requirements.md`](../docs/02-system-requirements.md) | 120–123 |
| [`docs/03-ui-design.md`](../docs/03-ui-design.md) | 96–99 |
| [`docs/04-workflows-and-permissions.md`](../docs/04-workflows-and-permissions.md) | 117–120 |
| [`docs/06-database-design.md`](../docs/06-database-design.md) | 97–100 |
| [`docs/08-testing-and-acceptance.md`](../docs/08-testing-and-acceptance.md) | 102–105 |
| [`docs/11-decisions-and-open-questions.md`](../docs/11-decisions-and-open-questions.md) | 121–124 |
| [`docs/13-version-one.md`](../docs/13-version-one.md) | 89–92 |
| [`docs/14-verification.md`](../docs/14-verification.md) | 120–123 |
| [`docs/20-infinityfree-setup.md`](../docs/20-infinityfree-setup.md) | 131–134 |
| [`scripts/export-demo.php`](../scripts/export-demo.php) | 9 |
| [`scripts/install.php`](../scripts/install.php) | 22 |
| [`scripts/migrate.php`](../scripts/migrate.php) | 7–18 |
| [`scripts/package-infinityfree.py`](../scripts/package-infinityfree.py) | 70, 85–89 |
| [`tests/http_checks.py`](../tests/http_checks.py) | 27, 28–31, 33, 36 |
| [`tests/management-browser.cjs`](../tests/management-browser.cjs) | 13–29, 45 |
| [`tests/public-ids.php`](../tests/public-ids.php) | 1–45 |
| [`tests/run-management.sh`](../tests/run-management.sh) | 8 |
| `docs/22-transaction-filters-and-ids.md` | 1–57 |
