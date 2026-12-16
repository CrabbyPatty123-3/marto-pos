# Testing and acceptance

> Run tests/run-management.sh against marto_test and check prefixed keys, duplicate rejection and all 19 relationships. Compare a populated copy before and after migration. See the [005 upgrade guide](23-prefixed-keys.md).


> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

The school requires **at least 15 documented test cases** covering ordinary use, invalid input and security. The following cases are a planned checklist, not passing results. Record execution using the [test-log template](templates/test-log.md).

## Current verified work

The preserved UI prototype previously passed four automated model tests: exact centavo totals, invalid/insufficient cash and empty basket rejection, stock revalidation, and required online reference/confirmation. Browser checks covered cash sale/₱1 change, receipt PNG download, search-and-add, hold/resume, online mock completion, dashboard visibility by preview role, reset and desktop/narrow layout.

These are **prototype-only** checks. They do not verify PHP, MySQL, authentication, durable storage, concurrency, authorization or a final application's security. The original frontend remains unchanged in the preserved copy.

## Final-app test catalogue

Default status for every case: **Not run**. Conditional features are marked accordingly. Use only disposable project sample data.

| ID | Scenario and input/action | Expected result |
| --- | --- | --- |
| T01 | Correct Admin login | Authenticated session and Admin navigation |
| T02 | Correct Cashier login | POS access; no dashboard link |
| T03 | Wrong password or unknown account | Friendly failure; no authenticated session |
| T04 | Registration with valid input under agreed policy | Correctly restricted account created; hashed password |
| T05 | Duplicate username/email | Clear error; no duplicate account |
| T06 | Logout, then revisit a protected page | Access denied/redirected; session invalidated |
| T07 | Cashier requests Admin page by direct URL | Blocked by PHP |
| T08 | Cashier posts directly to a product/stock Admin action | Blocked; no database change |
| T09 | Cashier requests another cashier's receipt/download | Blocked by record ownership check |
| T10 | Valid product create/read/update | Saved database values shown correctly |
| T11 | Valid category create/read/update | Changes persist and related product views reflect them |
| T12 | Confirm deletion of unused product and unused category | Each removed; lists updated; demonstrates Delete on two tables |
| T13 | Cancel deletion | Record remains unchanged |
| T14 | Attempt to delete referenced product/category | History preserved; clear restriction/deactivation path |
| T15 | Empty required fields, excessive lengths, invalid email/date | Field errors; valid values preserved |
| T16 | Negative price/stock, fractional unit quantity or invalid money | Server rejects invalid input |
| T17 | Duplicate SKU | Clear error; original product unchanged |
| T18 | Name/SKU/category search, no results and missing record ID | Correct result list or helpful empty/not-found state |
| T19 | SQL-looking text in login/search | Treated as data; no bypass or raw database error |
| T20 | HTML/script-looking product name | Displayed safely; no script execution |
| T21 | Missing/invalid CSRF token on a mutation | Rejected without changing data; proposed extra control |
| T22 | ₱99 basket, ₱100 tender | One sale; ₱1 change; exact stock deductions |
| T23 | ₱99 basket, ₱98 tender or empty basket | Checkout rejected |
| T24 | Online sale with required details | Recorded as online; no cash drawer increase; no claim of external verification |
| T25 | Duplicate checkout request/repeated click/retry | One sale and one set of stock deductions |
| T26 | Stock becomes insufficient after basket selection | Checkout rejected; no negative stock |
| T27 | Simulated database failure during checkout | Sale/payment/stock changes all rolled back; friendly error and log |
| T28 | Hold basket, serve another, resume; then refresh/reopen | Baskets retained without silent replacement or stock reservation |
| T29 | Change product name/price after completed sale | Original receipt remains unchanged |
| T30 | Receipt after sale and from history; download and print | Same transaction details; readable usable file/print view |
| T31 | Stock addition/deduction with reason | Quantity and corresponding movement agree |
| T32 | Admin returns resalable item | Refund recorded and stock restored exactly once |
| T33 | Admin returns damaged item | Refund recorded without increasing sellable stock |
| T34 | Return more than sold or repeat already refunded quantity | Rejected with no extra refund/stock movement |
| T35 | Open/close shift with known cash/online transactions | Expected cash and count difference reconcile |
| T36 | Disable internet and use the local app | Core login/catalog/checkout/receipt works while local services run |
| T37 | Restart browser and reopen app | Completed sales/catalog persist; no demo reset behavior |
| T38 | Import SQL on clean documented environment | App runs with sample data and test accounts |
| T39 | Tab through checkout/dialogs; long catalog/cart; 1440px and 390px widths | Controls reachable, focus visible, no accidental shortcuts or page overflow |
| T40 | Database unavailable, duplicate data or failed chosen file operation | Friendly error; protected diagnostic log |
| T41 | Discount applied without Admin authority | Rejected; approved discount produces auditable expected amount; conditional |
| T42 | Split tender with insufficient/exact/excess cash | Applied amounts reconcile and only cash produces change; conditional |
| T43 | Full-sale void requested by Cashier/Admin | Cashier blocked; authorized reversal preserves history and does not double-reverse; conditional |

