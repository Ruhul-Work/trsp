# TRSP Work Log

Use this file to keep a human-readable history of decisions and implementation steps.

## 2026-12-17 - Laravel 13 And PHP 8.4 Compatibility

- Request: Upgrade the existing Laravel 10 project to Laravel 13 with compatible packages and run tests; keep planning records under `documentation/planning/`.
- Decision: Retain the current application structure and UI. Updated framework/dependencies, Carbon-dependent OTP and last-login behavior, Sanctum/CSRF configuration, helper autoloading and view bootstrap compatibility.
- Files changed: `core/composer.json`, `core/composer.lock`, affected auth/report controllers, `core/config/sanctum.php`, application CSRF middleware, AppServiceProvider, footer, PHPUnit configuration/tests, AGENTS.md and planning references. Full details: [upgrade report](docs/TRSP_LARAVEL_13_UPGRADE.md).
- Verification: Laravel 13.48.0 installed; 18 tests / 42 assertions passed on PHP 8.3.28 and 8.4.15; 338 PHP files passed syntax checks; package/route discovery and Blade compilation passed. Apache home/login/cart responses were HTTP 200 without deprecation/fatal-error text. Composer's installation audit reported no vulnerability advisories.
- Safety: Tests used SQLite memory fixtures. No configured-database migration/reset or live order/payment/courier action was run. Pre-upgrade Composer working copies were preserved under `.agents/laravel13-before-upgrade/`.
- Follow-up: Perform populated MySQL checkout/POS/order/stock/purchase/return/report QA and sandbox integration checks before production deployment. Known legacy migration limitations are documented in the report.

## Log Template

```md
## YYYY-MM-DD - Short Title

- Request:
- Decision:
- Files changed: 
- Verification:
- Follow-up:
```

## 2026-08-23 - Project Planning Setup

- Request: Create any files needed so TRSP module and feature decisions can be planned before coding.
- Decision: Added lightweight planning files for module decisions, feature backlog, and work history.
- Files changed: `documentation/planning/TRSP_MODULE_DECISIONS.md`, `documentation/planning/TRSP_FEATURE_BACKLOG.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Files created and ready for planning.
- Follow-up: Fill module decisions before removing, hiding, or rebuilding legacy features.

## 2026-08-23 - Initial TRSP Module Plan

- Request: Prepare project plan/documentation for initial TRSP ecommerce modules and future feature updates.
- Decision: Added internal docs under `documentation/planning/docs/` instead of public `documentation/`.
- Files changed: `documentation/planning/docs/TRSP_PROJECT_PLAN.md`, `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md`, `documentation/planning/docs/TRSP_ROADMAP.md`, `AGENTS.md`, `documentation/planning/TRSP_MODULE_DECISIONS.md`, `documentation/planning/TRSP_FEATURE_BACKLOG.md`
- Verification: Planning documents created with the initial 13 module ideas.
- Follow-up: Confirm first release scope and module behavior before implementation.

## 2026-08-23 - Living Planning Workflow

- Request: Clarify the purpose of module decisions and feature backlog, and make the plan useful during ongoing module changes.
- Decision: Keep both files with clearer roles and add a dependency map so agents review related modules before broad changes.
- Files changed: `documentation/planning/docs/TRSP_DEPENDENCY_MAP.md`, `AGENTS.md`, `documentation/planning/docs/TRSP_PROJECT_PLAN.md`, `documentation/planning/TRSP_MODULE_DECISIONS.md`, `documentation/planning/TRSP_FEATURE_BACKLOG.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Planning workflow now explains how to update docs, check dependencies, and suggest safer options before implementation.
- Follow-up: Mark confirmed existing modules, such as user management, as `Keep` when the user confirms them.

## 2026-08-25 - Existing Panel Inventory And Scope Expansion

