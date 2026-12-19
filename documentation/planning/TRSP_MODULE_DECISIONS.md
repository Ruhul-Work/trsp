# TRSP Module Decisions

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
| Backend | Edition management | Modify | High | Managed edition list now backs product edition selection and later linking flow |
| Backend | Edition linking management | Modify | High | Main product with linked edition products and forward sort order |
| Backend | User management | Keep | High | Confirmed existing and actively useful in the panel |
| Backend | Customer management | Modify | High | Existing customer/shop user flow should be tracked |
| Backend | Order management | Modify | High | Existing order flow should be reused carefully; website checkout and direct order will share one configurable weight-based shipping calculation |
| Backend | Payment methods | Undecided | High | bKash/Nagad/Rocket/COD decisions needed |
| Backend | Courier/shipping | Modify | High | Existing courier module found; TRSP delivery rules still needed |
| Backend | Inventory/stock | Undecided | Medium | Needed if physical stock is tracked |
| Backend | Purchase/supplier | Modify | Medium | Existing purchase flow found; keep if procurement is needed |
| Backend | POS | Modify | Low | Existing POS exists inside the application |
| Backend | Reports | Modify | Medium | Existing report structure exists and should be refined |
| Backend | Campaign/offers | Undecided | Medium | Discounts, bundles, free shipping, gifts |
| Backend | Reviews | Modify | Low | Existing review flow found; moderation rules still needed |
| Backend | Roles/permissions | Keep | High | Existing access control should remain |
| Backend | Settings | Modify | High | Existing settings flow should be adapted for TRSP |
| Backend | Firewall/security panel | Undecided | Low | Keep only if actively used |
| Backend | Order source tracking | In Progress | High | `order_sources` is the master dictionary: TRSP Website, POS, App, Knowledge Drive website/app, and Kids; transition from legacy `orders.source` is staged |
| Backend | Order spam management | In Progress | High | Website COD orders that reach the review score are quarantined outside the main order list; admin can confirm or convert them |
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

- Required modules:
- Optional modules:
- Removed/hidden modules:
- Later phase modules:
