# TRSP Module Decisions

## 2026-12-20 - Guest Customer Matching and Negative Stock

- Status: confirmed by user.
- A guest order (website checkout, direct order, spam conversion) is linked to an existing account by phone only, never by email. If the typed email already belongs to another account, the new account is created without an email; the order shipping row still keeps the typed email.
- Stock below zero: left as it is for now (products keep `in_stock` and website orders are still accepted). To be corrected after a decision on out-of-stock and pre-order behavior.

## 2026-12-20 - Payment Gateway Credentials In .env

- Status: requested by user.
- Payment gateway credentials (bKash now; Nagad and courier APIs when they are reviewed) live in `.env` and are read through `config/services.php`. Code reads `config(...)`, never `env(...)` directly and never hard-coded values.
- The gateway integration code stays as it is, so switching between live and sandbox is only a `.env` change.
- Missing bKash keys stop checkout with a logged error and the normal failed-payment page.

## 2026-12-20 - Payment Status and Overpayment

- Status: confirmed by user.
- Manual payment status: the order-list action only applies a status that the order's recorded payments support (paid when payments cover the total, unpaid when nothing is paid, otherwise partial). Other orders are reported as not changed. To mark a COD order paid, record the payment on the Transactions page.
- Overpayment: adding a payment that takes the list over the amount due shows a warning; the operator can change the amount or confirm. Purchase pages are not checked.
- Cash practice: record the amount kept, not the cash handed over (450 order, 500 given, 50 change -> record 450).
- Courier "delivered" without a payment record: deferred until courier requirements are clear.

## 2026-12-20 - POS Order Edit and Payment Labels

- Status: confirmed by user.
- POS order edit shipping: opening an order keeps its saved shipping charge. When products or quantities change, shipping is recalculated from the shipping settings through `ShippingChargeService`, the same as a new POS order. The operator can type a manual amount, and "Auto" recalculates. Paid orders keep their shipping; the old rule that set it to 0 is removed. The server applies the same rule on save and calculates the total itself.
- POS order edit address: Country -> Division -> District -> Upazila, the same as order creation (shared partial).
- POS order edit payment list: kept (see the 2026-12-19 entry).
- Order lists: an order without an active payment shows "No Payment" instead of "Unknown".

## 2026-12-20 - All Tables Use InnoDB

- Status: confirmed by user.
- All database tables use the InnoDB engine so `DB::transaction()` protects orders, payments, stock and logs together. Details and the live-database steps are in `docs/TRSP_DATABASE_MASTER_PLAN.md` (Storage Engine - 2026-12-20).

## 2026-12-19 - Order Flow QA Decisions (Stock, Payment, Rounding)