- Request: Expand TRSP planning docs with the latest requested modules and track which modules already exist in the current panel so future work can proceed step-by-step.
- Decision: Added an existing-panel inventory document, expanded the project/module docs to include courier, cover answer, website setting, legal content, career, and review scope, and updated workflow guidance so future agents check existing modules before broad implementation.
- Files changed: `AGENTS.md`, `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md`, `documentation/planning/docs/TRSP_PROJECT_PLAN.md`, `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md`, `documentation/planning/docs/TRSP_ROADMAP.md`, `documentation/planning/docs/TRSP_DEPENDENCY_MAP.md`, `documentation/planning/TRSP_MODULE_DECISIONS.md`, `documentation/planning/TRSP_FEATURE_BACKLOG.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Existing routes/controllers/views/models were inspected and the planning docs were updated to distinguish reusable modules from still-unconfirmed planned modules.
- Follow-up: When module-by-module implementation starts, verify the exact route/controller/view chain for that module before deciding keep/modify/hide.

## 2026-08-26 - Database Master Table Planning

- Request: Create a master database list so TRSP can reuse existing tables, adjust legacy schema, and add new module tables before development starts.
- Decision: Added a database master planning document that separates reusable tables, update-prone existing tables, and first-pass new tables with relation guidance and creation order.
- Files changed: `AGENTS.md`, `documentation/planning/docs/TRSP_PROJECT_PLAN.md`, `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: The master list was aligned with the existing panel inventory, module requirements, and recent migration audit notes.
- Follow-up: Convert each `Add Now` table into a first-pass field list before manual database creation starts.

## 2026-08-26 - Optional Foundation Table Clarification

- Request: Keep some future-use tables in the master plan without forcing them into the first creation batch.
- Decision: Updated the database master plan so `product_editions`, `product_landing_pages`, `legal_contents`, and `class_subject` stay documented as optional tables that can be created later if the real flow needs them.
- Files changed: `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: The status and phase notes now distinguish required first-pass tables from optional later-use tables.
- Follow-up: Finalize columns only for the confirmed `Add Now` tables before manual database creation starts.

## 2026-08-26 - First-Pass Column Drafts For Confirmed Tables

- Request: Write the first-pass column structure for the confirmed database foundation tables so manual table creation can start next.
- Decision: Added column drafts, relation direction, and index guidance for `child_categories`, `academic_classes`, `product_child_category`, `order_sources`, `quiz_categories`, `information_forms`, `information_form_fields`, `cover_answer_pages`, `careers`, and `career_applications`.
- Files changed: `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: The drafted columns were aligned with the existing legacy schema style where needed and kept flexible for later business-logic changes.
- Follow-up: Review the drafted columns once more with the user, then move into manual database creation in dependency order.

## 2026-08-26 - Foundation Migrations And SQL Prepared

- Request: Prepare standard migrations and raw SQL for the confirmed first-pass foundation tables so the database can be created manually.
- Decision: Added Laravel migration files and one raw SQL script for the confirmed first-pass tables, including indexes, foreign keys, and the `orders.order_source_id` relation update.
- Files changed: `core/database/migrations/2026_08_26_110000_create_child_categories_table.php`, `core/database/migrations/2026_08_26_110100_create_academic_classes_table.php`, `core/database/migrations/2026_08_26_110200_create_product_child_category_table.php`, `core/database/migrations/2026_08_26_110300_create_order_sources_table.php`, `core/database/migrations/2026_08_26_110400_add_order_source_id_to_orders_table.php`, `core/database/migrations/2026_08_26_110500_create_quiz_categories_table.php`, `core/database/migrations/2026_08_26_110600_create_information_forms_table.php`, `core/database/migrations/2026_08_26_110700_create_information_form_fields_table.php`, `core/database/migrations/2026_08_26_110800_create_cover_answer_pages_table.php`, `core/database/migrations/2026_08_26_110900_create_careers_table.php`, `core/database/migrations/2026_08_26_111000_create_career_applications_table.php`, `core/database/sql/2026_08_26_trsp_foundation_phase_1.sql`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: The new artifacts follow the database master plan and use explicit indexes and foreign-key relations for the new foundation tables.
- Follow-up: Create the tables in dependency order and confirm whether `order_source_id` should be backfilled from the legacy `orders.source` values immediately or later.

