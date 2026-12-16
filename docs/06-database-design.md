# Database design proposal

> Migration 005 supersedes the earlier numeric key design. All related keys now share the parent prefix and ASCII CHAR(36) type. See the [005 upgrade guide](23-prefixed-keys.md).


> **Current plan — 27 November 2026:** Local PHP + MySQL + phpMyAdmin on this computer is the selected school/demo setup. Cloud hosting is deferred. Start with [the local quick-start guide](17-local-quick-start.md). Earlier hosting notes are optional reference material; private-password protections remain in effect.

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

Status: **Proposed; no schema has been executed or finalized.** The school requires at least 3 related tables and full CRUD on 2 main tables. Additional tables below exist to model confirmed POS behavior, not to increase the table count for its own sake.

## Candidate tables

| Table | Representative fields | Purpose |
| --- | --- | --- |
| users | id, name, username/email, password_hash, role, active, created_at | Admin and cashier accounts |
| categories | id, name, active | Manage catalog groups; proposed second full CRUD module |
| products | id, category_id, sku, name, unit, selling_price, cost_price?, stock_qty, low_stock_threshold, active | Individually sold catalog records |
| shifts | id, cashier_id, register_label, opened_at, opening_cash, closed_at, counted_cash, expected_cash | Opening/closing reconciliation |
| sales | id, receipt_number, cashier_id, shift_id, subtotal, discount_total, total, status, completed_at, checkout_token | Completed transaction header |
| sale_items | id, sale_id, product_id, name_snapshot, unit_snapshot, quantity, unit_price, discount_amount, line_total | Immutable original sold values |
| payments | id, sale_id, method, amount_applied, cash_tendered?, change_given?, reference? | Cash or recorded online settlement; supports split only if retained |
| stock_movements | id, product_id, quantity_delta, movement_type, reason, actor_id, sale_item_id?, return_item_id?, created_at | Explain every stock change |
| held_sales | id, cashier_id, shift_id?, status, created_at, updated_at | Durable open/held basket header |
| held_sale_items | id, held_sale_id, product_id, quantity, quoted_price? | Basket lines; price revalidation policy needed |
| returns | id, sale_id, authorized_by, reason, refunded_amount, created_at | Admin-authorized return/refund header |
| return_items | id, return_id, sale_item_id, quantity, condition, refund_amount | Resalable or damaged return lines |

Add `cash_movements` only if cash-in/out is retained. A small store settings record/file and an audit log can be decided later. Avoid building every candidate table before the smallest sales path works.

## Core relationships

```mermaid
erDiagram
    CATEGORIES ||--o{ PRODUCTS : groups
    USERS ||--o{ SHIFTS : operates
    USERS ||--o{ SALES : completes
    SHIFTS ||--o{ SALES : contains
    SALES ||--|{ SALE_ITEMS : contains
    PRODUCTS ||--o{ SALE_ITEMS : referenced_by
    SALES ||--|{ PAYMENTS : settled_by
    PRODUCTS ||--o{ STOCK_MOVEMENTS : tracks
    USERS ||--o{ HELD_SALES : owns
    HELD_SALES ||--|{ HELD_SALE_ITEMS : contains
    PRODUCTS ||--o{ HELD_SALE_ITEMS : selected_in
    SALES ||--o{ RETURNS : may_have
    RETURNS ||--|{ RETURN_ITEMS : contains
    SALE_ITEMS ||--o{ RETURN_ITEMS : returned_from
```

The diagram illustrates the proposed logical relationships. Exact nullability, keys and allowed statuses must be settled in the SQL design. It is not the final submission ERD.

## Constraints and consistency

- Every table has a primary key; related records use foreign keys.
- Unique product SKU and unique receipt number. Establish a unique login identifier and category naming policy.
- Positive integer sale/return quantities; nonnegative stock and ordinary prices. Decide whether zero-priced goods are permitted.
- Currency values use exact storage; monetary columns cannot silently become floating-point approximations.
- `checkout_token` is unique so retrying a request does not produce another sale.
- Sale item totals and payment applied totals reconcile with the sale header.
- The sum of returns for an item cannot exceed the original quantity. Check this in a transaction, not just in the UI.
- Record opening stock as a movement. If a cached product stock column is kept, update it and the movement log in the same transaction.
- Track discounts at line level when needed to calculate later partial refunds consistently.
- Enforce application rules in PHP and use database constraints where supported by the selected versions.

## History and deletion

Proposed policy:

1. Products and categories that have never been referenced can be actually deleted after confirmation. This gives a clear Delete demonstration.
2. A referenced product is deactivated instead. Category deletion is blocked while products depend on it until a permitted reassignment occurs.
3. Completed sales, payment records and posted movements are not casually deleted; returns/void adjustments preserve the original history.
4. Disable referenced staff accounts rather than destroying cashier identity history.
5. Do not cascade-delete sale history when a product/user is removed.

This is an engineering proposal. Clarify the instructor's CRUD/deactivation expectations before relying on soft deletion as assessment evidence.

## JOIN evidence

Demonstrate at least one real JOIN in a screen, not only a query screenshot. Suggested examples: product rows with category names, transaction rows with cashier names, receipt lines with their sale header, or return rows with the original transaction.

## Seed and export plan

- Create safe Admin/Cashier demonstration accounts through the agreed seeding procedure; store only password hashes.
- Include editable Filipino sample products and categories. Keep sample prices labeled as illustrative.
- Match seeded stock balances to movements; sample sales must not create unexplained stock mismatches.
- Export schema and safe sample records to `database/project.sql` and test a clean import.
- Do not include local database credentials, personal data or logs in the export.
- Document exactly which engine/version produced and successfully imported the export; do not assume MySQL and MariaDB dumps are interchangeable without testing.

## Implemented product photo table — 28 November 2026

`product_photos` has `product_id` as its primary/foreign key and `image_data` as MEDIUMBLOB. A product has zero or one photo; no row means a blank image. Images are decoded and re-encoded as JPEG up to 800px and 1 MB before insertion. No image binary is included in catalog JSON. Authenticated `product-photo.php` serves the bytes. ON DELETE CASCADE removes the photo when an otherwise deletable unused product is removed. The photo milestone brought the schema to 14 tables. Migration 002 only adds this table; migration 003 below brings the current total to 16. MySQL backups include uploaded images; clean school exports omit user photos.

## Staff presence and history — 1 December 2026

Migration `003-staff-presence.sql` adds `user_presence` and `retired_users`, for 16 tables in total. It does not alter or clear existing rows. Presence uses a SHA-256 session identifier (never the actual cookie), user ID, password fingerprint and last heartbeat time. Rows older than 90 seconds are offline and may be removed. Logout removes only the current session's presence. Disabled accounts always appear offline; password changes invalidate old presence fingerprints.

Deleting unused staff physically deletes the user and any empty active basket. Where shifts, sales, refunds, stock movements or nonempty/historical baskets reference the user, retain the user row, disable access, replace its password with an unrecoverable random value and add a `retired_users` row. Team excludes these rows. Existing foreign keys, receipts, snapshots and audit joins are unchanged. The retained email remains reserved; this is access removal, not erasure of audit data. Admin accounts and staff with open shifts cannot be deleted.

## Transaction filters and public IDs · 14 December 2026

All 16 tables now start with public_id, a unique, non-null, 32-digit lowercase hexadecimal string from 16 random bytes. Internal keys and foreign keys remain intact. See [migration 004](../database/migrations/004-public-ids.sql).
