# Decisions and open questions

> The approved 005 design replaces numeric keys and retains independent public IDs. Only the receipt sequence remains numeric for display. See the [005 upgrade guide](23-prefixed-keys.md).


> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

Last updated: **24 November 2026**. Do not promote an assistant suggestion to a user-approved requirement without evidence. New explicit user choices supersede older proposals.

## Confirmed or externally required

| ID | Decision | Source/basis |
| --- | --- | --- |
| D01 | Web-based modern convenience-store POS for a school project | User brainstorming and prototype request |
| D02 | One store and one demonstration computer initially | Explicit user choice; future expansion is not current scope |
| D03 | Traditional, keyboard-friendly cashier layout | Explicit user choice |
| D04 | Cash plus a separate manually recorded online payment option | Explicit user choice; no gateway requested |
| D05 | Manual product registration, individually sold units; no scanner dependency | Explicit user choices |
| D06 | Simple direct stock additions/adjustments; no supplier module | Explicit user simplification |
| D07 | Admin/Cashier roles and basic cashier shifts | User accepted account/shift workflow |
| D08 | Only Admin sees the dashboard; reporting should be basic | Explicit user choice |
| D09 | Hold/resume and Admin-controlled discounts | Explicit user acceptance |
| D10 | Admin-only returns with resalable/damaged distinction | Explicit user choice |
| D11 | Viewable receipt modal from history with download beside close | Explicit user request |
| D12 | Persistent records and transaction consistency | User accepted recommendations 2 and 3 in the final brainstorming exchange |
| D13 | Quiet retro-futurist palette/layout | Prototype brief and subsequent “I like the design” feedback |
| D14 | Plain PHP, MySQL, basic HTML/CSS; no PHP framework | Instructor guide; user supplied it to establish stack requirements |
| D15 | Organize this folder as the project knowledge base | Current user request |
| D16 | Use standalone MySQL with phpMyAdmin for management | User requested this combination; PHP/web-server provisioning is still to be settled |

## Open decisions before or during implementation

| ID | Question | Current proposal / consequence |
| --- | --- | --- |
| O01 | Resolved: database and management tool | MySQL + phpMyAdmin selected (D16). Do not substitute bundled MariaDB. PHP/web-server setup remains under O12. |
| O02 | PDO or MySQLi? | PDO proposed; both allowed. Choose one consistently. |
| O03 | How much vanilla JavaScript is accepted? | Small enhancements for checkout/shortcuts/dialogs; PHP remains authoritative. Guide specifies HTML/CSS but does not explicitly rule on JS. |
| O04 | What registration workflow satisfies the school while keeping a staff POS controlled? | Proposed invite/admin-approved cashier registration. Do not let public registration grant Admin. Confirm a demonstrable school-compliant workflow. |
| O05 | What Delete behavior should be demonstrated? | Proposed actual deletion for unused products/categories, deactivation/restriction for referenced records. Clarify instructor expectations if relying on deactivation. |
| O06 | Is split payment included in version one? | Earlier assistant working scope included it, but prototype excludes it and direct user confirmation is unclear. Explicitly retain or defer. |
| O07 | What discounts are allowed and how are they authorized? | Admin authority confirmed; fixed/percentage amounts, limits, inline authorization and audit details not decided. |
| O08 | How detailed are shifts? | Opening/closing and variance accepted. Decide cash-in/out, Admin acting as cashier and post-close restrictions. |
| O09 | How should completed-sale voids work? | Discussed as Admin-only; exact reversal rules not finalized. Do not treat a clear-basket action as a completed-sale void. |
| O10 | Final receipt format? | Prototype PNG works; PDF was recommended earlier but not explicitly selected by the user. Keep preview/download/print behavior. |
| O11 | Held basket price and ownership policies? | Proposed revalidate on resume/checkout with visible price-change review; cashier owns baskets. |
| O12 | Which PHP/web-server setup and tested versions? | User prefers a MySQL/phpMyAdmin setup without requiring XAMPP. Standalone PHP and a local web server still need provisioning/testing. XAMPP PHP/Apache could technically connect to standalone MySQL, but that is not a required dependency. |
| O13 | Final brand/store details, team members, section and actual deadlines? | “marto.” and Barangay branch are demo labels; school dates are announced in class. |

Not all questions block the first phase. O02–O05 and the runtime setup in O12 materially affect the initial architecture/CRUD/authentication work. Later feature details can be settled before their modules begin.

## Superseded or deferred suggestions

- React/TypeScript/SQLite were earlier assistant proposals, never the finalized school stack. The supplied PHP/MySQL guide supersedes them.
- Supplier management, purchasing-unit conversion, expiry batches and advanced reports were simplified away or deferred.
- Multi-register/multi-branch systems, cloud synchronization and payment integrations remain outside scope.
- The prototype's role switch and temporary in-memory data were deliberate UI-demo choices, not final security/storage decisions.
- Product deactivation is a history-preservation recommendation, not an instructor-confirmed substitute for the Delete assessment.

## Change log

| Date | Change |
| --- | --- |
| 2026-11-24 | Static POS prototype delivered with mock workflows and private review link |
| 2026-11-24 | User approved visual direction and supplied WS101 guide; requirements reviewed |
| 2026-11-24 | Knowledge base created in current project folder; prototype and source PDF preserved |
| 2026-11-24 | XAMPP PHP and both database client installations identified; no service/database setup performed |

| 2026-11-24 | User selected MySQL + phpMyAdmin; runtime provisioning/testing remains pending. No software or services changed. |

For each later decision, record the user's answer, affected documents and any implementation/test changes. Keep previous rationale briefly when it explains a tradeoff.

## V1 implementation defaults under the user's build authorization

The user requested “Create the first version now” and later “Continue where you left off.” The following are implemented engineering defaults for review, **not newly invented instructor requirements or claims of individual user approval**.