## 2026-08-26 - Subject To Class Mapping Confirmed

- Request: Make subject management class-aware so each subject can be assigned to one or more academic classes.
- Decision: Confirmed `class_subject` as part of the active database plan, added pivot migration and raw SQL, and updated the subject module to require class selection during create and edit.
- Files changed: `core/app/Models/AcademicClass.php`, `core/app/Models/Subject.php`, `core/app/Http/Controllers/backend/SubjectController.php`, `core/resources/views/backend/modules/subject/index.blade.php`, `core/resources/views/backend/modules/subject/create.blade.php`, `core/resources/views/backend/modules/subject/edit.blade.php`, `core/database/migrations/2026_08_26_111100_create_class_subject_table.php`, `core/database/sql/2026_08_26_trsp_subject_class_mapping.sql`, `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Subject create and edit now include class selection, and the relation is backed by an explicit pivot table design.
- Follow-up: Build the academic class CRUD module next so class records can be managed from the panel instead of only from the database.

## 2026-08-26 - Taxonomy Sidebar And Child Category Module

- Request: Review the existing category and subcategory modules, expose missing taxonomy menus in the sidebar, and add the new child category module in the same backend pattern.
- Decision: Confirmed category and subcategory modules already exist, added the missing subcategory sidebar menu, and created a full child category CRUD module with category-to-subcategory dependent selection.
- Files changed: `core/resources/views/backend/include/sidebar.blade.php`, `core/app/Models/ChildCategory.php`, `core/app/Http/Controllers/backend/ChildCategoryController.php`, `core/resources/views/backend/modules/childcategory/index.blade.php`, `core/resources/views/backend/modules/childcategory/create.blade.php`, `core/resources/views/backend/modules/childcategory/edit.blade.php`, `core/routes/admin.php`
- Verification: Child category routes, views, and controller were wired and syntax-safe, and the create/edit forms now use searchable dropdowns with category-driven subcategory loading.
- Follow-up: Connect child category into product create/edit once class and subject flow is finalized.

## 2026-08-26 - Subject Module Cleanup

- Request: Fix obvious subject module issues and align the UI with the class-aware subject flow.
- Decision: Corrected the subject slug validation table, fixed wrong back links in subject create/edit, and updated the subject forms so class selection is part of the required data entry flow.
- Files changed: `core/app/Http/Controllers/backend/SubjectController.php`, `core/resources/views/backend/modules/subject/create.blade.php`, `core/resources/views/backend/modules/subject/edit.blade.php`, `core/resources/views/backend/modules/subject/index.blade.php`
- Verification: Subject controller syntax checked successfully, and the subject create/edit/list views now reflect the class-linked structure.
- Follow-up: Add class-aware subject filtering inside product create/edit so the product form only shows valid subjects for the chosen class.

## 2026-08-26 - Academic Class CRUD Added

- Request: Build the full academic class CRUD module and expose it in the backend sidebar.
- Decision: Added a dedicated academic class controller, views, routes, search endpoint, and sidebar menu following the panel's existing CRUD pattern.
- Files changed: `core/app/Http/Controllers/backend/AcademicClassController.php`, `core/resources/views/backend/modules/academic_class/index.blade.php`, `core/resources/views/backend/modules/academic_class/create.blade.php`, `core/resources/views/backend/modules/academic_class/edit.blade.php`, `core/routes/admin.php`, `core/resources/views/backend/include/sidebar.blade.php`, `documentation/planning/TRSP_MODULE_DECISIONS.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Route, view, and controller structure now matches the existing backend module pattern for master data.
- Follow-up: Use the new class module to seed class records, then connect product create/edit to class-based subject filtering.

## 2026-08-27 - Product Class And Subject Linking

