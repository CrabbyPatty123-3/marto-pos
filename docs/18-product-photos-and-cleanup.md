# Product photos and clean local workspace

Implemented and verified **28 November 2026**, Asia/Manila, following explicit user instructions.

## Add a product and photo

1. Sign in as Admin and open **Products → Add product** (or **Edit**).
2. Enter the name, unique SKU, selling unit, category, price and low-stock threshold.
3. Optionally choose a **JPG or PNG up to 2 MB**. A new product without a photo has a blank picture area, with its name/price still visible. There are no generated product pictures.
4. Save product. When editing, no new file preserves the saved photo; **Remove photo** restores the blank area. Do not select removal and replacement together.
5. Use **Inventory** to add stock with a reason, then open a shift before selling.

An invalid form does not save the photo. Correct the fields and reselect the file, since browsers do not restore file selections after a server response. PHP checks actual image content, upload errors, byte size, dimensions (4096px per side; 12 megapixels maximum), authentication and CSRF. It re-encodes photos as JPEG (up to 800px / 1 MB), removing original filenames and metadata. Cashiers can view photos but cannot edit them. Product edits and photos commit together in MySQL. Images are stored in `product_photos`, not as executable files under the public website folder. Database backups include photos. WebP and HEIC are not offered; this Mac's installed PHP GD lacks WebP support.

## Authorized cleanup

The user confirmed: “Sample products and test transactions; preserve accounts.” The local marto_v1 cleanup removed 12 sample products, 3 sales, 4 sale items, 3 payments, 15 stock movements, 6 baskets and 1 test shift. Both accounts (including password hashes), four categories and store settings were checked unchanged by hashes. IDs were not reset. Later sign-ins can create new empty active baskets normally.

The private pre-change SQL backup and previous-source ZIP are in `work/private/before-product-photos-2026-11-28/` with restricted permissions. They contain private account data and are excluded from Git and shareable packages. Restore only deliberately, after backing up newer records. Do not casually import over new work. School SQL exports and isolated test fixtures still contain sample products for fresh installation/testing; the live database does not.

## Verification

- [22 product-photo HTTP checks](product-photo-http-2026-11-28.txt): blank creation, PNG/JPEG, normalization, keep/replace/remove, invalid/oversized/corrupt files, dimension limits, CSRF, cashier restrictions, authenticated viewing and deletion cleanup. Executed on marto_test through a temporary PHP server on port 8002.
- [44 database regressions](product-photo-regression-2026-11-28.txt) passed on marto_test.
- [Fresh SQL import](product-photo-import-2026-11-28.txt) restored 14 tables and a working test checkout.
- [33 review HTTP checks](product-photo-review-http-2026-11-28.txt) passed before clearing the sample receipt fixture.
- [Cleanup evidence](sample-cleanup-2026-11-28.txt) and [post-cleanup logins](product-photo-clean-state-2026-11-28.txt) confirm preserved accounts and an empty workspace.
- PHP and JavaScript syntax checks passed. Desktop Chrome inspection confirmed blank catalog images and the Add product upload control with blank preview.

The file-selection preview interaction and narrow viewport were not re-tested in Chrome; uploads were tested through real HTTP multipart requests. Hosted deployment remains deferred and unverified. The browser review used isolated sample data, not the cleared user workspace. The temporary test server was stopped; the local POS remains at port 8000.

## Updating another copy

Run `php scripts/migrate.php` with its existing private database connection to add product_photos. Do not run the installer on a populated database. Fresh schema and sample SQL already include the table. The live cleanup was a one-time authorized operation, not an automatic migration or startup action. GitHub remains the previously uploaded snapshot until an update is requested.
