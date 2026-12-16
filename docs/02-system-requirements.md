# System requirements

> Require prefixed random primary and foreign keys, independent public IDs and stable MT receipt numbers. See the [005 upgrade guide](23-prefixed-keys.md).


> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

Source basis: user choices in the POS brainstorming conversation, the approved prototype request, and [school requirements](01-school-project-guide.md). Detailed uncertain choices are tracked in [the decision log](11-decisions-and-open-questions.md).

## Product definition

**marto.** is the prototype's working name, not a confirmed final brand. Build a web-based POS for one modern Filipino convenience store on one demonstration computer. Cashiers need fast keyboard-friendly checkout. The administrator manages the catalog, inventory, accounts and a basic dashboard.

Keep features simple and demonstrably correct. Normal operations should work without internet when the local PHP service and database are running. This does not mean the browser operates after those services stop. Future multi-register support is a possibility, not a present deliverable.

## Functional scope

| ID | Requirement | Basis and intended scope |
| --- | --- | --- |
| POS-01 | Search products by name or SKU; category filtering | Confirmed checkout/search direction; filters implemented in prototype |
| POS-02 | Add/remove items and adjust positive integer quantities | Confirmed; individually sold units |
| POS-03 | Calculate subtotal, total, cash tender and change | Confirmed; Philippine peso display |
| POS-04 | Separate Cash and Online payment choices | Confirmed; online amounts recorded manually, no payment API |
| POS-05 | Hold/resume a basket while serving another customer | Confirmed; durable behavior belongs to final app, unlike prototype |
| POS-06 | Save sale, payment and stock deduction together | User accepted transaction consistency in the prior conversation |
| POS-07 | Receipt modal after checkout and from history; working download beside close | Explicit user preference; print supported; final download format open |
| POS-08 | Transaction history scoped by role | Prior agreed workflow: cashier own sales, admin all sales |
| CAT-01 | Manual product registration and management | Explicit user choice; hardware barcode scanner not required |
| CAT-02 | Product/category CRUD with search, validation and deletion confirmation | School requirement mapped to two modules; exact deletion rules proposed |
| INV-01 | Admin directly adds/deducts individual-unit stock | Explicit simplification; no supplier receiving workflow |
| INV-02 | Reasoned stock movements and basic low-stock information | Working scope from simplified inventory discussion |
| AUTH-01 | Login/logout and server-enforced Admin/Cashier permissions | User roles plus mandatory school requirement |
| AUTH-02 | Demonstrable registration flow | Mandatory school requirement; staff registration policy unresolved |
| ADMIN-01 | Basic dashboard available only to Admin | Explicit user choice; sales total, count and recent transactions |
| SHIFT-01 | Opening cash, closing count and difference | User accepted basic cashier shifts; cash-in/out detail needs confirmation |
| RETURN-01 | Admin-only returns/refunds with resalable/damaged selection | Explicit user choice; resalable restores stock, damaged does not |
| DISC-01 | Discounts controlled by Admin | Explicit user choice; discount type, limits and authorization mechanism unresolved |
| SET-01 | Store/receipt information and cashier account management | Working scope from prior discussion; keep minimal |

**Previously discussed but not implemented in the prototype:** split cash/online payments, completed-sale voids, cash-in/out tracking and detailed discount handling. Preserve these as review items rather than silently including or dropping them. See the decision log before scoping the implementation phases.

## Quality requirements

| ID | Requirement and acceptance |
| --- | --- |
| Q-01 | Persistent database records survive page refresh and browser restart |
| Q-02 | A failed checkout leaves no partial sale, payment or stock deduction |
| Q-03 | Duplicate submission cannot charge or deduct stock twice |
| Q-04 | PHP validates inputs and permissions; browser checks improve usability only |
| Q-05 | Completed receipts retain original names, quantities, prices and payment details |
| Q-06 | Desktop checkout stays accessible while the catalog/cart scroll; narrow screens remain usable |
| Q-07 | All core controls can be reached by keyboard and have visible focus and useful labels |
| Q-08 | Local operation has no required remote fonts, images, APIs or CDN assets |
| Q-09 | Code is understandable enough for the student to explain, debug and modify during a presentation |
| Q-10 | Errors are clear to users; sensitive technical details go to protected logs |

## Product data

Use editable sample Filipino convenience-store goods and illustrative peso prices. The concept covers packaged goods, drinks, chilled goods, household items and individually sold fresh goods. Tobacco was mentioned as a possible category in brainstorming; no additional category-specific workflow has been designed or approved. Avoid adding unsupported specialist features to demonstrate categories.

The current prototype has 12 sample products and starts with 1 Coca-Cola at ₱35, 1 Piattos at ₱30 and 2 Lucky Me! packs at ₱17: total **₱99**. These are sample prices, not current market quotations.

Proposed product fields: name, unique SKU, category, unit label, selling price, optional cost price, stock quantity, low-stock threshold, active status and optional manually entered barcode. Decide whether an image upload is worth the scope; logs already provide file handling evidence.

## Explicitly outside the initial project

- Multi-branch management and multi-register synchronization.
- Supplier management, purchase orders, purchasing unit conversions and expiry batches.
- Payment gateway integration, bank transfers initiated by the application or payment QR generation.
- Complex promotions, accounting, advanced analytics and public customer receipt links.
- Barcode hardware as a demonstration dependency.
- Claims of commercial readiness or official invoice compliance.

Do not expand scope solely to resemble a commercial POS. Finish the instructor checklist and confirmed core workflows first.

## Hosted testing preparation (deferred as of 27 November 2026)

HOST-01: Publish only runtime application files; keep the knowledge base, database exports, maintenance scripts and credentials outside the website deployment.

HOST-02: No active shared demo passwords; private initial admin credentials and session invalidation after password changes.

HOST-03: Environment-only hosted database secrets, verified MySQL TLS and persistent server-side sessions. Hosted registration defaults off.

HOST-04: Keep local operation and historical sale records intact. A separate hosted sample database is required before external testing.

## Current delivery scope — 27 November 2026

User selected local-only use for the school project, with no paid hosting. Keep PHP, actual MySQL, phpMyAdmin and private credentials on the prepared computer. No public deployment, external database or automatic cloud synchronization is required. Existing hosting safeguards remain available for a separately authorized future deployment.

## Product photos — confirmed 28 November 2026

CAT-03: Only Admin can manually upload, replace or remove an optional product photo. No photo means a blank picture area: no generated package illustration or automatic lookup. Photos persist in local MySQL. Accept JPG/PNG up to 2 MB; PHP validates and resizes them. User authorized removing local sample products and test transactions while preserving accounts. Categories and store settings are retained.

## Group testing changes — confirmed 1 December 2026

- POS-09: Cash Enter and Complete sale open payment confirmation; a separate Enter or click confirms. Repeated held Enter cannot skip review. Esc cancels without changing the basket.
- POS-10: Logo links back to POS without clearing a saved basket. Product catalog and adding/resuming products require the operator's open shift; a centered Open shift action is visible when closed.
- INV-03: Both roles see numeric stock quantities and Low stock at or below the threshold; Sold out identifies zero. Cashiers still cannot change inventory. Admin can select a Running low row to add stock with a quantity and reason in a popup.
- CAT-04: New selling price starts empty with a 0.00 placeholder; edited values remain populated. Photos fit within their image area; cards give more room to images, less to text and remove redundant plus icons.
- AUTH-03: Distinguish account status from online presence. Heartbeats every 30 seconds mark individual sessions online for up to 90 seconds. Automatic checks do not renew the 30-minute idle login timeout. Admin sees staff drawer Open/Closed and expected cash.
- AUTH-04: Correct credentials for a disabled account show Account Disabled. Admin can confirm staff deletion; protect Admin accounts and open shifts and preserve business history.
- UI-01: Remove F2/F4/F6/F8 actions. Retain slash, Enter in search and Esc; add the two-step cash Enter workflow.

## Review refinements — confirmed 5 December 2026

POS-11: Group transaction lists, including Dashboard recent transactions, under clear calendar-date dividers using Asia/Manila; newest records first. The request for date filtering is implemented as the explicitly described visual grouping, preserving receipt search and role-based visibility.

AUTH-05: Sign-in Password and registration Password/Confirm password have independent accessible show/hide eye buttons. Default to masked text; toggling preserves the entered value and does not submit the form.

## Optional InfinityFree preparation — 5 December 2026

HOST-05: User authorized preparation of an InfinityFree-specific test upload package, not an external deployment. Use an exact runtime allowlist, private-folder HTTP denial, HTTPS-only sessions, provider-specific placeholder configuration, separate fresh SQL and unique hosted credentials. Preserve the local MySQL installation and data. Hosted MariaDB requires a separate school/project decision; no silent substitution. See document 20.

## Management reports and transactions — 6 December 2026

ADMIN-02: All management lists except Store settings have allowlisted dropdown filters. Dashboard filters payment type; Products category/status; Categories status; Inventory movement type; Team role/account status. Apply filters and Reset use GET without modifying stored records.

ADMIN-03: Admin sales reports support Today, Yesterday, This/Last week, This/Last month and an inclusive custom date range (up to 366 days), using Asia/Manila. Show sales after discounts, count, refunds, net activity, daily rows and matching recent receipts. Online means GCash/Maya recorded manually. Net activity is not profit.

Q-11: Retain and verify atomic checkout, returns and stock adjustments using one PDO transaction/connection, rollback on failure, token-based idempotence and row locks. Demonstrate a failure after deduction and two concurrent checkout requests in marto_test. Completed-sale voids remain deferred.

## Transaction filters and public IDs · 14 December 2026

Transactions combines receipt search with payment and period filters for both roles. Each table has a unique random public_id. Receipt URLs use it and enforce ownership.
