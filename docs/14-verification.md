# V1 verification record

> The 14 December 2026 verification covers 261 regression and workflow checks plus populated migrations and fresh imports. See the [005 upgrade guide](23-prefixed-keys.md).


> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

Executed **24 November 2026**, Asia/Manila, on macOS with PHP **8.2.4** and actual MySQL **9.5.0**. This record reports observed results, not teacher approval or production certification.

## Automated checks

- **44 database checks passed:** [complete output](database-test-results.txt), implemented in `tests/integration.php`.
- **33 HTTP checks passed:** [complete output](http-test-results.txt), implemented in `tests/http_checks.py`.
- **Fresh SQL import passed:** [output](import-test-results.txt). It restored 12 tables and 12 products, verified the hashed demo login, opened a shift and completed a cash checkout in the isolated test database.
- PHP syntax checks passed for application, installer and test PHP files. JavaScript syntax check passed.

The database suite resets only `marto_test`. The review database `marto_v1` is separate. The failure test temporarily adds a constraint rejecting payment inserts, verifies that the already-written sale/item/stock changes all roll back, and removes the constraint in `finally`.

## Documented case evidence

The inputs and assertions are executable in the linked test source. “Pass” below means the recorded assertion or observed browser result succeeded.

| Case | Steps / input | Expected and observed result | Evidence | Result |
| --- | --- | --- | --- | --- |
| V01 | Parse `12.05`, `-1`, `2.001` | 1205 centavos; negative and fractional-cent values rejected | DB 1–3 | Pass |
| V02 | Quantity `1.5` | Whole-number validation rejects it | DB 4 | Pass |
| V03 | Escape `<script>` | HTML metacharacters encoded | DB 5; HTTP 32 | Pass |
| V04 | Cashier requests administrator operation/page | Denied in PHP; management navigation hidden | DB 6; HTTP 3–10 | Pass |
| V05 | Mutation with wrong CSRF token | Rejected, HTTP 419 | DB 7; HTTP 11 | Pass |
| V06 | Register with forged Admin/active fields | Pending cashier created; hash verifies; no elevation | DB 8–9 | Pass |
| V07 | Repeat registration email | Duplicate rejected | DB 10 | Pass |
| V08 | SQL-like email string | No matching user or bypass | DB 11 | Pass |
| V09 | Create, read, rename category | Updated name stored | DB 12 | Pass |
| V10 | Create, read, update product price | 102 centavos stored | DB 13 | Pass |
| V11 | Delete unused product/category | Both physically removed; referenced category rejected | DB 14–15 | Pass |
| V12 | Deduct stock below zero, then add one | Invalid deduction rejected; addition stored | DB 16–17 | Pass |
| V13 | Delete product with history | Rejected, history preserved | DB 18 | Pass |
| V14 | Checkout without shift; open duplicate shift | Both invalid operations rejected | DB 19–20 | Pass |
| V15 | Underpay ₱35 item with ₱1; cashier submits discount | Both rejected | DB 21–22 | Pass |
| V16 | Force payment insert to fail midway | No sale saved or stock deducted | DB 23 | Pass |
| V17 | ₱35 item with ₱100 tender and forged client price | Server charges ₱35, change ₱65; stock minus one | DB 24–25; browser receipt #1 | Pass |
| V18 | Retry successful checkout token | Same receipt; no duplicate sale or stock deduction | DB 26 | Pass |
| V19 | ₱500 opening cash + ₱35 cash sale | Expected drawer ₱535, independent of tender | DB 27 | Pass |
| V20 | Hold and resume basket; another operator tries it | Basket restored for owner; other operator rejected | DB 28–29; browser hold #2 | Pass |
| V21 | Use stale basket version; change catalog price | Edit rejected; price review required | DB 30–31 | Pass |
| V22 | GCash without confirmation, then valid reference | First rejected; second recorded without cash increase | DB 32–33; browser receipt #2 | Pass |
| V23 | Read another operator's receipt/download | Concealed with 404 | DB 34; HTTP 12, 29 | Pass |
| V24 | Edit catalog and store after sale | Original receipt snapshots retained | DB 35 | Pass |
| V25 | Return resalable item; repeat token; damaged remainder | Resalable stock added once; damaged adds none | DB 36–37 | Pass |
| V26 | Partial refund of 3 items with ₱0.01 discount | Total refunds exactly ₱26.99 | DB 38 | Pass |
| V27 | Return more than sold; cashier return attempt | Rejected | DB 39–40 | Pass |
| V28 | Cash refund and shift close | Correct current-shift refund deduction; -₱5 variance saved | DB 41–42 | Pass |
| V29 | Deplete stock after adding basket | Checkout rejects insufficient stock | DB 43 | Pass |
| V30 | Download receipt PNG | Valid PNG bytes, attachment filename and ownership enforcement | HTTP 27–29; downloaded file visually inspected | Pass |
| V31 | Log in both roles; logout; anonymous API | Correct role/session behavior; logged-out API denied | HTTP 1–2, 13, 33 | Pass |
| V32 | Open all management/forms/history screens | HTTP 200 and correct app pages | HTTP 14–26 | Pass |
| V33 | Request private config by web path | 404, outside document root | HTTP 31 | Pass |
| V34 | Import clean SQL then perform checkout | Sample data and authenticated account hash restored; sale works | Import report | Pass |