- Request: Bring academic class and subject into product create/edit so products can follow the class-wise subject structure already added in the panel.
- Decision: Activated `product_class` as part of the live database plan, added migration and raw SQL for the pivot, updated product create/edit to load class selection, filtered subject search by selected classes, and added backend validation so subjects cannot be assigned outside the chosen classes.
- Files changed: `core/app/Models/AcademicClass.php`, `core/app/Models/Product.php`, `core/app/Http/Controllers/backend/SubjectController.php`, `core/app/Http/Controllers/backend/ProductController.php`, `core/resources/views/backend/modules/product/create.blade.php`, `core/resources/views/backend/modules/product/edit.blade.php`, `core/database/migrations/2026_08_27_100000_create_product_class_table.php`, `core/database/sql/2026_08_27_trsp_product_class_mapping.sql`, `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Product create/edit now expose class selection, subject search sends selected class ids, and the controller rejects subject assignments that do not belong to the chosen classes.
- Follow-up: Create the `product_class` table in the database, then connect class and subject filters into any remaining product-related forms if those flows will also assign subjects.

## 2026-08-27 - Product Child Category Taxonomy Wiring

- Request: Start child category support inside the product form so taxonomy can move beyond category-only assignment.
- Decision: Re-enabled product subcategory usage, added child category selection to standard and bundle product forms, added backend taxonomy validation, and introduced a child-category fetch endpoint so the form now follows `Category -> Subcategory -> Child Category`.
- Files changed: `core/app/Models/Product.php`, `core/app/Http/Controllers/backend/ProductController.php`, `core/app/Http/Controllers/backend/SubcategoryController.php`, `core/app/Http/Controllers/backend/ChildCategoryController.php`, `core/routes/admin.php`, `core/resources/views/backend/modules/product/create.blade.php`, `core/resources/views/backend/modules/product/edit.blade.php`, `core/resources/views/backend/modules/product/bundle_create.blade.php`, `core/resources/views/backend/modules/product/bundle_edit.blade.php`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: PHP syntax checks passed for the touched controllers and model, and the product forms now contain `child_category_id` wiring plus taxonomy fetch hooks.
- Follow-up: Test create/edit with real category trees and confirm whether product list, filters, or frontend product detail pages should expose child category next.

## 2026-08-29 - Edition Foundation Schema Prepared

- Request: Finalize the first-pass edition database structure so edition CRUD, product edition dropdowns, and later product-linking work can be built on a clean foundation.
- Decision: Kept each edition as a separate product, added a normalized `editions` master plan, added `products.edition_id` as the future reference field, and prepared group-plus-order linking tables instead of a loose pairwise link table.
- Files changed: `core/database/migrations/2026_08_29_100000_create_editions_table.php`, `core/database/migrations/2026_08_29_100100_add_edition_id_to_products_table.php`, `core/database/migrations/2026_08_29_100200_create_product_edition_groups_table.php`, `core/database/migrations/2026_08_29_100300_create_product_edition_group_products_table.php`, `core/database/sql/2026_08_29_trsp_edition_foundation.sql`, `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md`, `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Schema design aligns with the confirmed backend flow of selecting a main product, assigning linked edition products, and tracking their forward order.
- Follow-up: After the database is created, build the edition CRUD module and convert product edition entry from free text to a creatable Select2 flow backed by the `editions` table.

## 2026-08-29 - Edition CRUD And Product Select2 Wiring

