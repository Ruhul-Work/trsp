# TRSP Existing Panel Inventory

This file tracks what appears to already exist inside the current panel so future TRSP work can reuse, modify, or hide modules safely instead of planning from scratch every time.

This is a working inventory, not a final decision document. Update it whenever a route, controller, model, or view is confirmed to exist or is later found to be unused.

Original snapshot date: 2026-08-25. Latest implementation reconciliation: 2026-12-19.

## Additions Since The Original Snapshot

The table below updates the historical inventory without claiming full regression verification. Code presence was checked against the current routes/models/services; dated user feedback and QA results remain in the work log.

| Area | Current evidence | Verification boundary |
| --- | --- | --- |
| Child category / academic class / subject | CRUD routes, Product child-category/class relations, Subject academic-class relation and form validation | Implemented; real-data product/bundle QA remains |
| Editions | Edition CRUD, linking routes/models and frontend `newerEditionProducts` | Newer-edition cards user-confirmed 2026-09-01; broader regression QA pending |
| Order sources | `Order::orderSource()`, `Order::fromSource()`, Website/POS assignments and list filter | Source schema verified 2026-09-02; saved-order/filter/report QA pending |
| Direct product orders | Product-detail form/payment data and `OrderService::storeDirectProductOrder()` | Implemented; full cart-isolation/payment/order QA pending |
| Spam orders | Quarantine models/service, backend review/conversion and Website COD integration | Phase 1 user-reviewed 2026-09-13; post-upgrade checks remain |
| Weight-based shipping | Shared service, Order Settings keys, Website/direct/POS Add Sale integration | POS automatic shipping user-confirmed 2026-09-14; manual overrides/order persistence and legacy edit review remain |
| Laravel compatibility | Laravel 13/PHP >= 8.3 manifest and upgraded dependencies | 2026-12-17: 18 tests / 42 assertions on PHP 8.3 and 8.4; login/warning resolution later user-confirmed; full MySQL QA pending |

The legacy inventory below remains useful for module discovery. The feature table is reconciled with the newer implementation evidence above; scope decisions and verification boundaries remain separate.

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

## TRSP Feature Implementation Status

This table distinguishes implemented TRSP flows from modules whose workflow still needs confirmation. Schema preparation alone does not mean an active end-to-end module exists.

| Module / Idea | Current Read | Notes |
| --- | --- | --- |
| Child category as a separate managed layer | Implemented; QA pending | CRUD and product/bundle form wiring present |
| Academic class taxonomy | Implemented; QA pending | Class CRUD, subject mapping and product selection/validation present |
| Book edition system | Implemented; cards user-confirmed | CRUD/linking/newer-edition navigation present; broader regression QA pending |
| Order source separation for website, POS, Knowledge Drive website/app, Kids | Website/POS implemented | Six-source master verified; external intake and source reports remain pending |
| Landing page direct order form flow | Implemented; QA pending | Shared product detail/order flow with cart isolation, shipping and COD screening |
| Spam order isolation | Phase 1 user-reviewed | Four-table Website COD quarantine/review/conversion; post-upgrade QA and later enhancements remain |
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
