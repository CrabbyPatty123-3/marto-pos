# marto. — POS UI prototype

A small, responsive convenience-store POS demo in plain HTML, CSS and JavaScript. No build step or package installation is needed. Requires Node.js 18 or newer for the local server and checks.

## Run

From this folder, run `npm start`, then open http://127.0.0.1:4173. To use a different port, run `PORT=4174 npm start`.

Run `npm test` for checkout calculation and validation checks.

## Try it

- The starting basket contains four items totaling ₱99. Complete the cash sale with ₱100 to see a ₱1 change receipt.
- Search by name or SKU (for example `BEV-001`), filter categories, and adjust quantities. Sold-out items cannot be added.
- Hold a basket, start another, and resume from Held sales. Resuming automatically holds an existing basket.
- Choose Online, select GCash or Maya, enter a made-up reference, and mark the mock payment received.
- Open receipts from Transactions. Download a PNG image or use the browser’s print / save-as-PDF dialog.
- Switch View as to Admin to reveal the basic dashboard and all sample transactions. Cashier shows Mika’s sales only.
- Use Reset demo to restore the starting state.

Keyboard: F2 or / search; Enter in search adds the first available match; F4 holds; F6 focuses cash; F8 completes a valid sale; ? shows help; Escape closes dialogs. Function keys may require Fn on some keyboards.

## Scope and data

This is a UI prototype, not a production POS. All data lives in JavaScript memory. Refreshing or reopening restores the seed data. There is no localStorage, database, authentication, server-side application logic, or payment integration. The included server only serves static files. Admin access is a visual demo role, not a security boundary. Prices and opening stock are illustrative, not live retail quotations. Seeded historical transactions are examples; starting stock is an independent opening snapshot. New demo sales deduct that stock, while held baskets do not reserve it.

Receipt snapshots keep original item names and prices for the browser session. Receipts are marked as demo documents. Tax accounting, discounts, returns, split payment, product management, real login and durable offline operation are outside this sample’s scope.

Google Fonts are optional presentation enhancements. System fonts work when they are unavailable. Product illustrations are inline SVG drawings; no external product photos are required. No production backend or database has been selected.

## Files

`dist/index.html`, `dist/style.css`, `dist/app.js` and `dist/model.mjs` are the complete browser application. `server.mjs` is the local preview server. The original Git history and `.openai/hosting.json` have been omitted from this reference copy. Hosting remains associated with the original private demo; this copy is for local UI review.
