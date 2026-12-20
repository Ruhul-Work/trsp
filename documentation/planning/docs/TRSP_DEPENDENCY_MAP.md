# TRSP Module Dependency Map

Use this file before changing any broad module. The goal is to make sure a module change is checked against related modules before implementation.

## Current Dependency Checkpoint - 2026-12-19

The current implementation links Website checkout, direct product orders and POS Add Sale through the shared order/shipping services. Regression QA must check shipping/settings and product weights together with source IDs, totals, payments/transactions, stock, invoices and reports. Website COD spam screening also applies to direct orders; quarantined records must remain outside normal order/stock/report flows until conversion.

POS order edits retain legacy behavior and require a separate paid-order review before migration. Laravel 13 compatibility checks passed within the recorded automated scope; this does not replace full MySQL order-flow or sandbox integration QA. See [resume checklist](TRSP_ROADMAP.md).

## How To Use

When a module changes:

1. Find the module in this dependency map.
2. Review the related modules.
3. Check `TRSP_PROJECT_PLAN.md`, `TRSP_MODULE_REQUIREMENTS.md`, `TRSP_MODULE_DECISIONS.md`, and `TRSP_FEATURE_BACKLOG.md`.
4. Update docs if the change affects scope, behavior, data, reports, permissions, or UI.
5. Suggest the safer approach to the user before making a broad implementation change.

## Core Dependencies

| Module | Depends On | Affects |
| --- | --- | --- |
| Product Management | Category, subcategory, child category, class, subject, author, publisher | Search, landing page, order, POS, reports, stock, edition system |
| Category/Subcategory/Child Category | Product Management | Product listing, filters, reports, admin menu |
| Class | Product Management, subject | Product browsing, student targeting, information collection |
| Subject | Product Management, class/category decision | Search, product pages, reports, landing pages |
| Book Edition System | Product Management, stock, price, images | Product detail, landing page, cart, order, POS, reports |
| Cover Answer System | Product Management, book edition system, public content pages | Product detail, QR flow, landing/answer page routing |
| Product Landing Page | Product Management, order management, spam rules | Direct order form, campaign/offers, reports |
| Order Management | Product, customer, payment, delivery, source tracking | Reports, POS, spam management, representative, stock |
| Order Source Tracking | Order Management | Reports, POS, Knowledge Drive source, Kids source |
| Order Spam Management | Order Management, landing page order form | Main order list, reports, customer/order review |
| Courier Management | Order management, delivery areas, payment/shipping logic | Courier reports, shipping charge, order operations |
| POS System | Product, stock, order, payment | Reports, source tracking, invoices |
| Report Module | Product, order, POS, representative, specimen, information collection | Admin dashboard, business decisions |
| Blog Management | User/admin roles, frontend content | SEO, frontend navigation, portfolio if content overlaps |
| Review List | Product, user/customer, moderation rules | Product detail trust signals, reports, admin workflow |
| Representative Module | Order, information collection, specimen, reports | Role/permission, commission/target if added |
| Specimen Module | Product, representative, stock, delivery, reports | Order flow if specimen converts to sale |
| Daily Quiz Module | User/student information, frontend/auth, reports | Student engagement, rewards if added |
| Information Collection Module | Dynamic form fields, representative, reports | Student database, exports, marketing/order follow-up |
| Portfolio Management | Frontend content, media, admin roles | Public pages, SEO, branding |
| Career Management | Website settings, frontend pages, file upload, admin roles | Public career page, applicant management, notifications |
| Website Settings | Branding, menu/content pages, email/order settings | Frontend identity, footer, contact info, module-level configuration |
| Terms/Privacy Content | Website settings, frontend footer/navigation | Public legal pages, SEO, footer links |
| User Management | Auth, roles/permissions, admin access | Every protected backend module |
| Roles/Permissions | User Management, admin modules | Module access, security, workflow responsibility |

## Existing Panel Rule

This project is already in use. Some existing modules will remain, such as user management and any other working parts the user confirms.

Before removing or hiding an existing module:

- Check whether it is currently used.
- Check routes, controllers, views, models, and admin sidebar links.
- Check whether another module depends on it.
- Prefer hiding from UI before deleting code unless the user explicitly confirms removal.

## Change Impact Checklist

For every module-level change, answer:

- Does this affect database structure?
- Does this affect existing orders/products/users?
- Does this affect reports?
- Does this affect admin permissions?
- Does this affect frontend customer flow?
- Does this affect POS or external order sources?
- Does this affect future modules already planned?

If the answer is yes, update the relevant planning docs before implementation.
