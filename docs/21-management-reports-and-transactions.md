# Management filters, sales reports and transaction integrity

Implemented and verified **6 December 2026**, Asia/Manila. Plain PHP/PDO, actual MySQL, vanilla JavaScript and the approved UI remain in use. No migration is required. No local store data was reset, no GitHub push occurred, and nothing was deployed.

## What changed in the interface

| Page | Dropdowns and behavior |
| --- | --- |
| Dashboard | Today, Yesterday, This week, Last week, This month, Last month, Custom dates; All payments, Cash, Online (GCash/Maya) |
| Products | Category and Active/Inactive status, combined with name/SKU search |
| Categories | Active/Inactive status |
| Inventory | Movement type: additions, deductions, sales, resalable returns, manual/opening stock. Applies to the latest 50 matching history rows, not the adjustment form or Running low panel |
| Team | Role and account status; existing presence/drawer refresh continues for displayed rows |
| Store settings | Unchanged |

Choose values, then **Apply filters**. **Reset** restores defaults. Filters are read-only GET parameters, work without JavaScript, survive refresh and use PHP allowlists. No results produces a clear empty state. Existing PHP Admin checks protect every management page.

Dashboard reports use the selected Philippine calendar dates. Weeks are Monday–Sunday; custom start/end dates are inclusive, with a maximum of 366 days. UTC queries use an inclusive start and exclusive next-day end. “The other day” can be selected with Yesterday or a one-day custom range. Preset periods ignore the custom fields until Custom dates is selected.

The report includes transaction count, sales after discounts, refunds recorded during the period, net activity and daily rows. **Net activity = sales after discounts minus refunds recorded in that period; it is not profit.** Refunds can relate to earlier sales, and refund-only days can have negative net activity. Days with no activity are omitted. Both GCash and Maya count as Online; the app still only records externally checked payments. The latest eight matching receipts retain the existing date dividers; report totals include all matching records, not just those eight.

## Code and schema review

Reviewed README, school requirements, system requirements, UI/workflows, technical/database guides, decisions, version-one and verification documents before edits. Reviewed routes, PHP handlers, PDO helpers, sessions, sales/returns, inventory, schema and existing tests.

All 16 tables use InnoDB. Money remains integer centavos. Unique sale basket/checkout tokens and one payment per sale reinforce idempotence. Foreign keys preserve history. Product stock is unsigned and bounded; returned quantity cannot exceed sold quantity. **These protections and most transaction boundaries already existed.** This update strengthens them and supplies more direct evidence rather than replacing working business logic.

| Operation | Atomic boundary and reason |
| --- | --- |
| Checkout | Existing `complete_sale()` transaction covers sale, items, product deductions, stock movements, payment and basket completion. Locks the operator, shift, basket and products before writing. Products are locked in ID order. Added guarded `stock_qty >= quantity` update and affected-row check as a second safeguard |
| Returns/refunds | Existing `return_item()` transaction locks operator/shift and sold item, validates remaining quantity, records refund, updates returned quantity and restores resalable stock with a movement. Any failure reverses all changes; damaged returns do not add stock |
| Inventory adjustments | Existing `adjust_stock()` transaction locks the product and commits its quantity together with the audit movement. A failed movement cannot leave an unexplained stock change. There is no bulk adjustment feature |
| Draft cancellation, hold/resume | Existing basket transactions retain version/owner checks; resume changes the old and target baskets together. Clear sale cancels only an unfinished draft. Completed-sale void/cancellation remains deferred; it is not silently implemented as deleting sales. Use the existing Admin return/refund workflow for sold goods |
| Catalog | Product details/photos already commit together; product deletion protects stock/history. Category deletion now locks the category and checks dependants inside a transaction, closing the check/delete race |
| Shifts and staff | Existing transactions serialize opening/closing and disabling/deleting staff, preserving drawers and historical references |
| Dashboard | A short read transaction gives the aggregate queries and recent receipts a consistent InnoDB snapshot under the selected MySQL repeatable-read isolation |

