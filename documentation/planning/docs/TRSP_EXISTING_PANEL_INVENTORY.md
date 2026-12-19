# TRSP Existing Panel Inventory

This file tracks what appears to already exist inside the current panel so future TRSP work can reuse, modify, or hide modules safely instead of planning from scratch every time.

This is a working inventory, not a final decision document. Update it whenever a route, controller, model, or view is confirmed to exist or is later found to be unused.

Snapshot date: 2026-08-25

## How To Use

Before broad module work:

1. Check whether the module already exists in active routes, controllers, models, or backend views.
2. Mark whether the TRSP task is likely `Keep`, `Modify`, `Hide later`, or `Build new`.
3. Update `documentation/planning/TRSP_MODULE_DECISIONS.md` if the module decision changes.
4. Update `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md` if the business logic becomes clearer.

## Confirmed Existing In Codebase

The following areas have clear signs of already existing code in routes, controllers, models, views, or sidebar links.

| Area | Evidence Seen | Likely TRSP Action | Notes |
| --- | --- | --- | --- |
| Dashboard | Admin sidebar, dashboard controller/views | Modify | Keep and adapt metrics for TRSP |
| User management | `User` model, backend user controller/views | Keep / Modify | User management is already in use and should remain |
| Customer management | Customer/shop routes under `customers` | Modify | Useful for ecommerce and POS |
| Roles and permissions | `Role`, `Permission`, related controllers/views | Keep | Important shared dependency for all protected modules |
| Product management | Product routes, controller, model, views | Modify | Core catalog exists but needs publication fields |
| Category management | Category routes, controller, model, views | Modify | Already present |
| Subcategory management | Subcategory routes, views, model | Modify | Already present |
| Subject management | Subject routes, controller, model, views | Modify | Separate subject menu already exists in panel |
| Author management | Authors routes/controller/views | Modify | Strong fit for publication catalog |
| Publisher management | Publishers routes/controller/views | Modify | Strong fit for publication catalog |
| Order management | Order controller, model, views, quick search | Modify | Existing sales/order flow should be reused carefully |
| POS | `core/routes/pos.php`, `PosController`, pos module views | Modify | Already active inside backend |
| Courier management | Courier routes/controller/model/views | Modify | Existing module should be reviewed before rebuilding |
| Purchase management | Purchase routes/controller/model/views | Modify | Useful if stock/procurement remains in scope |
| Return management | Return routes/controller/model/views | Modify | Existing after-sale flow already exists |
| Review management | Review model, backend review controller/views, frontend review controller | Modify | Existing review flow can be reused or simplified |
| Website/settings | Settings routes under `OptionController` | Modify | Website, social, core, order, email, general settings already exist |
| Payment methods | Payment method controller/model/routes | Modify | Likely reused for TRSP checkout decisions |
| Order statuses | Order status controller/model/routes | Modify | Existing order state management available |
| Menu management | Menu routes/controller/views/models | Modify | Useful for frontend menu cleanup |
| Campaign/offers/coupons | Campaign, offer, coupon modules | Decide later | Existing ecommerce marketing modules available |
| Home banners/home sections | Home banner/home category modules | Modify | Can support TRSP homepage sections later |
| Blog content data | `Blog`, `BlogCategory`, `BlogComment`, frontend blog controller | Modify | Frontend/data support exists; admin flow should be confirmed later |
| Legal content pages | Frontend `terms_conditions` and `privacy_policy` views | Modify | Public pages exist; admin editing flow still needs confirmation |
| Firewall/security panel | Firewall model/views/sidebar link | Decide later | Keep only if still used operationally |

## Not Yet Confirmed In Active Module Flow

These items are part of the TRSP plan, but active panel support was not clearly confirmed from the quick inventory and should be treated as planned work until verified module-by-module.

| Module / Idea | Current Read | Notes |
| --- | --- | --- |
| Child category as a separate managed layer | Partial | Product taxonomy needs deeper route/model check |
| Academic class taxonomy | Not confirmed | Planned values like `8`, `SSC`, `HSC` should be documented first |
| Book edition system | Not confirmed | Linking editions still needs design and storage decision |
| Order source separation for website, POS, Knowledge Drive website/app, Kids | Partial | Current order flow exists, but source logic still needs TRSP-specific implementation |
| Landing page direct order form flow | Not confirmed | Product/order reuse path still needs confirmation |
| Spam order isolation | Not confirmed | Separate spam storage/workflow needs design |
| Representative module | Not confirmed | Planned but active module not yet found |
| Specimen module | Not confirmed | Planned but active module not yet found |
| Daily quiz module | Not confirmed | Planned but active module not yet found |
| Quiz category management | Not confirmed | Planned together with quiz module |
| Information collection / data bank module | Not confirmed | Dynamic form behavior still needs design |
| Portfolio management | Not confirmed | Planned, scope still open |
| Cover answer system | Not confirmed | QR-to-answer workflow must be designed |
| Career management | Not confirmed | Planned, application workflow still open |

## Working Rule For Future Agents

- Do not assume a module is new just because TRSP needs new business logic.
- Prefer reusing existing routes, controllers, models, and admin menu structure when safe.
- If a module exists but does not fit TRSP yet, mark it `Modify` instead of planning a full rebuild by default.
- If a module is unclear, inspect route, controller, model, sidebar, and view evidence before implementation.
