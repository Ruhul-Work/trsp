# TRSP Module Requirements

This file stores module-level requirements for TRSP. Requirements are expected to change as decisions become clearer.

Some modules already exist in the current panel. Those should usually be corrected or adapted first instead of assuming a full rebuild. Use `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md` before large implementation decisions.

Status values:

- `Draft`: Initial idea only
- `Confirmed`: User confirmed behavior
- `In Progress`: Development started
- `Done`: Implemented and verified
- `Blocked`: Waiting for decision, data, access, or design

Last reconciled: 2026-12-19, against the work log, recorded user feedback and current routes/models/services. Implementation evidence does not mean full business QA passed. The 2026-12-17 automated results are historical checks, not a new test run today.

Current checkpoint: finish post-upgrade Website checkout, direct-order and POS regression QA. POS order-edit shipping was updated on 2026-12-20; browser QA is pending. See [roadmap](TRSP_ROADMAP.md).

## 1. Product Management

Status: In Progress

Initial requirements:

- Manage category
- Manage subcategory
- Manage child category
- Manage academic class values such as `8`, `SSC`, `HSC`
- Manage subject as a separate menu/module
- Adapt products for books/publications
- Product/book fields may include author, publisher, ISBN, edition, year, pages, language, and format after confirmation

Confirmed implementation:

- Product forms follow Category -> Subcategory -> Child Category, with server-side taxonomy validation.
- Subjects map to academic classes through `class_subject`; products use `product_class` and subject relations. Product subject selection is filtered and validated against the selected classes.
- Books and stationery currently share `products`; no separate product-table redesign is approved.
- Child-category snapshots are copied to order items.

Remaining decisions and QA:

- Finish real-data create/edit checks, bundle taxonomy checks and decide the remaining frontend class/subject filters.
- Finalize any additional publication metadata and validate new-order taxonomy snapshots.

## 2. Order Management

Status: In Progress

Initial requirements:

- Manage ecommerce orders
- Store order source
- Confirmed source master entries: TRSP Website, TRSP POS, TRSP App, Knowledge Drive Website, Knowledge Drive App, Kids
- Filter/report orders by source

Confirmed data direction:

- `order_sources` is the reusable master table for fixed order channels.
- New orders store `orders.order_source_id`; the legacy `orders.source` key remains during the transition because existing checkout, POS, stock, and gift logic still reads it.
- Initial rows are seeded once and can later be managed from a small backend CRUD screen.
- Existing orders are backfilled only when `order_source_id` is null.

Implementation and remaining work:

- The source database foundation was verified on 2026-09-02. Website/POS source assignment and the order-list source filter are implemented; do not repeat the initial schema setup blindly.
- Website checkout, direct orders and POS use the existing normal-order storage; suspicious Website COD submissions are quarantined before a normal order is created.
- Verify newly saved orders, source filters, totals, transactions, stock and invoices after the Laravel upgrade. Source-wise reporting remains pending.
- External App/Knowledge Drive/Kids intake and API synchronization rules are still undecided; master source rows do not imply integrations exist.

Confirmed shipping:

- Website checkout, direct orders and POS Add Sale use `ShippingChargeService`: 70 up to 1kg, then 20 for every started additional 1kg, configurable through Order Settings.
- Product weights are stored in grams. Bundle component weights and existing free-shipping/payment-method rules are retained.
- Final automatic shipping is calculated on the server. POS manual overrides are described in section 8.