## Browser evidence

- Logged in as Admin, opened a ₱500 shift, completed a ₱35 cash sale with ₱100 tender and ₱65 change.
- Held Piattos, resumed it and completed a ₱30 GCash sale with reference `DEMO-GCASH-0001` and external-payment confirmation.
- Reopened receipt #1 from transaction history after restarting local services. Its PHP-generated PNG downloaded to `marto-MT-000001.png`; the saved file was opened and visually checked. Download and close controls are adjacent in the receipt modal.
- The unfinished Lucky Me!/Summit basket survived page reload and the local service restart.
- Desktop review at **1440 × 1000** and narrow review at **390 × 844**. Page scroll width equaled viewport width at both tested sizes. On narrow screens checkout stacks below the catalog. Phone navigation scrolls horizontally within its own bar.
- F2 focused the product search field. Native dialog, search, payment and hold controls were exercised. This is not an exhaustive accessibility audit.
- phpMyAdmin cookie login succeeded and showed **MySQL Community Server 9.5.0**, TCP/IP, `marto_app@localhost`, PHP 8.2.4 and phpMyAdmin 5.2.1. Optional phpMyAdmin configuration storage remains uninstalled.

Screenshots: [desktop](assets/v1-desktop.jpg), [phone](assets/v1-mobile.jpg), [downloaded receipt](assets/v1-receipt.png).

## Fixed during verification

- Corrected a quoted SQL string in the team view caught by PHP lint.
- Prevented partial page output from appearing twice after rendering errors.
- Preserved password whitespace and enforced the hashing byte-length limit.
- Serialized cashier disable checks with shift opening to avoid disabling an account that just opened a shift.
- Replaced browser blob receipt export after the in-app browser failed to download it. PHP now streams the PNG directly, with role/ownership checks.
- Corrected the narrow header so a long store name truncates instead of wrapping across the header.
- Completed the interrupted phpMyAdmin connection configuration; protected original cache files were not needed or changed.

## Remaining scope and limits

Physical printing, real GCash/Maya transfers, Windows/Apache deployment, a separate PHP distribution, full offline network-disconnection testing, high-load multi-register races, exhaustive keyboard/screen-reader checks and instructor acceptance were **not** executed. There are no remote assets required by the POS source, but that code inspection is distinct from an actual disconnected-network test.

Split tender, completed-sale voids, cash-in/out and password recovery remain deferred. No automatic claim is made that all older T01–T43 cases passed. The manuscript, student/team metadata and final classroom presentation remain student work. PHP's built-in server is for local school review. Shared demo credentials have since been revoked; use the private local login file.

## Local startup recheck — 27 November 2026

Started existing project services on loopback ports 3310 (MySQL), 8000 (POS), and 8081 (phpMyAdmin). Ran the existing HTTP suite with the current private account passwords supplied in-process, without printing or recording them: **33/33 passed**. The phpMyAdmin login page returned HTTP 200. A PHP/PDO read confirmed database `marto_v1` on local MySQL 9.5.0, 12 products and 3 existing sales.

Row counts and SHA-256 snapshots for categories, products, shifts, baskets, sales, sale_items, payments, returns, stock_movements and settings matched before and after checks. No installer, migration, import, checkout or destructive database suite was run. Login sessions were exercised. Evidence: [local review output](local-review-2026-11-27.txt). Full offline-disconnection testing and a new authenticated phpMyAdmin browser test were not performed.

## Product photo update — 28 November 2026

