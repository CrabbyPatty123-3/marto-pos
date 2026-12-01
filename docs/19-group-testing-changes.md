# Group testing changes — 1 December 2026

The user's 15 changes were grouped by shared code to keep the implementation small. This updates the existing plain PHP/MySQL application. The original mock prototype is unchanged.

## Delivered checklist

| Request | Result |
| --- | --- |
| Cash Enter and accidental-click protection | Enter in cash or Complete sale opens total/payment/change confirmation. Confirm sale is focused for a separate Enter. Esc cancels; held/repeated Enter is ignored. |
| Selling price placeholder | Add product starts empty with 0.00 placeholder. Edit retains saved price and errors retain submitted input. |
| Click logo to restart at POS | Logo links to POS; saved basket/shift remain intact. |
| Staff sees stock number | Numeric stock appears on each card, with an accessible units-in-stock label. No inventory-edit access is granted. |
| Products only with open shift | PHP returns an empty catalog while closed and rejects direct add/resume requests. Central Open shift button leads to opening cash. |
| Low stock on POS | Low stock shown when positive stock is at or below threshold. Zero shows Sold out. |
| Click Running low to restock | Admin-only popup collects quantity and reason and submits the existing validated stock action. |
| Remove function-key shortcuts | F2/F4/F6/F8 actions and hints removed. Slash, search Enter and Esc remain. |
| Accurate staff online status | Separate per-session heartbeat every 30 seconds, offline after 90 seconds without a valid heartbeat; logout clears its session. |
| Admin sees staff drawer | Team shows Open/Closed and expected cash. This is not a hardware-drawer sensor or physical count. |
| Disabled login message | Correct password on a disabled account shows “Account Disabled.” Wrong passwords retain a generic failure. |
| Delete staff | Confirmation and Admin/CSRF checks. Unused staff deleted; history-linked staff retired, disabled and removed from Team. Open shifts and Admin accounts protected. |
| Scale product photo | Contained, padded image in preview and catalog; no cropping/stretching. Blank remains blank without photo. |
| Smaller white card section | Compact details, taller image area, dynamic height for names; desktop clipping regression covered. |
| Remove plus icon | Whole card remains the add-to-cart control. Plus icon removed. |

## Data and migration

Migration 003 adds `user_presence` and `retired_users`. The schema and safe school SQL export now contain 16 tables. Existing users, passwords, products, photos, baskets, shifts, sales, refunds and stock are preserved during rollout. A private pre-update SQL/source backup is stored under `work/private/before-group-feedback-2026-12-01/` and excluded from sharing.

A history-linked deleted account retains its name/email in the database for audit joins; its password is replaced and sign-in disabled. Its email cannot be reused while that historical record remains. Deletion is not an audit-data erasure feature. New test fixtures exist only in marto_test.

Online status is a bounded approximation of browser presence, not proof that a person is at the keyboard. Online expires after 90 seconds without a heartbeat. With the admin view refreshing every 30 seconds, a closed browser may take about two minutes to be displayed as Offline. Passive polling does not extend the 30-minute idle or eight-hour absolute authentication limit. Browser sleep/throttling or network loss may show Offline. Failed Team refresh displays Unknown/Unavailable instead of stale values.

## Executed checks

Environment: macOS, PHP 8.2.4, actual MySQL 9.5.0, headless installed Google Chrome. Every destructive fixture uses the explicitly restricted marto_test database.

| Suite | Result |
| --- | --- |
| tests/integration.php via tests/run.sh | 45 passed, including rollback, duplicate checkout, shifts, prices, stock, returns and permissions |
| tests/group_feedback.php after integration | 21 passed: shift-gated catalog/add/resume, drawer visibility, deletion protection, physical removal vs retirement, unchanged history and receipt snapshots |
| tests/group_feedback_browser.cjs on fresh fixture | 25 passed: real clicks/keyboard, payment review/confirm/cancel, removed F-keys, shift gate, stock popup, price placeholder, photo preview/card bounds, role visibility, presence, drawer closing, disabled message, mobile width, zero JS errors |
| tests/group_feedback_http.py after browser suite | 14 passed: two sessions, logout, simulated heartbeat age >90 seconds, recovery, CSRF, cashier denial, confirmed staff deletion and existing-session revocation |
| tests/product_photos_http.py on fresh fixture | 22 passed: upload/replace/remove, PNG/JPEG reencoding, invalid image/dimension/size/MIME rejection, CSRF and role checks |
| tests/import.php | Fresh 16-table export import, 12 seed products, disabled exported accounts, test-only activation and cash checkout passed |
| Syntax | PHP and JavaScript checks passed |

The first browser pass exposed desktop cards clipping their details. Corrected flex sizing and minimum grid-row height, then reran the browser suite with an explicit assertion that every detail area stays within its card. Final desktop and photo screenshots were visually inspected. Narrow layout was checked at 390 × 844 with no page-wide overflow; desktop at 1440 × 1000.

![Desktop test fixture](assets/group-feedback-desktop.png)
![Contained portrait test photo](assets/group-feedback-photo.png)

These pictures contain disposable sample data, not the user's real store records.

## Rerun in isolation

1. Use a separate MySQL `marto_test` database. Keep the actual local store as `marto_v1`.
2. Run `sh tests/run.sh` (PHP_BIN can select PHP), then `MARTO_TEST_DATABASE=marto_test php tests/group_feedback.php`.
3. Reset only the test fixture: `MARTO_TEST_DATABASE=marto_test php tests/reset.php`. Start a separate PHP server from this project with `MARTO_TEST_DATABASE=marto_test php -S 127.0.0.1:8002 -t app/public`.
4. Run the optional browser suite with Node and Playwright available: `node tests/group_feedback_browser.cjs`. `MARTO_PLAYWRIGHT` may point to an existing Playwright module and `MARTO_CHROME` to an installed Chrome executable. These are test tools, not application dependencies. The test creates its own synthetic portrait PNG in memory and screenshots under work/.
5. Run `python3 tests/group_feedback_http.py` immediately after the browser suite. Set PHP_BIN if needed. It intentionally deletes only isolated test accounts.
6. Reset marto_test again before the existing photo suite. It opens an Admin test shift if needed. Never run the old review HTTP script against an empty real store merely to satisfy its receipt #1 fixture.

The SQL exporter accepts only a clean seeded marto_test fixture. Do not export real accounts or store data for a school submission. For an existing installation, back up and run `php scripts/migrate.php`; do not reinstall/import samples over existing records.

Limits: tests are local Chrome checks, not exhaustive accessibility, Windows/Apache, physical cash drawer, real payment gateway or public-hosting verification. The website remains the existing local app; no public deployment or GitHub push was requested for this revision.

## Applied local verification

Migration 003 and all 33 changed source/document/test files were applied to the authoritative project folder. SHA-256 snapshots of all 12 business tables matched before and after rollout, including users/password hashes, product photos and transactions. The private backup includes SQL, previous changed source files and before/after snapshots. The updated live app passed admin sign-in, POS, product form, Inventory, Team, authenticated heartbeat and logout checks without submitting any sale or stock change. The isolated test server on port 8002 was stopped; the user website remains running on port 8000.