| Earlier question | V1 treatment |
| --- | --- |
| O02 / O03 | PDO with native prepared statements; plain PHP views and vanilla JS for checkout, shortcuts and dialogs |
| O04 | Public registration creates pending cashier; admin approves; cannot self-select Admin |
| O05 | Real DELETE for unused product/category; referenced records restricted; deactivation preserves history |
| O06 / O09 | Split tender and completed-sale voids deferred; clear basket is not a void |
| O07 | Admin's own checkout can use a fixed peso discount, strictly below subtotal; per-line allocation saved |
| O08 | Both roles can open/close their own shift; cashier cannot close another; cash-in/out deferred |
| O10 | PHP-generated PNG download and printable HTML; download enforces receipt ownership |
| O11 | Owner-only holds; resume auto-holds nonempty current basket; no stock reservation; explicit price review |
| O12 | Actual isolated MySQL 9.5.0 on 3310; PHP 8.2.4 on 8000; phpMyAdmin 5.2.1 on 8081. Existing XAMPP PHP binary reused, no XAMPP services required |
| O13 | Brand remains sample “marto.”; team, section and class deadlines still open |

The original `POS System (School Proj)` folder remains the authoritative project home. A staging build under `Documents/Codex` was used because of workspace permissions; it is not a second active project to maintain.

## Hosting preparation decision — 24 November 2026

The user explicitly requested hosted configuration, replacement of shared passwords and protection of private files. Implemented defaults: Vercel Docker/FrankenPHP packaging, environment-based database credentials, verified TLS, MySQL sessions with idle/absolute expiry, disabled hosted registration by default and an app-only deployment archive. Local passwords using the old shared values are rotated into a private file; completed-sale data is preserved. This does not authorize a purchase or claim an actual deployment. Hosted database provider, Vercel account/plan and live smoke checks remain open.

## Local-use decision — 27 November 2026

The user explicitly chose the local option and requested work to start. Current direction: run the existing PHP/MySQL/phpMyAdmin setup on this computer, preserve all stored records, and defer Vercel and hosted database setup. No paid plan or new hosting account is needed. Existing deployment files stay as optional reference; password and private-file safeguards stay active.

Started the original folder's existing services and passed 33 non-destructive HTTP checks. See [Local quick start](17-local-quick-start.md) and [verification evidence](local-review-2026-11-27.txt). The original folder remains the authoritative working project. GitHub holds the previously uploaded source snapshot; this local session does not push updates or deploy anything. The GitHub Desktop clone excludes runtime secrets and database files by design.

## Product photos and sample cleanup — 28 November 2026

User explicitly requested manually uploaded Admin product photos, blank when absent, and confirmed “Sample products and test transactions; preserve accounts.” Implemented optional validated JPG/PNG uploads stored in MySQL, replacing generated art in the PHP catalog. The installed PHP GD does not support WebP; it is not offered. A private SQL/source backup precedes the one-time authorized cleanup. Removed sample catalog and test sales/payments/items/stock movements/baskets/shift; preserved both accounts, categories and store settings. This specific test-data cleanup does not authorize deleting future completed sales. The original mock prototype and private GitHub source snapshot were not republished.

## Group testing changes — 1 December 2026

User supplied 15 requested refinements. Implemented in three shared-code batches: checkout/navigation; catalog/inventory/photos; staff status/access. The detailed checklist and verification are in [document 19](19-group-testing-changes.md). Existing local MySQL and approved visual direction remain selected.

Implementation defaults: online means a valid authenticated browser heartbeat in the last 90 seconds, refreshed every 30 seconds; passive heartbeats do not keep idle authentication alive. Admin sees expected drawer cash rather than an unmeasured physical count. Deleting staff removes access and Team visibility while retaining any history-linked user row; unused accounts are physically deleted. No existing account was deleted during rollout. The logo navigates to POS without discarding stored work. No GitHub upload is part of this change request.

## Date dividers and password visibility — 5 December 2026

User requested separated dates in Recent transactions and a working password eye icon. Implemented shared date groups on Dashboard and Transactions, plus eye buttons on login and both registration password inputs. Date filtering is interpreted as the requested dividers; no extra date-picker workflow added. No schema change, stored-data modification or GitHub push.

## InfinityFree preparation — 5 December 2026

User requested an upload package after asking what to upload. Prepared a separate generated artifact using htdocs plus web-denied private folders. The local app and Vercel profile are unchanged. Provider documentation says its internal database link has no TLS: the artifact requires explicit acknowledgement and restricts that exception to provider SQL hosts. Actual engine may be MariaDB; allow_mariadb defaults false pending the school/project decision. No external credentials, account changes, upload or deployment occurred. Local school operation remains actual MySQL. See document 20 for remaining live checks.

## Management reports and transactions — 6 December 2026

User explicitly requested management type dropdowns (except Store settings), date-selectable dashboard sales reports, review before editing, and COMMIT/ROLLBACK with failure/concurrency tests. Implemented minimal PHP/PDO changes after the required review. Engineering defaults: payment Cash/Online, product category/status, category status, movement type and Team role/account status; Monday-start weeks, inclusive custom dates capped at 366 days, latest eight matching receipts but all matching records in report totals. Existing transaction boundaries were retained and strengthened, not replaced. Completed-sale void rules remain undecided/deferred; draft clear and existing returns are audited. No live-store reset, schema migration, dependency or deployment change. [Detailed record](21-management-reports-and-transactions.md).

## Transaction filters and public IDs · 14 December 2026

The user requested unique identifiers and Transactions filters. The implementation adds random public IDs alongside the existing numeric keys to preserve history. Receipt URLs now require those IDs. Other internal references and human-readable MT numbers retain existing formats.