## Acceptance gates

### School-complete

Every R01–R23 requirement has a specific implemented file/screen and evidence; all required cases have real outcomes; at least 15 logged tests cover normal, invalid and security paths. SQL export and fresh setup have been tested. Manuscript and README describe the delivered implementation accurately.

### POS-complete

Confirmed scoped workflows operate together. Checkout cannot save partially, oversell or duplicate a sale. Role checks cover pages and actions. Receipt snapshots survive product changes. Durable data survives refresh/reopen. Returns and shifts reconcile under the agreed policies.

### Demo-ready

Start from documented sample data. Both roles work. Required services start using the written setup. Internet can be disabled without breaking core operation. No debug stack traces or real secrets appear. The student can explain the code and repeat the demo without assistance.

## Useful test evidence

Record date, environment/versions, build identifier, starting fixture, steps, expected result, actual result, pass/fail and evidence location. A screenshot may show UI output; inspect database results where persistence, rollback or permissions are the claim. Keep a bug list with reproduction steps and retest results. Do not use invented pass counts in the manuscript.

## Product-photo and cleanup verification — 28 November 2026

Executed 22 upload HTTP checks on isolated marto_test, 44 existing database regressions, a fresh 14-table SQL import, and 33 existing review HTTP checks before cleanup. See [current photo/cleanup record](18-product-photos-and-cleanup.md) for evidence and post-cleanup checks. The old HTTP suite assumes sample receipt #1 and is not a clean-store smoke test; do not reimport samples into marto_v1 merely to satisfy that fixture.

## Group-testing revision — 1 December 2026

Executed: 45 checkout/database regressions; 21 staff/shift database checks; 25 browser checks; 14 HTTP session/access checks; 22 photo-upload HTTP checks; fresh 16-table SQL import with a cash checkout. All used `marto_test`, not live store records. See [document 19](19-group-testing-changes.md) for commands, per-request coverage, visual evidence and limitations. Existing earlier counts remain dated milestone evidence.

## Focused UI verification — 5 December 2026

Twelve rendered-view/browser checks passed for transaction date dividers and password visibility; PHP/JavaScript syntax passed. See [verification details](14-verification.md#date-grouping-and-password-controls--5-december-2026). This targeted pass did not rerun unrelated checkout or database suites.

## InfinityFree package checks — 5 December 2026

Passed 7 config, 17 temporary Apache/HTTPS and 5 isolated fresh-import checks, plus all packaged PHP syntax and archive/credential scans. These are local preparation checks, not a live provider acceptance result. Read [document 20](20-infinityfree-setup.md) and [evidence](infinityfree-verification-2026-12-05.txt).

## Management reports and transactions — 6 December 2026

Passed 158 focused checks, including concurrent independent PDO checkout requests, a measured stock deduction followed by rollback, refund/adjustment failures, report boundaries/payment totals, management dropdowns and Admin-only access. The professor demo is `tests/rollback-demo.php`; `tests/run-management.sh` resets marto_test and runs database coverage. Optional browser/HTTP tests require the isolated server. [Commands, limits and evidence](21-management-reports-and-transactions.md).

## Transaction filters and public IDs · 14 December 2026

Run tests/run-management.sh only in the disposable environment. It now includes tests/public-ids.php. Check receipt lookup, PNG download, returns, cashier isolation and Manila midnight. See [results](22-transaction-filters-and-ids.md).