- Status: confirmed by user after Website COD and POS QA orders; implementation in progress.
- Stock: every normal order reduces stock when it becomes a real order. Website COD, direct product COD and spam-to-order conversion reduce stock at creation. bKash/prepaid orders stay on Hold and reduce stock only when the payment succeeds, using the saved order items (never the visitor's session cart).
- Cancel: cancelling an order (status 5) returns its stock, as before. Moving a cancelled order back to any other status reduces stock again. Bulk delete must return stock like single delete.
- Failed or cancelled bKash payment: the Hold order is marked Cancelled inside a DB transaction. A successful bKash callback records the transaction, payment status and stock inside one DB transaction so a partial failure rolls back.
- Payment gateway and courier APIs: keep the existing bKash and courier integration code as-is. Only order/stock bookkeeping around them changes, so endpoints and credentials can be replaced later without touching order logic.
- Negative stock: POS may continue selling when stock is zero or negative. No block is added.
- POS order edit payments: the edit screen loads existing payments so they can be removed or changed; saving syncs the database to that list. Replaced rows are soft-deleted. Gateway (bKash) payment rows are never removed from POS edit. Correction: the original report of duplicated payments on #49456 was wrong; the 401 and 400 rows had already been soft-deleted by the operator and only 330 was active. Kept: the user confirmed on 2026-12-20 that this works and should stay.
- POS shipping division: derive `order_shippings.division_id` from the selected city when the form does not send a division. Backfill empty division values on existing POS shipping rows.
- Rounding: the final unit price from `priceAfterDiscount()` is rounded to whole taka, so cart, order items, order subtotal and stock rows use the same amount. Existing orders are not recalculated.
- Data fix for #49456: not needed. The 401 and 400 payments were already soft-deleted; only the 330 payment is active.

## Current Status Reconciliation - 2026-12-19

Keep/Modify/Later describe scope decisions; implementation/verification progress is tracked separately below. Dated work-log entries and explicit user confirmations take precedence over older planning placeholders. This reconciliation checks current code evidence and prior results; it is not a new full QA pass.

| Workstream | Implemented / confirmed | Still pending |
| --- | --- | --- |
| Product taxonomy | Child-category CRUD, class-subject mapping and product form validation | Real-data product/bundle QA and remaining frontend filters |
| Editions | Edition CRUD, backend linking and newer-edition cards; cards user-confirmed | Broader post-upgrade create/edit/navigation regression QA |
| Order sources | Six-source foundation verified; Website/POS IDs and order-list filter wired | Saved-order/filter QA, source reports and external intake contracts |
| Direct orders | Inline cart-isolated product form and shared order/shipping/spam integration | Populated order/payment QA and cart/coupon-isolation verification |
| Spam orders | Website COD quarantine/review/conversion Phase 1 user-reviewed | Post-upgrade regression checks; POS/App intake and dynamic rules later |
| Weight-based shipping | Website/direct/POS Add Sale implementation; automatic POS behavior user-confirmed | Manual zero/nonzero, Auto reset and persisted-order QA |
| POS order edits | Shipping rule updated 2026-12-20 | Saved shipping is kept until products or quantities change, then recalculated from the shipping settings; manual override available; paid orders keep their shipping |
| Laravel 13 | 2026-12-17 compatibility checks passed; user confirmed login/warning resolution | Full MySQL business and sandbox integration QA |

Current next action: follow the [roadmap resume checklist](docs/TRSP_ROADMAP.md). Full first-release scope and future module workflows remain unconfirmed.

## 2026-12-17 - Laravel 13 Upgrade

- Status: implemented and automated checks passed; full business-flow QA remains pending.
- Upgrade the existing Laravel 10 application directly to Laravel 13, reviewing the cumulative Laravel 11, 12 and 13 upgrade guides.
- Retain the existing Blade UI, application structure, routes and business modules.
- Update Composer dependencies and fix Carbon 3, Sanctum and PHP 8.4 compatibility issues.
- Preserve the current Composer files under `.agents/laravel13-before-upgrade/` before resolving dependencies.
- Run automated tests with SQLite in memory and isolated cache/session settings. Do not migrate or reset the configured application database or call external payment, courier, email or SMS services during tests.
- Review authentication/OTP, last-login reporting, cart/checkout, order/POS, stock, purchase/return and image handling as affected areas.
- Planning documents are maintained under `documentation/planning/`.
- Verification: Laravel 13.48.0 installed; 18 tests / 42 assertions pass on PHP 8.3.28 and 8.4.15. See [upgrade report](docs/TRSP_LARAVEL_13_UPGRADE.md).

Use this file to decide which legacy ecommerce/admin modules will stay, change, be removed, or be handled later.

This is a decision board, not the full requirement document. Use it to quickly see the current decision for each module while keeping detailed requirements in `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md`.

Because the existing panel is already being used, confirmed working modules should be marked `Keep` or `Modify` instead of being removed casually.

## Decision Status

- `Undecided`: No final decision yet
- `Keep`: Keep the module mostly as-is
- `Modify`: Keep the module but adapt it for TRSP
- `Remove`: Remove or hide the module
- `Later`: Useful, but not needed for first release

## Usage Rule

- Update this file when the user decides a module should stay, change, be hidden, removed, or delayed.
- Before changing a decision, check `documentation/planning/docs/TRSP_DEPENDENCY_MAP.md`.
- Before deciding a module is new or unnecessary, check `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md`.
- Prefer `Modify` when an existing useful module should remain but needs TRSP-specific changes.
- Prefer hiding from the admin UI before deleting code unless removal is clearly confirmed.

## Existing Panel Tracking Note

- Some modules already exist in the panel and should stay available for now even if their business logic changes later.
- This file tracks decision direction, while `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md` tracks whether code evidence already exists.
- If a module is confirmed as already used in the panel, prefer `Keep` or `Modify` instead of `Remove`.

## Module Decision Board

| Area | Current Module / Feature | Decision | Priority | Notes |
| --- | --- | --- | --- | --- |
| Frontend | Home page | Undecided | High | TRSP branding, publication-focused sections |
| Frontend | Product/book listing | Undecided | High | Books, journals, publications, stationery if needed |
| Frontend | Product/book detail | Undecided | High | Author, publisher, subject, ISBN, edition, format |
| Frontend | Search and filters | Undecided | High | Filter by author, publisher, subject, category, price |
| Frontend | Cart | Undecided | High | Required if ecommerce checkout stays |
| Frontend | Wishlist | Undecided | Medium | Decide if users need saved books |
| Frontend | Customer account | Undecided | High | Login, registration, order history |
| Frontend | Blog/content | Modify | Low | Content module should stay in planning; admin/frontend flow may need correction |
| Backend | Dashboard | Modify | High | Existing admin dashboard should be adapted, not assumed new |
| Backend | Product management | Modify | High | Existing module should be adapted for publications |
| Backend | Category management | Modify | High | Existing category flow already present, relation still needs decision |
| Backend | Author management | Modify | High | Existing author module can be adapted |
| Backend | Publisher management | Modify | High | Existing publisher module can be adapted |
| Backend | Subject management | Modify | High | Existing subject menu/module already present |
| Backend | Academic class management | Modify | High | New class master should stay aligned with subject mapping |
| Backend | Edition management | Modify | High | Managed edition list backs product selection; linking and newer-edition cards are implemented |
| Backend | Edition linking management | Modify | High | Main product with linked edition products and forward sort order |
| Backend | User management | Keep | High | Confirmed existing and actively useful in the panel |
| Backend | Customer management | Modify | High | Existing customer/shop user flow should be tracked |
| Backend | Order management | Modify | High | Website checkout, direct orders and POS Add Sale share configured weight-based shipping; full order/stock/invoice QA pending |
| Backend | Payment methods | Undecided | High | bKash/Nagad/Rocket/COD decisions needed |
| Backend | Courier/shipping | Modify | High | Weight-based shipping rule confirmed and integrated; provider booking/API workflow, exceptions and reporting remain open |
| Backend | Inventory/stock | Undecided | Medium | Needed if physical stock is tracked |
| Backend | Purchase/supplier | Modify | Medium | Existing purchase flow found; keep if procurement is needed |
| Backend | POS | Modify | Low | Add Sale automatic shipping integrated/user-confirmed; manual override QA pending; order-edit shipping uses the same settings since 2026-12-20 |
| Backend | Reports | Modify | Medium | Existing report structure exists and should be refined |
| Backend | Campaign/offers | Undecided | Medium | Discounts, bundles, free shipping, gifts |
| Backend | Reviews | Modify | Low | Existing review flow found; moderation rules still needed |
| Backend | Roles/permissions | Keep | High | Existing access control should remain |
| Backend | Settings | Modify | High | Shipping options integrated into existing Order Settings; wider TRSP cleanup pending |
| Backend | Firewall/security panel | Undecided | Low | Keep only if actively used |
| Backend | Order source tracking | Modify | High | Foundation verified; Website/POS ID assignment and filtering implemented. External intake/reporting and full QA remain pending; legacy `orders.source` stays |
| Backend | Order spam management | Modify | High | Website COD Phase 1 user-reviewed; score >= 40 quarantines outside normal orders. Post-upgrade QA and later enhancements remain pending |
| Backend | Representative module | Undecided | Medium | Workflow needs confirmation |
| Backend | Specimen module | Undecided | Medium | Workflow needs confirmation |
| Backend | Daily quiz module | Undecided | Medium | Audience and rules need confirmation |
| Backend | Quiz category management | Undecided | Medium | Required together with daily quiz |
| Backend | Information collection module | Undecided | High | Dynamic student information form |
| Backend | Portfolio management | Undecided | Medium | Purpose and frontend display need confirmation |
| Backend | Cover answer system | Undecided | Medium | QR code should open answer page from book cover |
| Backend | Website setting | Modify | High | Existing settings routes exist and should be reused |
| Backend | Terms/privacy content | Modify | Medium | Public pages exist; admin content ownership needs confirmation |
| Backend | Career management | Undecided | Medium | Job/application workflow needs confirmation |

## New Module Ideas

| Module Idea | Need | Priority | Notes |
| --- | --- | --- | --- |
| Publication metadata | Undecided | High | ISBN, DOI, edition, language, pages, publication year |
| Author profile page | Undecided | Medium | Public author details and books |
| Publisher profile page | Undecided | Medium | Public publisher details and books |
| Academic category/subject pages | Undecided | High | Better browsing for scientific publications |
| Pre-order publications | Undecided | Medium | Useful for upcoming titles |
| Digital product/download | Undecided | Later | Needed only if PDFs/eBooks are sold |
| Product landing page with direct order | Modify | High | Reuse the existing product detail page; an inline single-product form must not modify the visitor's cart |
| Book edition linking | Modify | High | Backend linking group should manage newer-edition forward navigation |
| Career application flow | Undecided | Medium | Public career page with admin review |
| Cover answer QR pages | Undecided | Medium | Book cover question with answer destination page |
| Legal content management | Undecided | Medium | Terms, privacy, and similar footer pages |

## Final First Release Scope

Write the final launch scope here after decisions are made.

As of 2026-12-19 the complete launch scope is still unconfirmed. Existing implementations and the current QA focus do not automatically approve every planned module for launch.

- Required modules:
- Optional modules:
- Removed/hidden modules:
- Later phase modules:
