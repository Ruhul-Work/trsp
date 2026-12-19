# TRSP Module Requirements

This file stores module-level requirements for TRSP. Requirements are expected to change as decisions become clearer.

Some modules already exist in the current panel. Those should usually be corrected or adapted first instead of assuming a full rebuild. Use `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md` before large implementation decisions.

Status values:

- `Draft`: Initial idea only
- `Confirmed`: User confirmed behavior
- `In Progress`: Development started
- `Done`: Implemented and verified
- `Blocked`: Waiting for decision, data, access, or design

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

Open decisions:

- How child category should connect with category and subcategory
- Whether `class` is only for academic grouping, filtering, or both
- Whether `subject` connects to class, category, or product directly
- Should books and other products share the same product table?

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

Open decisions:

- Whether all sources use the same checkout/order table
- Whether external sources are entered manually or synced by API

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

Open decisions:

- Should landing page orders go to regular order management?
- Should the form support one-click order without cart?
- Should landing page design be controlled per product or use one global template?

## 4. Book Edition System

Status: Draft

Initial requirements:

- Books can have editions such as 2026 and previous editions
- Editions should be linked together
- Clicking an edition should show that edition's product/book page

Current working direction:

- Each edition will remain a separate `product`
- Product create/edit will move toward selecting an edition from a managed `editions` list instead of long-term free text only
- `products.edition_id` will store the normalized edition reference
- Backend linking will be manual: admin selects a main product, then assigns related edition products
- Linked edition products will carry a `sort_order` so older product pages can show newer editions only
- The latest edition page should not show links to previous editions
- Stock, price, title, ISBN, and other commercial fields stay product-specific per edition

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

Status: Draft

Initial requirements:

- Spam orders should not enter the main order list
- Spam orders should be stored separately
- Admin should be able to review spam orders
- Initial foundation uses `spam_orders`, `spam_order_items`, `spam_order_shippings`, and `spam_order_logs`
- A released review record must create a new normal order and retain `converted_order_id` for audit history
- Spam review data must not affect stock, courier, invoice, normal order SMS, or normal sales reports before conversion

Open decisions:

- Initial automatic scope is Website COD only; POS and prepaid gateway flows remain unchanged
- Initial score rules are repeat phone orders, same-product repeats, cancellation/return history, repeated address use, and unusually high quantity
- Manual marking of an already-created normal order is a later workflow because it requires a careful order/stock migration decision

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

Open decisions:

- Whether POS order uses same order flow as website
- POS payment methods
- Stock deduction and invoice format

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

- Courier management module will exist
- Orders should be connectable to a courier or delivery method
- Courier setup should support delivery workflow and courier-wise reporting

Open decisions:

- Which courier providers will be used first
- Whether delivery charge rules are global, area-based, or courier-based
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

Status: Draft

Initial requirements:

- Website settings module will exist
- Admin should manage branding, contact information, social links, email/core settings, and order-related settings
- Existing settings flows should be reviewed before rebuilding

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