- Request: Start the edition module so admin can manage editions first, then select or create them directly from product create/edit before edition-linking work starts.
- Decision: Added a dedicated `Edition` CRUD module, exposed it in the sidebar, kept deletion guarded when an edition is already used by products, and converted product and bundle product forms from free-text edition input to a creatable Select2 flow that stores `edition_id` while still syncing the legacy `products.edition` text field.
- Files changed: `core/app/Models/Edition.php`, `core/app/Models/Product.php`, `core/app/Http/Controllers/backend/EditionController.php`, `core/app/Http/Controllers/backend/ProductController.php`, `core/routes/admin.php`, `core/resources/views/backend/include/sidebar.blade.php`, `core/resources/views/backend/modules/edition/index.blade.php`, `core/resources/views/backend/modules/edition/create.blade.php`, `core/resources/views/backend/modules/edition/edit.blade.php`, `core/resources/views/backend/modules/product/create.blade.php`, `core/resources/views/backend/modules/product/edit.blade.php`, `core/resources/views/backend/modules/product/bundle_create.blade.php`, `core/resources/views/backend/modules/product/bundle_edit.blade.php`, `documentation/planning/TRSP_MODULE_DECISIONS.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Focused syntax checks passed for the new model and controllers, and product forms now accept either an existing edition id or a newly typed edition name that is created on save.
- Follow-up: Seed or backfill common editions if needed, then build the edition-linking page using `product_edition_groups` and `product_edition_group_products`.

## 2026-08-29 - Edition Linking Module Started

- Request: Start the backend edition linking module so one main product can be linked with multiple newer edition products using an explicit order.
- Decision: Added a dedicated edition linking admin module backed by `product_edition_groups` and `product_edition_group_products`, kept the main product as order `0`, added duplicate/conflict validation so one product cannot silently belong to multiple edition groups, and exposed list/create/edit pages plus sidebar access.
- Files changed: `core/app/Models/Product.php`, `core/app/Models/ProductEditionGroup.php`, `core/app/Models/ProductEditionGroupProduct.php`, `core/app/Http/Controllers/backend/ProductEditionGroupController.php`, `core/routes/admin.php`, `core/resources/views/backend/include/sidebar.blade.php`, `core/resources/views/backend/modules/edition_linking/index.blade.php`, `core/resources/views/backend/modules/edition_linking/create.blade.php`, `core/resources/views/backend/modules/edition_linking/edit.blade.php`, `documentation/planning/TRSP_MODULE_DECISIONS.md`, `documentation/planning/TRSP_FEATURE_BACKLOG.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: The module structure follows the existing backend pattern and the controller enforces unique linked product usage plus unique forward sort order per group.
- Follow-up: Test create/edit/delete with real products, then wire frontend product detail pages to show only newer linked editions.

## 2026-08-29 - Edition Linking Selection Guard Tightened

- Request: Investigate why a newer-edition product was being blocked with the "main product cannot be added again" message during edition linking.
- Decision: Tightened the linked-product selector so it now excludes the current main product and already-added linked products from search results, added clearer search labels with edition, code, and product id, improved the backend duplicate message so the exact conflicting main product is shown, and finally made the controller ignore any accidental duplicate main-product id coming from the linked payload so valid edition members can still save safely.
- Files changed: `core/app/Http/Controllers/backend/ProductEditionGroupController.php`, `core/resources/views/backend/modules/edition_linking/create.blade.php`, `core/resources/views/backend/modules/edition_linking/edit.blade.php`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: PHP syntax check passed for the controller, the linked-product search now receives `exclude_ids`, and the previously blocked test case now saves successfully after the controller filters the accidental duplicate main-product payload.
- Follow-up: Decide whether to trace and fully remove the extra frontend payload source now, or move ahead to the next edition-linking step since the backend flow is working safely.

## 2026-08-29 - Frontend Newer Edition Switching Added

- Request: Start the next edition-system step by showing only newer linked editions on the frontend single product page.
- Decision: The frontend product detail controller now loads the current product's edition-group membership and passes only higher `sort_order` linked products to the detail views, so older/main product pages can show newer editions while the latest edition page stays clean with no backward links. After the duplicate `core/core` tree was removed, the legacy book-detail source disappeared from Laravel's real view path, so product detail was temporarily normalized to the working `stationary_detail` template to keep the frontend alive.
- Files changed: `core/app/Http/Controllers/frontend/ProductController.php`, `core/resources/views/frontend/modules/product/stationary_detail.blade.php`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: PHP syntax check passed for the frontend product controller, and the active detail template now receives `newerEditionProducts` without depending on the removed duplicate view tree.
- Follow-up: Test one chain with 2 or 3 linked editions in the browser, then decide whether to rebuild a dedicated book-detail Blade under `core/resources/views/frontend/modules/product/single_book_detail.blade.php` or keep one unified detail template.

## 2026-09-01 - Book Detail View Restored And Edition Cards Verified