Category save, registration and store-settings save each have one database write and do not need multi-write transactions. Constraints still protect unique values and references. Login/session/presence housekeeping is separate from a financial transaction. No network payment operation occurs inside checkout.

## COMMIT and ROLLBACK code

`app/includes/functions.php` owns the shared boundary:

```php
$connection = db();
if ($connection->inTransaction()) {
    throw new LogicException('Nested transactions are not supported.');
}
$connection->beginTransaction();
try {
    $result = $operation();
    $connection->commit();
    return $result;
} catch (Throwable $error) {
    if ($connection->inTransaction()) $connection->rollBack();
    throw $error;
}
```

PDO `commit()` sends SQL **COMMIT**; `rollBack()` sends **ROLLBACK**. `query()` and `one()` use the same request-scoped `db()` PDO connection. The wrapper rejects accidental nesting instead of allowing an inner operation to commit outer work. Commit/rollback release row locks. PDO is nonpersistent and PHP releases it at request/process completion; do not close it midway because database-backed session shutdown may still use it. The existing database session handler releases its advisory lock in `close()`.

The checkout's guarded deduction, still inside that transaction:

```php
$deduction = query(
    'UPDATE products SET stock_qty=stock_qty-? WHERE id=? AND stock_qty>=?',
    [$p['qty'], $p['id'], $p['qty']]
);
if ($deduction->rowCount() !== 1) {
    throw new DomainException('Stock changed. Review the basket before paying.');
}
```

Operator locks serialize same-account submissions; product row locks serialize different operators competing for stock. A successful token retry returns its original receipt. Deadlocks or failed writes propagate through rollback and the safe error handler, never a partial commit. There is no automatic retry of an arbitrary new sale.

Errors are handled at the PHP request boundary. Expected validation errors use clear messages; technical exceptions get a random reference and safe metadata in private logs (`app/storage/logs/php.log` locally, configured private server logging when hosted). SQL text, passwords and request bodies are not logged. The API message now acknowledges uncertain responses: a connection can fail after COMMIT, so it tells the cashier to check Transactions and retry the same checkout rather than falsely promising nothing was saved.

## Demonstrate rollback to the professor

Use **marto_test only**, with no other test users active. The demo never selects `marto_v1`. MySQL must already be running and the configured test account must have access to `marto_test`, including ALTER for the temporary test constraint. No extra server privileges, trigger support or database reconfiguration is needed.

In the VS Code terminal, from this project folder:

```sh
cd "/Users/charles/Documents/ChatGPT/POS System (School Proj)"
MARTO_TEST_DATABASE=marto_test /Applications/XAMPP/xamppfiles/bin/php tests/reset.php
MARTO_TEST_DATABASE=marto_test /Applications/XAMPP/xamppfiles/bin/php tests/rollback-demo.php
```

**The reset command deletes only disposable `marto_test` tables.** On another computer substitute the installed PHP path. Never import real store data into this disposable database.

1. Show `transaction()` in `app/includes/functions.php`, then `complete_sale()` in `app/includes/sales.php`.
2. Run the commands. The demo creates its own test operator/product with stock **5** and a basket of **2** units.
3. A temporary payment CHECK constraint deliberately rejects the demo's cash tender. A test-only PDO statement observer measures stock immediately before that failing payment insert. No failure switch or observer is present in the website.
4. Observe: **stock inside the failing checkout = 3; stock after ROLLBACK = 5**. The script also compares sale, item, payment, return and stock-movement counts plus basket status/version/content before and after. All must match.
5. The constraint is removed in `finally`. Retrying succeeds: stock becomes **3**, and one payment/receipt is saved. Retrying the same token returns that receipt again.
6. Explain that a rollback may leave gaps in auto-increment receipt IDs; gaps do not mean partial sales remain. The test does not represent a real tender or online payment.

