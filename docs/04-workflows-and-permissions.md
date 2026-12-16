# Workflows and permissions

> After the key upgrade sign in again and reopen saved baskets. Existing receipt links retain ownership checks. See the [005 upgrade guide](23-prefixed-keys.md).


> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

This is the working product contract. Role intentions and key behavior come from the user discussion; exact implementation details below are **proposed** until the implementation plan is confirmed. See [open decisions](11-decisions-and-open-questions.md).

## Access matrix

| Action | Cashier | Admin |
| --- | --- | --- |
| Process a sale | Yes | Yes |
| Hold/resume own baskets | Yes | Yes |
| View own transaction receipts | Yes | Yes |
| View all transactions | No | Yes |
| View dashboard/reports | No | Yes |
| Manage products/categories/prices | No | Yes |
| Adjust stock | No | Yes |
| Apply/authorize discounts | No independent authority | Yes; approval workflow open |
| Process returns/refunds/completed-sale voids | No | Yes; void mechanics open |
| Open/close own shift | Yes | Yes when acting as a cashier; policy to confirm |
| View all shift records | No | Yes |
| Manage cashier accounts/store details | No | Yes |
| Register an account | Registration policy unresolved | Management workflow unresolved |

PHP must check both page access and action submissions. Hiding links is not authorization. Check transaction ownership when serving a receipt or downloading one; do not rely on obscured IDs.

## Sign-in and shifts

1. Authenticate using a hashed password and start a renewed PHP session.
2. Cashier sees the POS workspace; only Admin sees the dashboard/management navigation.
3. Open a shift with a validated opening cash balance. Suggested rule: one open shift per cashier/register.
4. Attach completed sales to the operator and shift.
5. At closing, display expected cash, accept counted cash, calculate the difference and retain the record.

Proposed expected cash formula:

`opening cash + cash retained from sales + cash-in − cash refunds − cash-out`

Cash retained means the cash applied to sales after returning change, not the customer's whole tender. For a ₱99 cash sale with ₱100 tender and ₱1 change, the drawer increases by ₱99. Online payments do not increase cash. Cash-in/out controls are a scope decision, not a dependency of the first shift implementation.

## Checkout

1. Search the active catalog by product name/SKU and optionally filter by category.
2. Add products and adjust positive whole-unit quantities; reject quantities beyond available stock.
3. Display an estimated basket total immediately. PHP determines authoritative product prices and eligibility at checkout.
4. Select Cash or manually recorded Online payment.
5. For Cash, validate tender is sufficient and compute change. For Online, record the amount/service/reference under the chosen policy; do not claim the app verifies an external transfer.
6. PHP rechecks permissions, shift status, prices, discount authority, payment totals and stock.
7. Commit sale, item snapshots, payment record(s) and stock movements together. If anything fails, roll back all of them.
8. Open a viewable receipt. Clear the basket only after confirmed success.
9. Prevent repeated clicks/retries from creating a second completed sale.

Acceptance example: 1 Coca-Cola at ₱35 + 1 Piattos at ₱30 + 2 noodles at ₱17 = ₱99. ₱100 cash gives ₱1 change. Stock reduces by 1, 1 and 2 respectively, exactly once.

## Online and split payments

Cash and manually recorded online payment are confirmed. GCash and Maya are prototype examples, not connected payment providers.

Split payment appeared in the earlier working summary and remains an **open scope decision**. If retained, store separate payment rows; their applied amounts must equal the sale total, with change calculated only from cash tender. Example: a ₱150 sale paid ₱50 online and ₱100 cash has no change. If the customer tenders ₱200 cash, return ₱100 and retain ₱100 cash.

## Hold and resume

- Preserve the basket without posting a sale or reducing/reserving inventory.
- Allow another customer to be served.
- The prototype automatically holds the active basket when resuming another; this is the proposed final behavior so nothing disappears silently.
- In the final app, held baskets should survive refresh/reopening through database storage.
- Revalidate current stock and product availability on resume/checkout.
- Proposed price policy: tell the cashier about any changed price and require review before completion. Do not quietly reuse a stale held price or change totals without feedback.
- Decide basket ownership and cross-cashier access explicitly; default proposal is own baskets only.

## Receipt and history