- Request: Confirm the correct frontend book detail view after the duplicate `core/core` directory was removed and review the current edition-card behavior.
- Decision: Restored book products to the real `single_book_detail` view under `core/resources/views/frontend/modules/product/`, while keeping non-book products on `stationary_detail`. The detail controller continues to pass only linked products with a higher `sort_order`.
- Verification: The book detail page is loading, and the user confirmed that edition-wise linked products are appearing as small cards. The latest edition remains free of backward edition cards by design.
- Follow-up: Finish product-detail QA, then move to order-flow integration, beginning with confirming legacy order compatibility and `order_source_id` handling.

## 2026-09-02 - Order Source Database Transition Prepared

- Request: Start the order-system work step by step, beginning with the database structure and manual SQL.
- Decision: Prepared the master `order_sources` table and `orders.order_source_id` relation for manual creation, defined the official source rows as TRSP Website, TRSP POS, TRSP App, Knowledge Drive Website, Knowledge Drive App, and Kids, and preserved the legacy `orders.source` key during the transition because active POS, checkout, stock, and gift code still relies on it.
- Files changed: `core/database/migrations/2026_09_02_100000_seed_trsp_order_sources.php`, `core/database/migrations/2026_09_02_100100_add_order_source_reporting_index.php`, `core/database/sql/2026_09_02_trsp_order_source_setup.sql`, `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md`, `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md`, `documentation/planning/TRSP_MODULE_DECISIONS.md`, `documentation/planning/TRSP_FEATURE_BACKLOG.md`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Both new migrations passed PHP syntax checks. The SQL inserts or updates source rows safely, backfills only null source IDs, and adds a source-plus-date reporting index.
- Follow-up: Run the manual SQL after confirming the current `orders` storage engine and the absence of the new composite index. Then add the `OrderSource` model/relation and wire Website and POS order creation to save the matching master source ID.

## 2026-09-02 - Order Source Database Verified

- Verification: In the `royal` database, `order_sources` contains all six planned channels, `orders.order_source_id` exists with both lookup/report indexes, `orders` is InnoDB, and `orders_order_source_id_foreign` is present. A later manual `ALTER TABLE` correctly returned a duplicate-constraint error because the FK had already been created by the setup script.
- Decision: Treat the order source database foundation as complete. Do not run the FK statement again.
- Follow-up: Add the `OrderSource` model/relation, then update Website and POS order creation to set the normalized source ID while retaining the legacy `source` key for compatibility.

## 2026-09-02 - Website And POS Source IDs Wired

- Request: Use the source master ID for new orders while keeping the existing direct source values working.
- Decision: Added the `OrderSource` model, added the `Order::orderSource()` relation and `order_source_id` to the fillable attributes, and updated the shared `OrderService` so POS and Website order creation resolve source IDs by slug while continuing to save legacy `source` values.
- Files changed: `core/app/Models/OrderSource.php`, `core/app/Models/Order.php`, `core/app/Services/OrderService.php`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: The existing source creation points remain unchanged apart from the additional normalized ID assignment; missing source rows safely leave the new nullable ID empty without breaking legacy order creation.
- Follow-up: Place one test Website order and one test POS order, then verify `orders.source`, `orders.order_source_id`, and the `orderSource` relation before adding App/API source handling.

## 2026-09-02 - Frontend Category And Checkout Location Resilience

- Request: Preserve existing product and checkout data logic after the order source integration.
- Decision: Made the Home category section safe when no category-section records exist, preventing an empty `FIELD(id, )` query. Checkout divisions are now loaded server-side, while district and upazila remain dependent AJAX selections through the existing place endpoints.
- Files changed: `core/app/Http/Controllers/frontend/HomeController.php`, `core/app/Http/Controllers/frontend/CheckoutController.php`, `core/resources/views/frontend/modules/checkout/order_form.blade.php`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: The Home controller syntax check passed; the source-ID changes do not touch product or location queries.
- Follow-up: Refresh the home page and checkout page, select a division, then confirm district and upazila populate. If a dependent list remains empty, verify the corresponding location table data and AJAX response next.

## 2026-09-10 - Order Item Child Category Snapshot

