# 005 · Prefixed record keys and InfinityFree upgrade

## What changed

The PHP helper `new_key` generates a prefix and 32 uppercase hexadecimal digits from `random_bytes(16)`. The database uses case-sensitive ASCII CHAR(36) primary keys and matching foreign keys. The fresh InfinityFree SQL builder uses Python’s equivalent secure token generator for seed rows. Each primary key must be unique. PHP validates record types, checks roles and ownership, and continues to calculate stock and totals server-side. Randomness alone cannot grant or deny access.

| Record | Prefix | Record | Prefix |
| --- | --- | --- | --- |
| users | USR | categories | CAT |
| products | PRD | shifts | SHF |
| baskets | BSK | sales | SAL |
| sale_items | ITM | payments | PAY |
| returns | RET | stock_movements | MOV |
| settings | SET | login_attempts | LOG |

Product photos use their product's key. Presence and retired accounts reference the original user. Session hashes stay intact. Repeated actor IDs identify the same user. The independent lowercase `public_id` stays in place on every table, so existing public receipt URLs still resolve for authorized users. The unique auto-incrementing `sales.receipt_no` preserves the old sale number for MT receipts. Line positions preserve receipt order. Old products have an unknown creation time.

## Local stores

The project store was backed up and converted on 14 December 2026. Do not reinstall it. For a different legacy store, pause all writes, take a private full SQL export with binary data, verify the export and rehearse on a disposable copy. With the correct local configuration run `php scripts/migrate.php` from the root. Fresh installations use the latest installer or fresh schema. Legacy SQL migrations 001–004 are for older structures.

The PHP migration creates replacement tables, maps each original ID once, translates references including basket JSON, checks each copied row and counts inside a transaction, then swaps the tables together with RENAME TABLE. It removes replaced tables afterward. Session storage stays in place. DDL is separate from the copy transaction. Keep the external backup until acceptance. Allow space for a second copy and pause writes for the entire operation. After a timeout, check the schema and any k5_ or old5_ tables before proceeding. Never delete these by guesswork.

## Existing InfinityFree site

1. Schedule downtime. Have everyone finish or save work and close all POS tabs. Sign in as Admin on the old site and keep that browser session. Save an existing receipt URL and number, stock counts and a photo for comparison.
2. In phpMyAdmin select the store database. Use **Export → Quick → SQL → Go** and verify the downloaded file contains structure and data. Download a private copy of the current site including hidden files and hosting settings. Keep backups outside htdocs. Confirm migration 004 is complete with the query below. Expect 16. Rehearse on a separate copy with its own database configuration first.
3. Extract both upgrade ZIPs locally into separate directories. Use the domain's actual document root where index.php already sits. Upload only the contents of **marto-infinityfree-migration-005.zip** there, replacing api.php first and index.php second. Keep all existing includes and credentials. The temporary API returns 503.
4. In the same signed-in browser open /index.php. Check the backup box and click **Upgrade this database once**. Wait for **Upgrade complete**. If access is denied before starting, restore the two old files and sign in again. On any other failure stop and inspect the database and private log. Do not retry blindly.
5. Verify the SQL checks below. Then upload the contents of **marto-infinityfree-update.zip** into that same root. Merge folders, overwrite matching files, and replace index.php and api.php last. Keep private/config/hosting.php, access rules and other existing files. Do not upload a wrapper folder, fresh install SQL, full site ZIP, source archive or backups.
6. Hard refresh and sign in again. Compare saved counts, open the original receipt and download it. Test filters, a photo, held baskets, inventory and staff access before reopening. If recovery is necessary, keep writes paused and restore the matching pre-upgrade database and site together from verified backups. A database restore discards later changes.

~~~sql
SELECT COUNT(*) FROM information_schema.columns
WHERE table_schema=DATABASE() AND column_name='public_id';

-- After upgrade expect zero rows, then 19 constraints.
SELECT table_name,column_name,data_type FROM information_schema.columns
WHERE table_schema=DATABASE() AND (column_name='id' OR RIGHT(column_name,3)='_id')
AND data_type NOT IN ('char','varchar');
SELECT COUNT(*) FROM information_schema.key_column_usage
WHERE table_schema=DATABASE() AND referenced_table_name IS NOT NULL;

SELECT id,product_id,actor_id FROM stock_movements LIMIT 5;
SELECT receipt_no,id,public_id FROM sales ORDER BY receipt_no DESC LIMIT 5;
~~~

## Verification on 14 December 2026

Local MySQL tests on marto_test passed 146 regression checks, 41 management browser checks, 13 HTTP checks, 22 photo checks, 25 group browser checks and 14 staff checks. Coverage included checkout contention, rollback, refunds, invalid keys, duplicate rejection, transaction filters, receipt access and staff workflows. The fresh demo SQL and InfinityFree seed SQL imported locally. Populated legacy fixtures with binary photo data passed the CLI and embedded migration, including repeat detection. The temporary page denied an anonymous request and accepted a signed-in Admin using the old local bootstrap.

The local store matched its pre-upgrade backup before conversion. Afterward a comparison using stable public IDs to normalize relationships matched all 16 tables and 19 references, with zero numeric ID columns. No live InfinityFree changes were made. Hosted MariaDB, provider limits and real hosted sessions still need verification on a copy.

## Changed lines

Ranges use the updated source. Deleted lines refer to the prior file. Generated ZIPs have no line numbers. The rebuilt archives are marto-hosting.zip, marto-source-and-knowledge-base.zip, marto-infinityfree.zip and the two upgrade ZIPs above. Private backups and scratch files are excluded.