Current results: 44 database regressions, 22 product-photo HTTP checks, 33 pre-cleanup review HTTP checks, and successful fresh 14-table SQL import. Post-cleanup logins for both preserved accounts returned empty catalogs, carts, holds and no active shifts. Chrome inspection on the isolated test server confirmed blank catalog picture areas and the admin file chooser/blank preview layout. Details and limits: [photo and cleanup guide](18-product-photos-and-cleanup.md).

## Group-testing revision — 1 December 2026

Passed on PHP 8.2.4, MySQL 9.5.0 and headless Google Chrome: 45 checkout/database checks, 21 staff/shift checks, 25 browser checks, 14 HTTP presence/access checks, 22 existing photo-upload checks and a fresh 16-table SQL import. Browser review covered 1440 × 1000 desktop and 390 × 844 narrow layout. A desktop product-card clipping issue was caught visually, fixed, and covered by an added bounds assertion. No JavaScript errors occurred in the completed browser workflow. [Detailed evidence and rerun instructions](19-group-testing-changes.md).

Local rollout verified unchanged hashes for all 12 business tables before/after migration and source update. Live Admin login, POS, product form, Inventory, Team, heartbeat and logout returned successfully. The test server was stopped; the local website remains available for group review. Private backup and snapshot paths are recorded in document 19.

## Date grouping and password controls — 5 December 2026

Passed 12 focused checks using the actual PHP view helpers and application CSS/JavaScript in an isolated Chrome fixture: distinct Manila dates across the 16:00 UTC day boundary; same-date rows grouped; receipt links retained; empty results; both passwords initially masked; independent reveal with unchanged text; accessible label/pressed state; Space hides; Enter toggles confirmation without submission; 390px page overflow check; mobile eye placement; no JavaScript errors. Desktop fixture screenshot visually inspected. PHP views and JavaScript syntax checks passed. Scratch fixture and checks are in `work/marto-date-password` under the Codex workspace, separate from the authoritative project.

Only views, CSS and JavaScript changed. The two existing transaction queries now order by created_at then ID descending. Existing role restrictions, receipt search, result limits and saved records are unchanged. No database writes, test reset or migration were required for the focused checks. These are targeted UI results, not a rerun of the full regression suite.

## InfinityFree preparation verification — 5 December 2026

29 local checks passed (7 config, 17 Apache HTTPS/privacy, 5 fresh SQL import/business checks). All 13 packaged PHP files passed syntax; all 22 ZIP files passed allowlist, size and credential-exclusion checks. All 12 local business tables remained unchanged. No live provider success is claimed. [Evidence](infinityfree-verification-2026-12-05.txt) and [setup guide](20-infinityfree-setup.md).

## Management reports and transactions — 6 December 2026

Passed 158 checks: 45 checkout/database regressions, 21 staff/shift checks, 8 rollback demo assertions, 6 additional transaction assertions, 9 concurrent-checkout assertions, 25 report/filter checks, 31 Chrome checks and 13 HTTP checks. All writes used marto_test. A test-only PDO observer measured stock 3 inside the failed checkout and 5 after rollback; sale/item/payment/movement counts and basket state matched their initial snapshot. Removing the temporary constraint allowed one successful sale, with duplicate retries returning the same receipt.

Independent PHP/PDO workers verified one winner for the last unit and one receipt/payment/deduction for concurrent identical submissions. Forced refund and adjustment failures rolled back all dependent writes. HTTP faults returned safe errors with matching private log references. Report tests cover Manila midnight boundaries, leap-month ranges, invalid dates, Cash/Online totals, refund-only days and filtered lists. Chrome covered five management pages at 390px, desktop reports, retained selections, Reset, empty states, Team refresh and no JS errors. Screenshots were visually inspected. PHP syntax passed for 26 app/test files; JavaScript syntax passed.

[Detailed evidence](management-transactions-verification-2026-12-06.txt), [implementation audit and manual demo](21-management-reports-and-transactions.md). These are focused tests, not production load testing or live hosting verification.

Read-only before/after hashes matched for all 13 local business/account/photo tables. The temporary test server was stopped after verification; the normal local website remains running.

## Transaction filters and public IDs · 14 December 2026

Passed 114 existing database checks, 14 identifier/filter checks, fresh SQL import and 41 browser checks. The corrected migration preserved all previous field values across 16 populated-schema tables in marto_test. [Details and limits](22-transaction-filters-and-ids.md).