- Request: Store the product child-category relation on order items alongside category and subcategory data.
- Decision: Added nullable `orders_items.child_category_id` as a JSON ID snapshot, matching the existing legacy category/subcategory storage pattern.
- Files changed: `core/database/migrations/2026_09_10_100000_add_child_category_id_to_orders_items_table.php`, `core/app/Models/OrderItem.php`, `core/app/Services/OrderService.php`, `core/app/Services/OrderServiceBck.php`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: Website, POS/legacy, gift, and bundle order-item write paths now copy product child-category IDs; touched PHP files passed syntax checks.
- Follow-up: Create a new test order containing a product with child category assignment and verify the JSON value in `orders_items.child_category_id`. Existing orders will remain empty unless a separate backfill is approved.

## 2026-09-10 - Order List Source Filter

- Request: Add order-source filtering to the order list now and keep the logic reusable for future reports.
- Decision: Added an active `order_sources` dropdown to the main order list and introduced the reusable `Order::fromSource()` query scope based on `orders.order_source_id`.
- Files changed: `core/app/Models/Order.php`, `core/app/Http/Controllers/backend/OrderController.php`, `core/resources/views/backend/modules/order/index.blade.php`, `documentation/planning/TRSP_WORK_LOG.md`
- Verification: PHP syntax checks passed for the model and controller; the filter value is sent through the existing server-side DataTable request.
- Follow-up: Verify Website and POS filters with real orders, then reuse `Order::fromSource()` in source-wise reports when the report module is started.

## 2026-09-12 - Order Spam Management Foundation

- Request: Start a separate spam-order workflow without inserting suspicious orders into the normal order list.
- Decision: Confirmed a four-table design: `spam_orders`, `spam_order_items`, `spam_order_shippings`, and `spam_order_logs`. Current review state is a direct `spam_orders.review_status` value, while logs preserve every action; a separate status master table is intentionally deferred.
- Database: Added matching Laravel migrations and manual SQL at `core/database/sql/2026_09_12_trsp_spam_order_foundation.sql`. New spam child tables use cascade FKs to `spam_orders`; source and converted-order FKs use the verified InnoDB tables. Uncertain legacy parent relations stay indexed rather than forcing fragile FKs.
- Application: Added spam models, a score-based `SpamOrderService`, backend list/detail/review actions, sidebar access, and a neutral customer review page. Website COD requests scoring 40 or more are saved only to the spam queue. POS and prepaid payment routes continue through the existing order flow unchanged.
- Review rules: repeat active orders by phone within 24 hours, repeat same product by phone, repeated cancelled/returned history, the same address used by multiple phones, and total quantity of 20 or more. Rules are stored with their scores on the spam record for review traceability.
- Conversion: Admin can confirm spam or convert a reviewed record into a new pending normal order. Conversion retains the original spam record and its `converted_order_id` audit link; no normal order is present before conversion.
- Verification: Focused PHP syntax checks passed for all new/changed PHP files, and all four `spam-orders.*` backend routes are registered. Database/browser verification remains pending until the manual SQL is run.
- Follow-up: Run the spam foundation SQL in `royal`, submit one deliberately high-score Website COD test order, verify it appears only in Spam Orders, then test both Confirm Spam and Convert to Normal Order.

## 2026-09-13 - Order Spam Management Phase 1 Verified

- Verification: User reviewed the Spam Orders list and detail page. Customer, delivery location, score, triggered rules, items, review actions, and normal-order conversion flow are acceptable for the current phase.
- Fix: Replaced raw division, district, and upazila IDs on the detail page with their related location names through `SpamOrderShipping` relations.
- Status: The initial Website COD quarantine/review workflow is usable. POS, app/API intake, manual migration of existing normal orders to spam, and dynamic spam-rule configuration remain later enhancements.
- Next logical dependency: Build the product landing-page/direct-order flow, reusing the normal order service and the spam pre-check before any normal order is created.

## 2026-09-13 - Direct Product Order Flow Started