Confirmed stock, payment and rounding rules (2026-12-19, from QA orders #49458 and #49459):

- Normal orders reduce stock when created: Website COD, direct product COD, POS, and spam-to-order conversion.
- bKash/prepaid orders are created on Hold and reduce stock only after a successful payment callback, based on the saved order items, not the session cart.
- A failed or cancelled bKash payment cancels the Hold order inside a DB transaction; no stock is touched because none was reduced.
- Cancelling returns stock; reactivating a cancelled order reduces it again; single and bulk delete return stock.
- POS may sell into negative stock.
- POS order edit shows existing payments so they can be removed; saving syncs stored payments to that list (soft delete). Gateway payment rows are not removable from POS edit. (Kept, user confirmed 2026-12-20.)
- POS shipping stores the division derived from the selected city.
- Unit prices after discount are rounded to whole taka.
- Payment gateway and courier API code stays as-is so endpoints can be replaced later.
- Payment status follows the recorded payments (2026-12-20): the order-list "Payment Status" action changes an order only when its payments support the chosen status; otherwise the order is listed as not changed and the payment must be added or removed on the Transactions page.
- Overpayment (2026-12-20): POS create, POS edit and the Transactions page warn when a payment would take the list over the amount due; the operator can change the amount or confirm. Record only the amount kept (an order of 450 paid with 500 cash is recorded as 450; the 50 change is not recorded).
- Open: courier "delivered" marks an order paid without a payment record. Deferred until the courier requirements are clear.

## 3. Product Landing Page

Status: In Progress

Initial requirements:

- Each product/book can have a landing page
- Landing page will show full details
- Customer can submit a direct single-product order through an inline form below the product detail card

Current implementation decision:

- Reuse the existing product detail page and its Buy Now action; do not create a separate landing-page master table in this phase
- A direct order contains only the selected product and quantity, and never adds, removes, or clears the visitor's existing cart
- Direct orders use the existing website order source, payment flow, customer/shipping snapshots, and COD-only spam screening

Implementation and remaining work:

- Inline direct-order intake, shared server-side shipping and COD spam screening are implemented.
- Normal direct orders enter regular order management; quarantined COD orders enter the separate spam workflow.
- Full populated-order QA, payment progression and proof that existing cart/coupon state remains intact are pending after the upgrade.
- A separate per-product landing-page designer is not approved or required for the current shared detail template.

## 4. Book Edition System

Status: In Progress (implemented; broader QA pending)

Initial requirements:

- Books can have editions such as 2026 and previous editions
- Editions should be linked together
- Clicking an edition should show that edition's product/book page

Current working direction:

- Each edition will remain a separate `product`
- Product create/edit select or create editions through Select2 backed by the managed `editions` list
- `products.edition_id` will store the normalized edition reference
- Backend linking will be manual: admin selects a main product, then assigns related edition products
- Linked edition products will carry a `sort_order` so older product pages can show newer editions only
- The latest edition page should not show links to previous editions
- Stock, price, title, ISBN, and other commercial fields stay product-specific per edition

Verification and remaining work:

- Edition CRUD, backend linking and frontend newer-edition cards are implemented. The user confirmed the visible edition cards on 2026-09-01.
- Recheck create/edit/delete, a 2-3 edition chain and product/cart behavior after the Laravel upgrade before marking the entire module Done.

## 5. Report Module

Status: Draft

Initial requirements:

- Report module should support business reporting across orders, sales, products, stock, source, customers, and representative activity

Open decisions:

- Final report list
- Date filters, export format, and role access
- Whether reports should be printable or downloadable

## 6. Blog Management

Status: Draft

Initial requirements:

- Manage blog/news/article content
- Useful for publication announcements, academic content, and updates

Open decisions:

- Blog categories and tags
- Whether frontend blog listing/detail pages are needed for first release
- SEO fields and author display

## 7. Order Spam Management

Status: In Progress (Phase 1 user-reviewed; post-upgrade QA pending)

Initial requirements:

- Spam orders should not enter the main order list
- Spam orders should be stored separately
- Admin should be able to review spam orders
- Initial foundation uses `spam_orders`, `spam_order_items`, `spam_order_shippings`, and `spam_order_logs`
- A released review record must create a new normal order and retain `converted_order_id` for audit history
- Spam review data must not affect stock, courier, invoice, normal order SMS, or normal sales reports before conversion

Confirmed Phase 1 and remaining work:

- Initial automatic scope is Website COD only; POS and prepaid gateway flows remain outside quarantine.
- A score of 40 or more quarantines the submission. Rules cover repeat phone orders, same-product repeats, cancellation/return history, repeated address use and unusually high quantity.
- The user reviewed the list/detail and review/conversion flow on 2026-09-13. Repeat quarantine/conversion, stock and report-exclusion checks after the upgrade.
- POS/App intake, dynamic rule configuration and manual transfer of existing normal orders remain later enhancements; these are not part of the verified Phase 1.

## 8. POS System

Status: In Progress

Initial requirements:

- POS system inside the application
- POS should create orders/sales from admin/operator panel

Confirmed shipping direction:

- New POS carts calculate delivery charge from the shared weight-based shipping configuration by default.
- The operator may manually change the calculated shipping amount; `0` is a valid no-shipping override.
- A manual override must not be overwritten when cart quantities change unless the operator explicitly resets to automatic calculation.
- Automatic POS shipping is recalculated server-side before saving the order; a manual override remains intentional and is saved as entered.

Implementation and remaining work:

- POS uses the shared order service and existing order/stock/transaction storage, with the POS source ID and legacy source retained.
- The user confirmed automatic Add Sale shipping on 2026-09-14. The upgraded automated suite also checks server-side weights and endpoint authentication.
- Manual zero/nonzero amounts, Auto reset, saved totals, payment combinations, stock and invoices still require full browser/order QA.
- POS order edit (2026-12-20): the saved shipping charge is kept when the order is opened; it is recalculated from the shipping settings when products or quantities change; a manual amount and an "Auto" recalculation are available; paid orders keep their shipping. The server applies the same rule and calculates the total on save. The address uses Country -> Division -> District -> Upazila like order creation.
- Any new POS payment methods or invoice redesign require separate decisions.

## 9. Representative Module

Status: Draft

Initial requirements:

- Representative module will exist
- Representative workflow needs details

Open decisions:

- Representative profile fields
- Area/zone assignment
- Commission/target tracking
- Order, specimen, or information collection relationship

## 10. Specimen Module

Status: Draft

Initial requirements:

- Specimen module will exist
- Specimen workflow needs details

Open decisions:

- Who can request specimen
- Approval process
- Delivery/stock relation
- Report requirements

## 11. Daily Quiz Module

Status: Draft

Initial requirements:

- Daily quiz module will exist
- Quiz category management will exist with the quiz module
- Quiz content and participation rules need details

Open decisions:

- Quiz audience
- Category structure and category-wise quiz management
- Question types
- Result, reward, or leaderboard needs
- Admin approval/publish workflow

## 12. Information Collection Module

Status: Draft

Initial requirements:

- Collect student information
- Form should be dynamic
- Fields can be shown/hidden

Open decisions:

- Field types: text, phone, email, select, checkbox, date, file, etc.
- Required/optional validation
- Export/report needs
- Whether forms are public, representative-only, or admin-created

## 13. Portfolio Management

Status: Draft

Initial requirements:

- Portfolio management module will exist
- Exact portfolio purpose needs confirmation

Open decisions:

- Is this company portfolio, publication portfolio, author portfolio, or representative portfolio?
- Frontend display requirements
- Admin fields and media support

## 14. Courier Management

Status: Draft

Initial requirements:

- Reuse the existing courier management module
- Orders should be connectable to a courier or delivery method
- Courier setup should support delivery workflow and courier-wise reporting

Open decisions:

- Which courier providers will be used first
- Provider booking/API workflow, carrier-specific exceptions and operational reporting; the current shared weight-based shipping rule is already confirmed
- Whether courier booking is manual or API-driven

## 15. Cover Answer System

Status: Draft

Initial requirements:

- A book cover can show a question and a QR code
- Scanning the QR code should open an answer page on the website
- Admin should be able to manage the related answer content

Open decisions:

- Whether each answer page belongs to a product, edition, or standalone content entry
- Whether QR codes are generated inside the admin panel
- Whether answer content is text-only or supports media/files

## 16. Website Setting

Status: In Progress (shipping settings implemented; wider cleanup pending)

Initial requirements:

- Reuse the existing website settings module and `options` storage
- Admin should manage branding, contact information, social links, email/core settings, and order-related settings
- Four Order Settings keys configure shared shipping: `shipping_base_weight_kg`, `shipping_base_charge`, `shipping_extra_weight_step_kg`, `shipping_extra_weight_charge`
- Verify saved settings with actual Website/POS orders; wider branding/email/core-settings cleanup remains pending

Open decisions:

- Which settings stay global vs module-specific
- Which settings are required for first release
- Whether settings are stored in existing option tables or split later

## 17. Terms And Privacy Content Module

Status: Draft

Initial requirements:

- Terms and Conditions content will exist
- Privacy Policy content will exist
- The content should be shown in the website footer and public pages

Open decisions:

- Whether terms/privacy use one content module or separate page settings
- Whether editor support needs rich text, media, SEO fields, or version history
- Whether other legal pages should live in the same module

## 18. Career Management

Status: Draft

Initial requirements:

- Career management module will exist
- Admin should be able to publish career opportunities
- Website users should be able to view openings and apply if required

Open decisions:

- Whether applications are handled inside the panel or by external email/form
- Required job fields and application fields
- Resume/file upload and status tracking needs

## 19. Review List

Status: Draft

Initial requirements:

- Review list module will exist
- Admin should be able to view, moderate, and manage reviews
- Reviews may connect to products/books and users/customers

Open decisions:

- Whether reviews are product-only or also apply to blog/content/portfolio
- Moderation rules and publish/unpublish workflow
- Rating-only vs rating plus written review