After completion, show the receipt without forcing a download. The same receipt is available from transaction history. Download must work independently of printing; keep the download icon next to close.

Snapshot the sold name, unit, quantity, unit price, discount and payment details. Editing tomorrow's product name/price must not alter yesterday's receipt. Store the sale timestamp and cashier identity. Present time in Asia/Manila consistently.

The prototype downloads PNG and supports browser printing/save-as-PDF. The final file format is open: the user required a viewable/downloadable receipt, while PDF was an earlier assistant recommendation. The school guide does not prescribe a receipt format.

## Catalog and stock

Admin adds and edits product records and categories. SKU must be unique. Product price editing does not mutate stock. Stock entry is a separate action with a positive quantity, reason, direction and operator.

Record starting balances, additions, sales, deductions and eligible returns as movements. Stock cannot become negative. Low-stock information can use a simple minimum threshold. Damaged/expired stock adjustments are manual deductions; expiry batch tracking is excluded.

Deletion policy must satisfy both school CRUD evidence and receipt history. The proposal is to allow actual deletion of unused records after confirmation and block deletion of referenced records, offering deactivation instead. Never delete completed sales just to demonstrate CRUD. Confirm whether the instructor accepts the planned demonstration.

## Returns/refunds

1. Admin opens the original transaction and selects an item and quantity.
2. Validate remaining returnable quantity: sold quantity minus quantities already returned.
3. Select **Return item (resalable)** or **Damaged item** and enter a reason.
4. Record the return/refund against the original item and preserve the original sale.
5. Resalable adds back stock; damaged does not add sellable stock.
6. Commit refund and stock effects together; prevent duplicate refunds.

Proposed refund basis is the original net amount actually paid, not the current catalog price. Discount allocation, mixed-tender refunds and full-sale void reversal rules need agreement before this module is built.

## Product photo workflow — 28 November 2026

Admin: Products → Add product or Edit → optionally choose a JPG/PNG → Save product. Saving without a file leaves a new product blank or retains an existing photo. Remove photo clears a saved photo. PHP enforces Admin and CSRF checks. Cashiers may view saved photos but cannot change them. Product details and photo changes commit together; invalid files leave saved data unchanged. New products still need a separate Inventory stock addition.

## Updated testing workflows — 1 December 2026

Checkout: open own shift → choose products → enter payment → Enter in cash (or Complete sale) → review total/payment/change → separate Enter or Confirm sale → receipt. Esc/Keep editing retains the basket. PHP rechecks the saved basket, prices, stock, shift and permissions. The logo returns to POS and keeps saved work. Closed shifts do not expose the catalog via POS state; direct add/resume requests are rejected.

Inventory: Admin clicks a Running low row → enters positive quantity and reason → Add stock. This submits the existing stock action with Admin/CSRF/transaction checks. Invalid input returns to Inventory with preserved fields. Cashiers only view quantities and warnings on product cards.

Team: Admin sees account state, session presence and drawer status separately. Online expires after 90 seconds without a heartbeat; the next 30-second Team refresh displays Offline (up to about two minutes after closure). Manual logout clears that session immediately, visible on the next refresh. Another logged-in browser keeps the account online. If refresh fails, presence/drawer display Unknown/Unavailable. Close shifts before deleting staff; confirm deletion explicitly. Historical users are retired from Team and blocked from sign-in; completed history is preserved. See [current change guide](19-group-testing-changes.md).

## Management reports and transactions — 6 December 2026

Admin: Dashboard → choose period/payment → Apply filters → inspect totals/daily activity/matching receipts. Custom From/To are inclusive Philippine dates. Refunds count when recorded, including older sales. Other management pages offer their own list-type filters; these are read-only and do not relax Admin authorization.

Existing checkout/refund/stock transactions are retained and verified. Category deletion now locks the parent and checks dependants in one transaction; stock deductions also use an affected-row guard. Clear sale cancels a draft only. Completed-sale cancellation/void remains deferred. See [audit and demonstration](21-management-reports-and-transactions.md).

## Transaction filters and public IDs · 14 December 2026

From Transactions, combine a receipt number or public ID with payment and date filters. Cashiers can only access their own sales. Reopen old receipts from history to get their new links.