- Decision: The existing product detail view remains the TRSP product landing surface. Its Buy Now action opens an inline single-product form below the detail card without changing the visitor's normal cart or coupon session.
- Safety: Direct orders calculate product price, payment availability, shipping, and product snapshots on the server. COD uses the existing spam assessment before a normal order is created; prepaid follows the existing payment route without spam quarantine.
- Database: No additional table is required because direct orders remain normal website orders with the existing `orders`, `orders_items`, shipping, transaction, source, and spam-review records.

## 2026-09-14 - Configurable Weight-Based Shipping Started

- Decision: Website checkout and direct product orders will use one shared shipping calculation for every payment method: any chargeable order starts at 70 up to 1kg, then adds 20 for every started additional 1kg.
- Configuration: Added four Order Settings option keys: `shipping_base_weight_kg`, `shipping_base_charge`, `shipping_extra_weight_step_kg`, and `shipping_extra_weight_charge`. The existing `options` table and generic Order Settings create/update flow are reused; no migration is needed.
- Compatibility: Legacy COD/prepaid option values remain until POS is explicitly migrated to the shared weight rule.
- Follow-up: Add the shared calculator service, delegate legacy helper functions, update website cart/checkout and direct-order displays plus final server-side order calculation, then QA boundary weights and free-shipping products.

## 2026-09-14 - Website Weight-Based Shipping Completed

- Implementation: Added `ShippingChargeService` as the single website shipping calculator. Cart AJAX totals, checkout payment selection, direct product-order live totals, and final Website order persistence now use it; browser-submitted shipping values cannot override the final server calculation.
- Weight unit: `products.weight` is already maintained in grams by the product forms. The shared service converts grams to kilograms before applying the configurable slabs, so two 750g items total 1.50kg and cost 90 with the current 1kg/70 plus 1kg/20 configuration.
- Bundle handling: A bundle uses the sum of its component product weights and quantities when available; its own weight remains a fallback for incomplete legacy bundle data.
- Compatibility: Product free-shipping rules continue to return zero shipping for a fully free shipment. POS remains on its existing shipping flow until its dedicated migration step; no POS behavior was changed here.
- Verification: PHP syntax checks and Blade view cache completed successfully. Live direct-order shipping returned 0.60kg and 70 for two copies of an existing 300g product; the 1.50kg boundary returned 90 in a focused service check.
- Follow-up: Save and verify the four Order Settings values in the admin panel, then place website checkout and direct-order QA orders across 1.00kg and 1.01kg boundaries before migrating POS.

## 2026-09-14 - POS Weight-Based Shipping Verified

- Decision: POS shipping defaults to the same shared weight-based calculation used by Website checkout and direct orders. The existing editable POS shipping field stays available, and an operator-entered value including `0` is treated as a manual override.
- Safety: Automatic shipping will be recalculated by the server when an order is saved. Manual shipping is retained only after the POS screen marks it as an intentional override, preventing normal browser values from replacing the automatic amount.
- Compatibility: Existing POS order source, customer/shipping data, transactions, stock, coupons, and packing/discount fields remain in their current flow. Existing order edits will remain on their legacy manual behavior until the create flow is verified.
- Implementation: Added the authenticated POS shipping-summary endpoint and connected the active Add Sale cart to it. Product add, remove, or quantity change now requests the shared `ShippingChargeService` result instead of using the legacy JavaScript formula. The save path recalculates automatic shipping on the server and rebuilds the order total with that amount.
- Manual behavior: Editing the Shipping field switches the current cart to manual mode. A pending automatic request is aborted so it cannot overwrite the operator's input; `0` is accepted as no shipping. The Auto button restores the current weight-based amount.
- Verification: PHP syntax checks passed, the POS route is registered, Blade cache compiled, and an isolated endpoint request returned 0.60kg and 70 for two copies of an existing 300g product.
- Verification: User browser-tested the POS Add Sale flow and confirmed that automatic shipping charge calculation is working.
- Follow-up: Test manual `0`, manual non-zero amount, and Auto reset during normal operator use. Migrate the existing POS order edit screen only after its current paid-order special behavior is reviewed separately.