DDL (the temporary CHECK) is installed and removed **outside** the sale transaction because MySQL DDL implicitly commits. An interrupted test can leave a test constraint behind; rerun the guarded `tests/reset.php` to reset only the disposable database before another demonstration.

For a complete database rerun, including simultaneous requests:

```sh
PHP_BIN=/Applications/XAMPP/xamppfiles/bin/php sh tests/run-management.sh
```

This resets `marto_test`, runs the existing checkout/staff suites, rollback demonstration, refund/inventory failure checks, concurrent checkouts and report fixtures. Independent PHP processes each have their own PDO connection in the concurrency tests; the test deliberately holds the stock row until both are ready.

To review the UI with those fixtures, in another terminal:

```sh
MARTO_TEST_DATABASE=marto_test /Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8002 -t app/public
```

Use a separate/incognito browser at `http://127.0.0.1:8002/`, test email `report-admin@marto.test`, password `IsolatedReportTest!Only` (disposable test database only). Select Custom dates **2020-01-02 through 2020-01-03**, Online. Expect 2 transactions and ₱20 sales. Try the filters on each page and Reset. Stop this temporary test server with Ctrl+C when finished; keep the normal local server on 8000 separate. Cookies are shared across ports in the same browser profile, hence the separate profile recommendation.

Optional browser checks use Playwright/Chrome installed as test tools, not application dependencies:

```sh
MARTO_PLAYWRIGHT=/path/to/playwright-core MARTO_CHROME="/path/to/Chrome" node tests/management-browser.cjs
PHP_BIN=/Applications/XAMPP/xamppfiles/bin/php python3 tests/transaction-http.py
```

Run these after the database suite and before resetting fixtures. The HTTP test injects a payment failure, verifies safe responses/private logging and retry behavior, then checks Cashier denial on all five filtered management pages.

## Executed verification and limits

Passed **158 checks**: 45 existing database, 21 staff/shift, 8 rollback demo, 6 additional transaction, 9 concurrent-checkout, 25 report/filter, 31 browser and 13 HTTP checks. PHP syntax passed for 26 application/test files; JavaScript syntax passed. Chrome checks covered 1440px desktop and 390px mobile; screenshots were visually inspected. Table contents scroll within their containers on narrow screens. [Recorded output](management-transactions-verification-2026-12-06.txt).

These are focused school-project tests, not load testing or a proof against every outage. Live InfinityFree behavior, real payment transfers, completed-sale voids and exhaustive multi-register workloads remain outside this verification. Generated hosting ZIPs must still be configured and checked before deployment.

## Changed files

Application:

- `app/includes/functions.php` — shared transaction boundary, validated filter/date/report helpers.
- `app/includes/sales.php` — guarded inventory deduction.
- `app/includes/actions.php` — transactional category deletion.
- `app/includes/views.php` — management dropdowns, filtered queries, report display.
- `app/public/api.php` — truthful, safe uncertain-response message.
- `app/public/assets/style.css` — responsive filter layout.

New tests:

- `tests/transaction-support.php`
- `tests/rollback-demo.php`
- `tests/transaction-checks.php`
- `tests/checkout-worker.php`
- `tests/concurrent-checkouts.php`
- `tests/reporting.php`
- `tests/management-browser.cjs`
- `tests/transaction-http.py`
- `tests/run-management.sh`

Documentation: `README.md`, documents `02`, `03`, `04`, `05`, `08`, `11`, `13`, `14`, this document `21`, and `docs/management-transactions-verification-2026-12-06.txt`. Screenshot evidence: `docs/assets/management-report-desktop.png` and `management-report-mobile.png` (isolated test records).

Generated artifacts refreshed: `outputs/marto-hosting.zip`, `marto-source-and-knowledge-base.zip`, `hosting-manifest.json`, `marto-infinityfree.zip`, `marto-infinityfree-schema.sql`, `infinityfree-manifest.json`. Private backups and scratch output remain under `work/` and are excluded from packages. No schema, technology-stack, credential or production-data change was required.
