# UI design guide

> **V1 update — 24 November 2026:** The first PHP/MySQL app is now implemented. Read [the current build guide](13-version-one.md) and [executed verification](14-verification.md). Proposal, “not implemented,” “not run,” and stopped-service statements below describe the earlier planning/audit baseline unless individually updated; they are not the current runtime status.

Status: **Visual direction approved by the user.** The source is the [preserved prototype](../prototypes/marto-ui/README.md) and the original design brief. This document guides the final PHP UI; it does not imply the existing frontend implementation must be retained unchanged.

## Design character

Reed Richards-inspired quiet retro-futurism: functional mid-century industrial design, rounded shapes, warm restrained colors and clear controls. The POS should feel like a considered everyday tool. Checkout speed and legibility take priority over decoration.

![Approved desktop design](assets/approved-desktop.jpg)

## Palette

| Token | Hex | Intended use |
| --- | --- | --- |
| Porcelain | `#F2F0E9` | Main canvas |
| Sage | `#D9DFD2` | Selected filters, soft panels |
| Petrol | `#263C46` | Main text, selected navigation, primary actions |
| Clay | `#D68B62` | Restrained warm accent |
| Sand | `#E4D4B4` | Secondary panels and highlights |

The prototype also uses off-white card surfaces and soft gray-green borders. Check text contrast instead of assuming every palette combination works. Do not rely on color alone for errors, payment state or stock status.

## Typography and components

- Prototype typography: DM Sans for controls/body, Space Grotesk for headings/brand, system monospace for peso values, SKUs and IDs.
- For the offline final app, use locally available fonts or ship permitted local font assets. The prototype's optional Google Fonts request is not an offline dependency to carry into production.
- Target comfortable text sizes: body around 16px; important labels and prices around 14px or larger. Keep smaller text for secondary metadata, not critical tasks.
- Rounded rectangles for cards, inputs and panels; pill category filters; restrained borders; minimal shadows.
- Clear primary action, secondary action and destructive action styles. Destructive confirmation must describe the effect.
- Consistent outline icons with visible labels where space allows; accessible names for icon-only controls.
- Visible keyboard focus, helpful inline errors, preserved form values and a restrained toast/status message.

## Desktop layout

1. **Left navigation:** Point of sale, Transactions, Held sales; Admin-only management navigation when authenticated as Admin.
2. **Top bar:** store/register and signed-in user context. The prototype's “View as” selector is a demonstration tool; replace it with real account context.
3. **Product area:** heading, persistent search field, categories, product count and scrollable catalog.
4. **Checkout panel:** current basket, quantities/removal, totals, Cash/Online choice, payment entry, hold and complete controls.
5. Keep checkout actions visible on normal desktop sizes while product and cart lists scroll independently.

The prototype uses a card catalog with simple SVG package illustrations. The final catalog remains data-driven. Product names, unit sizes and prices must remain readable even when images fail.

## Responsive behavior

- Wide desktop: full left navigation, catalog and checkout side by side.
- Compact desktop/tablet: narrower or icon navigation and fewer product columns.
- Phone: navigation becomes compact; product area and checkout stack vertically.
- Avoid page-wide horizontal overflow. Wide admin tables may scroll within their own container.
- Long names, large prices, empty results, sold-out items and many cart lines must not cover checkout controls.
- The prototype was inspected at desktop width 1440px and narrow width 390px. These are reference checks, not complete final-app accessibility certification.

## Keyboard contract

| Key | Prototype behavior to preserve where practical |
| --- | --- |
| `/` | Focus product search outside text inputs |
| Enter in search | Add first available matching product |
| Enter in cash received | Review a valid payment in a confirmation dialog |
| Enter on Confirm sale | Save the reviewed sale |
| Escape | Close dialog |
| Tab / Shift+Tab | Move through interactive controls |

Function-key actions are removed from the PHP app as of 1 December 2026. Hold and Complete sale remain visible buttons. Held/repeated Enter is ignored so one held key cannot approve both stages. Do not intercept browser/OS shortcuts with modifiers. Preserve focus after updating quantities and restore it when closing a dialog.

## Receipts and other screens

Receipt: view first; no automatic download. Show item snapshots, total, payment, change when applicable, transaction ID, timestamp and cashier. Put download next to close; print may also appear. A receipt must reopen from the corresponding history row.

![Prototype PNG receipt](assets/sample-receipt.png)

Admin dashboard: basic totals, transaction count and recent sales; explain sample data while demonstrating. No dashboard link in the Cashier navigation, with a matching PHP access check in the final application.

Other screens should reuse the same layout and controls: catalog/category tables, simple edit forms, stock adjustment form, user management, shift opening/closing and a compact return dialog.

## Prototype versus final interface

Keep visible demo labeling while using seeded simulation data. The final local application must accurately distinguish sample seed records from persistent transactions. Remove the role-preview switch from the authenticated application. Do not label a cloud-dependent application “offline ready” without testing it disconnected.

## Current product images — 28 November 2026

The PHP catalog now uses only admin-uploaded photos. Keep the rounded card and its empty neutral picture area when there is no photo. Add/Edit product has an optional file chooser, preview, and Remove photo control when a saved photo exists. The preserved prototype illustrations are unchanged.

## Group review refinements — 1 December 2026

Use a central Open shift callout instead of products until the operator opens a shift. Product cards show a numeric stock count, a text Low stock/Sold out badge, and no plus icon. Fit photos without cropping or stretching (`object-fit: contain`) with internal padding. Keep a compact text area with fully visible product name, size, price and stock. New product price is a placeholder rather than a prefilled zero. Restocking and sale confirmation use the existing rounded dialog and palette.

## Date groups and eye controls — 5 December 2026

Transaction tables use sage full-width date header rows with petrol text and a porcelain gap between days. Display weekday and full date in Asia/Manila. Keep receipt controls and individual timestamps. Password inputs place a keyboard-operable eye icon inside the right edge; the slash and accessible Show/Hide label reflect visibility. Passwords remain hidden by default, and the toggle is hidden if JavaScript cannot initialize it.

## Management reports and transactions — 6 December 2026

Management lists reuse the existing labeled rounded selects, Apply filters button and Reset link. Dropdowns wrap into a vertical layout on narrow screens. Dashboard adds period/payment selectors, custom dates and a daily summary using the existing palette/stat cards/tables. Preserve date dividers, receipt links, cashier access restrictions and Store settings. See [document 21](21-management-reports-and-transactions.md).

## Transaction filters and public IDs · 14 December 2026

Transactions uses the Dashboard payment, period and custom-date controls, plus All dates, receipt search, Apply filters and Reset. Keep readable MT receipt numbers and date dividers.