| File | Changed lines |
| --- | --- |
| [`README.md`](../README.md) | 2–4 |
| [`app/includes/actions.php`](../app/includes/actions.php) | 13, 17, 22, 39, 45, 50, 61, 64, 74–75, 87, 109, 116, 122, 129–131, 138–139, 148, 165, 171, 174 |
| [`app/includes/functions.php`](../app/includes/functions.php) | 38–49, 121–122, 161, 163–164, 191, 269 |
| [`app/includes/sales.php`](../app/includes/sales.php) | 4, 9, 13, 15–16, 21, 30, 41–43, 50, 61, 65, 75, 100, 107, 109–110, 134, 136, 142–143, 145, 178–179, 182–183, 187, 189, 196, 199, 205, 207, 211–213, 217, 220, 224–225, 227, 241–242, 246, 248 |
| [`app/includes/views.php`](../app/includes/views.php) | 126, 132, 148, 155, 165, 184, 199, 206, 229, 233–234 |
| [`app/public/assets/app.js`](../app/public/assets/app.js) | 35, 89, 205, 209, 214–215, 241, 254 |
| [`app/public/index.php`](../app/public/index.php) | 30 |
| [`app/public/product-photo.php`](../app/public/product-photo.php) | 6 |
| [`database/marto-v1-demo.sql`](../database/marto-v1-demo.sql) | 7, 17, 23–25, 41–42, 54–55, 67–71, 86–89, 103–104, 114–117, 131–133, 136–137, 146, 152, 170, 179, 188, 195–224 |
| [`database/schema.sql`](../database/schema.sql) | 5, 15, 21–23, 39–40, 52–53, 65–69, 84–87, 101–102, 112–115, 129–131, 134–135, 144, 150, 168, 177, 186 |
| [`deploy/infinityfree/upgrade-index.php`](../deploy/infinityfree/upgrade-index.php) | 1–29 |
| [`docs/02-system-requirements.md`](../docs/02-system-requirements.md) | 2–4 |
| [`docs/04-workflows-and-permissions.md`](../docs/04-workflows-and-permissions.md) | 2–4 |
| [`docs/06-database-design.md`](../docs/06-database-design.md) | 2–4 |
| [`docs/07-local-setup.md`](../docs/07-local-setup.md) | 2–4 |
| [`docs/08-testing-and-acceptance.md`](../docs/08-testing-and-acceptance.md) | 2–4 |
| [`docs/11-decisions-and-open-questions.md`](../docs/11-decisions-and-open-questions.md) | 2–4 |
| [`docs/13-version-one.md`](../docs/13-version-one.md) | 2–4 |
| [`docs/14-verification.md`](../docs/14-verification.md) | 2–4 |
| [`docs/20-infinityfree-setup.md`](../docs/20-infinityfree-setup.md) | 2–4 |
| [`docs/22-transaction-filters-and-ids.md`](../docs/22-transaction-filters-and-ids.md) | 2–4 |
| [`outputs/hosting-manifest.json`](../outputs/hosting-manifest.json) | 9–12, 15, 18, 20 |
| [`outputs/infinityfree-manifest.json`](../outputs/infinityfree-manifest.json) | 4, 6, 11, 14, 16, 18, 21 |
| [`outputs/marto-infinityfree-schema.sql`](../outputs/marto-infinityfree-schema.sql) | 1–201 |
| [`scripts/install.php`](../scripts/install.php) | 20–21, 23, 26–29 |
| [`scripts/migrate.php`](../scripts/migrate.php) | 19–21 |
| [`scripts/package-infinityfree.py`](../scripts/package-infinityfree.py) | 68–73, 89–91, 94–103 |
| [`scripts/prefixed-keys.php`](../scripts/prefixed-keys.php) | 1–99 |
| [`tests/concurrent-checkouts.php`](../tests/concurrent-checkouts.php) | 3 |
| [`tests/group_feedback.php`](../tests/group_feedback.php) | 8, 10–12, 22, 33 |
| [`tests/group_feedback_browser.cjs`](../tests/group_feedback_browser.cjs) | 24, 29, 66 |
| [`tests/group_feedback_http.py`](../tests/group_feedback_http.py) | 28–31, 33, 39–40, 45, 56–57, 59 |
| [`tests/import.php`](../tests/import.php) | 10 |
| [`tests/integration.php`](../tests/integration.php) | 9–14, 29, 31, 35–37, 45, 48, 51, 53–55, 57, 61, 64–67, 71–73 |
| [`tests/prefixed-keys.php`](../tests/prefixed-keys.php) | 1–25 |
| [`tests/product_photos_http.py`](../tests/product_photos_http.py) | 37 |
| [`tests/public-ids.php`](../tests/public-ids.php) | 36 |
| [`tests/reporting.php`](../tests/reporting.php) | 36 |
| [`tests/rollback-demo.php`](../tests/rollback-demo.php) | 5, 11, 15, 35, 45 |
| [`tests/run-management.sh`](../tests/run-management.sh) | 8 |
| [`tests/session_fixture.php`](../tests/session_fixture.php) | 7–8 |
| [`tests/transaction-checks.php`](../tests/transaction-checks.php) | 6, 8, 12, 15, 20, 22–23, 25 |
| [`tests/transaction-http.py`](../tests/transaction-http.py) | 28 |
| [`tests/transaction-support.php`](../tests/transaction-support.php) | 11, 16–17, 21, 25, 29–30 |
| `docs/23-prefixed-keys.md` | 1–104 |
