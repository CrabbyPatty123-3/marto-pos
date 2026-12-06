# Technical plan

> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

Status: school-mandated technologies are **required**; architecture and file layout below are **proposed**. This file is a design guide, not implemented application code.

## Simple local architecture

```mermaid
flowchart LR
    Browser[Browser: HTML and CSS] --> PHP[Local plain PHP application]
    PHP --> DB[(Local MySQL database)]
    PHP --> Logs[Protected error log]
    PHP --> Export[Receipt or report download]
```

One computer runs the browser, PHP/web service and database. No internet is needed for the core local workflow once all assets and dependencies are present. PHP and MySQL still need to be running. Public hosting and multi-device offline synchronization are outside this project phase.

## Technology choices

| Item | Status |
| --- | --- |
| Plain PHP | Required; no PHP framework |
| MySQL | Required by guide and selected by user; use standalone MySQL, not bundled MariaDB |
| phpMyAdmin | Selected database management interface; runs on PHP with a web server |
| HTML/CSS | Required; preserve approved visual design |
| PDO with pdo_mysql | Proposed over MySQLi; both are allowed |
| Small vanilla JavaScript enhancements | Proposed for search, quantity changes, dialogs and shortcuts; guide does not explicitly address JS |
| PHP-rendered pages and forms | Proposed baseline, keeps coursework visible and understandable |
| Exact PHP/database versions | Open; record a tested combination, not just whatever is installed |
| CSRF tokens and duplicate-submit protection | Recommended engineering controls beyond the guide's named minimum |

No React, Node application backend, SQLite, hosted application database, ORM or build pipeline is needed. Node is used only by the preserved UI prototype's optional local server.

## Proposed source organization

```text
app/
├── public/                 # Only directory intended to be served
│   ├── index.php
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   ├── pos.php
│   ├── products/
│   ├── categories/
│   ├── sales/
│   ├── inventory/
│   ├── shifts/
│   ├── admin/
│   └── assets/             # CSS, local JS, permitted local fonts/images
├── config/
│   ├── database.example.php
│   └── database.php        # Local credentials; excluded from shared package
├── includes/
│   ├── functions.php
│   ├── auth.php
│   ├── header.php
│   └── footer.php
└── storage/
    ├── logs/
    └── uploads/            # Only if uploads are chosen
database/
├── schema.sql
└── project.sql             # Submission export with sample data
tests/
```

This layout adapts the instructor's suggested structure, which the guide explicitly allows. If using an Apache alias/virtual host, serve `app/public` rather than the entire project root. Otherwise, explicitly protect config, logs, source documents and storage. Do not expose the knowledge base or SQL exports as public application files.

## Database and request rules

- Centralize connection creation and credentials.
- Use prepared statements and bind values. Allowlist any dynamic sort column; identifiers cannot be safely treated as arbitrary bound values.
- Use GET for views/search and POST for mutations. A product ID in a URL is never proof of permission.
- Validate all forms in PHP and redisplay valid entries after errors.
- Escape HTML output with `htmlspecialchars()`; do not confuse output escaping with SQL protection.
- Never accept a browser-supplied product price, role, refund total or stock quantity as authoritative.
- Use exact money representation. Proposed DB type: DECIMAL(12,2); use integer centavos in calculations and careful conversion at boundaries. Avoid floating-point currency arithmetic.
- Choose and document a consistent timestamp convention. Proposed: UTC storage and Asia/Manila presentation; test around midnight.

## Atomic sale proposal

1. Validate request/session/CSRF and a unique checkout token.
2. Begin a database transaction using transactional tables.
3. Lock or otherwise atomically validate the affected product stock rows in a consistent order.
4. Read current prices/status and validate quantities and payment amounts.
5. Insert sale, original-value item snapshots and payment rows.
6. Apply stock deductions and stock movement records.
7. Mark the held basket consumed when applicable; store the completed token.
8. Commit, then respond with the saved receipt identifier.
9. On error, roll back and log a technical detail without leaking it to the user.

Disabling the checkout button alone does not prevent duplicate submissions. Database constraints and retry-safe server behavior must preserve a single sale.

## Authentication and authorization

Use `password_hash()` and `password_verify()`. Regenerate the session ID after login; destroy session data and the session cookie at logout. Protect every restricted page and action. Recheck access to records, not only modules. Registration must never accept an arbitrary Admin role from browser input.

Use HttpOnly session cookies; set SameSite appropriately and use Secure when serving HTTPS. Do not pretend a Secure cookie will work over local plain HTTP. A separate preference/remembered-username cookie can demonstrate cookies without storing a password or authentication secret.

Proposed helpers include `escapeHtml`, `validateProduct`, `parseMoney`, `formatPeso`, `calculateSaleTotal` and `findProductById`, with meaningful parameters and return values. Authentication guards can be additional functions. Keep the five-function requirement visible in the manuscript without creating artificial functions just to reach a count.

## File handling and errors

Logging already demonstrates file handling. Do not add image uploads only to satisfy a requirement already covered. If uploads are chosen, limit size and supported content, validate actual type, use generated filenames and prevent executable content from being served.

Log diagnostic details securely. Show friendly messages for missing records, duplicates, invalid input, unavailable database and failed uploads. Never log passwords or full sensitive request payloads.

## Proposed verification before selecting the environment

Test the installed PHP's database driver against the chosen database: connect, create a disposable test table, run a prepared query, commit/rollback and verify Unicode/centavo handling. These writes are a future setup task; this knowledge-base pass only checked installed executable versions and modules.

## Management reports and transactions — 6 December 2026

Current PHP uses one request-scoped nonpersistent PDO connection, native prepared statements, integer centavos and 16 InnoDB tables. The shared transaction wrapper begins, commits on success and rolls back on Throwable; accidental nesting is rejected. Checkout/returns/stock/photo changes, basket transitions, shifts and staff lifecycle already use it. Category deletion now also locks/checks/deletes atomically. Checkout adds a guarded stock deduction.

Dashboard uses allowlisted GET filters and a short read transaction for a consistent report snapshot. UTC bounds represent Manila calendar dates. PDO is released by PHP when the request ends, after session shutdown; commit/rollback release row locks. Safe logging remains at request boundaries, and the checkout API does not claim rollback after an uncertain post-commit response. See [the full implementation audit](21-management-reports-and-transactions.md).
