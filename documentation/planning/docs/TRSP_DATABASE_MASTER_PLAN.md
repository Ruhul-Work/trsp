# TRSP Database Master Plan

## 2026-12-26 support/permission slice applied locally

User approved live role inheritance with additive per-user extras and the next Order support slice. Add nullable users.extra_permissions JSON, preserving legacy user_permission as a compatibility snapshot; initialize extras as stored permission IDs minus the current role template, without changing role definitions. Existing historical intent for overlapping manual grants is not recoverable; explicitly saved extras after rollout remain independent even if also in the role. Add nullable indexed orders.support_user_id referencing users with restricted deletion, nullable estimate_date, and nullable order_logs.reason for per-event notes. Existing orders remain unassigned; no stock/payment/history rewrite. Deliver scoped Laravel migration and SQL alternative; use existing order_logs, not another support history table. Assignment/notes get permission catalogue entries with no automatic grants.

Migration `2026_12_26_100000` is applied to local royal; SQL alternative is `2026_12_26_trsp_order_support_and_user_extras.sql`. Original-column fingerprints for users/orders/logs/roles/stocks/items/transactions/products are unchanged. Two catalogue rows were added, no role template or direct new-action grant was changed. Rolled-back MySQL support writes and SQL cursor-backfill checks passed; evidence in WORK_LOG. Apply the scoped migration to other deployments before using this code.

## Representative foundation applied locally — 2026-12-24

Migration 2026_12_24_140000 is Ran. representatives uses InnoDB with id/name/phone/address/status, actor audit fields, timestamps and soft deletion. Name/phone/status are indexed; phone is not unique. orders.representative_id is nullable/indexed with ON DELETE RESTRICT. Existing 34 orders remain null; no reference/history attribution was imported or backfilled. Customer/user/shipping identity remains separate, with no duplicate shipping Representative column.

Four new View/Create/Edit/Delete permission catalogue rows were added under Representatives; all previous permission rows and all user grants are unchanged. No staff access was automatically assigned.

Migration verification preserved the seven existing business-table fingerprints (ignoring the new null column) and users. Rolled-back MySQL checks preserved all nine affected table fingerprints after master/order creation, inactive edit preservation, audited unlink and deletion guards. No QA rows remain. The SQL alternative compiled and its aligned-schema rerun changed no orders/master/permissions. Protect linked records including deleted orders through the service; deactivation preserves selectable historical attribution.

## Order correctness foundation applied locally — 2026-12-24

Migration 2026_12_24_130000 added nullable unique order_logs.request_key (UUID). Old logs remain null; no payment/snapshot backfill occurred. Reuse order_logs for the durable manual payment batch receipt: payment rows, recalculated order status and keyed audit commit together under the order lock. Replay keys are order/operator-bound and remain after payment soft deletion.

orders, orders_items, stocks, products, order_transactions, order_logs and pending_stock_updates were all InnoDB. Migration preserves these seven tables' existing-row fingerprints. Rolled-back MySQL stock/payment/audit/delete integration also restored all fingerprints with no retained QA rows. The SQL alternative compiled and passed an aligned-schema no-op; the Laravel migration performed the actual schema installation. Re-run is guarded by column/index checks; no engine conversion was needed.

## Status semantic alignment applied locally — 2026-12-24

Migration 2026_12_24_120000 is Ran locally. Snapshot: storage/app/private/order-status-alignment/20261224_102419_110933.json (ignored/private, not committed). Snapshot comparison verified all 34 order references: Pending 0=24, Confirmed 1=1, Completed 4=2, Cancelled 5=4, Hold 7=3, including deleted orders. Canonical master contains all 9 rows. Re-running alignment remaps zero records. orders.order_status_id is already a non-null signed int without a default, so no type/default alteration was needed.

order_logs.status_scheme was added with legacy_current_v1 as its default; original JSON is retained and new model logs explicitly use trsp_reference_v1. The standalone SQL alternative passed session-only MySQL temporary-table checks (all legacy IDs, zero insertion, rerun, mode restoration and custom-map rejection); it was not run against live business tables.

User requested old TRSP IDs 0–7 in the current status master, with existing Return retained as extension 8. Existing orders (including deleted rows) must be remapped once by meaning: 1->0, 2->1, 3->2, 4->3, 5->5, 6->8, 7->4, 8->7. Use one CASE update, not sequential overlapping updates. Guard canonical fingerprints, unknown/custom references and transactional engines. Preserve a pre-alignment snapshot; do not alter stock/payment/totals.

MySQL Pending ID 0 requires NO_AUTO_VALUE_ON_ZERO when inserting the canonical rows; restore the session SQL mode afterward. Historical order_logs JSON retains original IDs and receives a legacy scheme marker; new logs identify the reference scheme. Forward migration and its standalone SQL alternative must be guarded against a second remap. No Representative table exists locally; its master/order link needs a separate future migration and implementation assignment.

## Book review moderation applied locally 2026-12-23

Migration 2026_12_23_130000 is Ran locally. reviews, products, stocks, pending_stock_updates and edition group tables were verified as InnoDB before rolled-back integration checks. Synthetic review moderation/edition navigation passed with no retained fixtures. The companion SQL was not executed. No additional edition/stock schema was required. See [verification](TRSP_MODULE_REQUIREMENTS.md#book-management).

Extend reviews with status default 1 to preserve existing publication, nullable audit fields and deleted_at. New customer submissions explicitly use status 0 until published by an admin. Soft deletion preserves review/homepage-link history. No historical content cleanup or stock backfill is included. Verify target schema before the scoped migration.

## Product tag master applied locally 2026-12-23

Reuse tags(id, name, timestamps). Add nullable created_by, updated_by, deleted_by and deleted_at. Add product_tag with a unique product_id/tag_id pair, indexed tag_id and timestamps. Preserve blog_tag and products.product_tags. Product tags are synced transactionally when the new selector is submitted. No historical text backfill or permission assignment is included. The 120000 tag management and 120100 transaction migrations are applied locally. The follow-up corrects the MyISAM server default for the new relation table, ensures tags/product_tag use InnoDB and verifies both foreign keys. SQL companions remain alternative deployment artifacts. A rolled-back local check verified save, edit preload, clearing, deletion protection and legacy text preservation.

## Product catalog schema applied locally 2026-12-22

Add `classification`, `subtitle`, `exam_year`, `royal_id`, nullable unique `sku`, `min_order_qty` default 1, nullable `max_order_qty`, `specifications`, `return_policy`, `product_tags`, `meta_keywords` and `country_origin` to products. Change `published_year` to nullable VARCHAR(100), preserving existing values. Use the dated catalog migration or its companion SQL once per database. Local migration applied on 2026-12-22. The SQL alternative was not executed locally. Specifications store a JSON list in TEXT and retain compatibility with earlier newline text. Country origin stores the selected existing country name. Rollback requires an explicit migration preserving publication/catalog data. No historical stock reset or backfill is included. Existing `stocks` initial/adjustment movement types support manual entries without a new table.

Purpose: Create one working master list of database tables so TRSP can reuse the legacy schema, adjust important existing tables, and add new tables in a cleaner way before module-by-module development starts.

## Ecommerce Stock Scope - 2026-12-21

- Implemented and verified locally on 2026-12-22. Manually supplied opening/product stock creates a corresponding `stocks` record. Manual sales and ecommerce orders use that same ledger for deductions; product available stock stays consistent with it.
- Reuse existing `products`, `stocks` and stock-update plumbing where possible. The migration defines `initial`, `adjustment`, `sale`, `purchase` and `return` types, but the revised recalculation includes all five types, excludes deleted movements and resets an empty active ledger to zero. A rolled-back local InnoDB check verified initial 17 and adjustment -5 produce product/ledger 12.
- Legacy purchase movements/data must not disappear from stock totals just because the Purchase UI is hidden. No table deletion, stock reset, historic backfill or new migration is authorized by this documentation change.
- Purchase/procurement/standalone warehouse workflows are out of active scope; manual opening stock is not a supplier purchase. No external POS stock synchronization is confirmed.

This document is for database planning, not final SQL. The current panel already has many working tables. Those should remain reusable. New TRSP tables should be added with better relation, index, and foreign key discipline so the schema does not become more messy over time.

Snapshot date: 2026-08-26

## Implementation Reconciliation - 2026-12-19

The original `Add Now` list and column drafts describe schema planning, not a command to recreate tables. No live database/schema audit or migration is performed by this documentation update.

- `child_categories`, `academic_classes`, class/subject and product taxonomy mappings have migration/SQL artifacts and application wiring. Verify the target environment before applying any pending schema change.
- `editions`, `products.edition_id`, `product_edition_groups` and `product_edition_group_products` back the implemented edition flow; frontend cards were user-confirmed on 2026-09-01.
- The six `order_sources` rows, `orders.order_source_id`, indexes and foreign key were verified on 2026-09-02. Website/POS assignment and order-list filtering are wired; do not rerun initial FK creation blindly or overwrite legacy `orders.source` values.
- Four spam tables back the Phase 1 workflow user-reviewed on 2026-09-13. Post-upgrade quarantine/conversion QA is still pending.
- `orders_items.child_category_id` snapshot writing is implemented; verify a newly saved order. Historical orders are not automatically backfilled.
- Direct product orders reuse normal order storage and the separate spam queue. `product_landing_pages` is not needed for the current shared detail form; `product_landing_orders` is not part of the current phase.
- Shared shipping reuses four keys in `options`; the shipping implementation required no new table.
- Later module foundation migrations/SQL do not establish that the full Representative, Specimen, Quiz, Information Collection, Career, Portfolio or Cover Answer workflow is implemented.
- Laravel 13 upgrade did not run migrations/reset against the configured application database. The limited SQLite fixtures are not a complete fresh-install migration test; known legacy migration limitations are recorded in [the upgrade report](TRSP_LARAVEL_13_UPGRADE.md).

## Storage Engine - 2026-12-20

- Decision (user confirmed 2026-12-20): every table uses InnoDB. 49 of 110 tables in the local `royal` database were MyISAM, including `order_transactions`, `orders_items`, `order_logs`, `stocks`, `options`, `permissions` and the purchase and return tables. MyISAM ignores transactions, so `DB::transaction()` could not roll back payments, order items, stock rows or logs.
- Conversion file: `core/database/sql/2026_12_20_trsp_convert_myisam_to_innodb.sql`. It only changes the engine; columns, data and indexes stay the same.
- Live database: take a backup first and run the file's check queries (MyISAM list, zero dates). `ALTER TABLE ... ENGINE=InnoDB` copies each table and locks it while it runs, so run it at a quiet time.
- New tables must be created with `ENGINE=InnoDB`.

## Working Rule

- Existing working tables stay in use unless a real project need forces a structural change.
- Existing tables may be updated for TRSP fields, better relations, or reporting needs.
- New tables should follow cleaner patterns even if some legacy tables do not.
- If a module's logic is still moving, create the minimum safe table foundation first and expand later.
- Manual database creation is acceptable for now, but every table decision should still be tracked here.

## Design Rules For New Tables

When adding new TRSP tables, prefer these rules unless the existing module structure clearly requires something else:

- Use plural snake_case table names such as `child_categories`, `academic_classes`, `career_applications`.
- Use `id` as `unsignedBigInteger`/Laravel `bigIncrements` style primary key.
- Use `{related_model}_id` naming consistently for foreign key columns.
- Add indexes on lookup-heavy fields such as slugs, status, sort order, source identifiers, and relation columns.
- Add real foreign keys for new tables when the parent table is stable enough.
- Avoid storing multiple IDs in one text column.
- Prefer lookup tables or simple strings over hard enums when the business list may grow.
- Use `timestamps()` by default for new operational/content tables.
- Use `softDeletes()` only when recovery/history is genuinely useful.

## Status Guide

- `Reuse`: Table already exists and can stay as the base
- `Update`: Table already exists but will likely need TRSP field/relation/index work
- `Add Now`: New table should be part of the first database foundation pass
- `Optional`: Keep the table in the master plan now and create it when the real module flow proves it is useful
- `Provisional`: New table is expected, but exact structure may change during module work

## Existing Table Foundation

These tables already give TRSP a usable baseline and should be treated as the current foundation.

| Domain | Existing Tables | Status | Notes |
| --- | --- | --- | --- |
| User and access | `users`, `role`, `permissions` | Reuse / Update | Access control exists; cleanup and normalization may come later |
| Product core | `products`, `categories`, `subcategories`, `subjects`, `authors`, `publishers`, `variants`, `stocks` | Reuse / Update | Strong legacy base for publication catalog |
| Product relations | `author_product`, `category_product`, `product_subcategory`, `product_subject`, `product_variant` | Reuse / Update | Logical relations exist, DB-level constraints are weak |
| Order core | `orders`, `orders_items`, `order_statuses`, `order_shippings`, `order_transactions`, `order_logs` | Reuse / Update | Existing order flow should remain the main base |
| Delivery and payment | `couriers`, `payment_methods` | Reuse / Update | Keep and adapt for TRSP shipping/payment logic |
| Purchase and return | `purchases`, `purchase_items`, `purchase_transactions`, `return_products`, `return_items`, `return_transactions` | Reuse / Update | Useful for operations if stock/procurement remain active |
| Settings and content | `options`, `menus`, `sub_menus`, `child_menus`, `child_sub_menus`, `pages` | Reuse / Update | Existing settings/content base can be extended |
| Blog and reviews | `blogs`, `blog_categories`, `blog_comments`, `tags`, `reviews`, `review_sections` | Reuse / Update | Existing content/review base available |
| Homepage sections | `home_categories`, `home_banner1s`, `home_banner2s`, `home_cart1s`, `sliders`, `sub_sliders` | Reuse / Update | Can support future TRSP homepage planning |
| Geography | `countries`, `divisions`, `cities`, `upazilas`, `unions` | Reuse / Update | Useful for shipping/address logic if kept consistent |

## Existing Tables Likely To Need TRSP Updates

These are the most likely legacy tables to receive direct changes while TRSP grows.

| Existing Table | Why It Likely Needs Updates | Likely Direction |
| --- | --- | --- |
| `products` | Publication metadata, edition logic, landing/cover-answer support, better relation fields | Add fields and tighten related tables |
| `categories` | Current taxonomy is not enough for child category/class planning | Keep base, extend around it |
| `subcategories` | Will need alignment with child category structure | Keep base, extend around it |
| `subjects` | Subject is important and should stay first-class | Keep and connect more clearly |
| `orders` | Source handling, landing orders, spam flow, courier/reporting logic | Add fields or supporting tables |
| `orders_items` | Naming/relations may need cleanup later | Keep for now, tighten around it |
| `users` | Current role/location fields are legacy-friendly but not cleanly normalized | Keep for now, avoid breaking active use |
| `reviews` | Review moderation and richer linkage may be needed | Add support fields or supporting tables |
| `pages` | Current structure is too thin for richer publication/answer content | Extend or add supporting tables |
| `options` | Existing settings base may need better grouping for TRSP | Reuse, avoid unnecessary rebuild |

## Foundation And Planned Table Status

`Integrated` means schema artifacts and application wiring are present; it is not a fresh audit of the target database. `Add Now` remains a planning priority for later foundations, not evidence that the corresponding module is implemented. Check the reconciliation above before running SQL.

| Module Area | Table | Status | Main Purpose | Main Relation Notes |
| --- | --- | --- | --- | --- |
| Product taxonomy | `child_categories` | Integrated; QA pending | Third taxonomy layer under subcategory | Link to `categories` and `subcategories` |
| Product taxonomy | `academic_classes` | Integrated; QA pending | Store academic class values like `8`, `SSC`, `HSC` | Independent master table |
| Product taxonomy | `class_subject` | Integrated; QA pending | Map subjects to one or more academic classes | Pivot between `subjects` and `academic_classes` |
| Product taxonomy | `product_child_category` | Integrated; QA pending | Connect products to child categories | Pivot to `products` and `child_categories` |
| Product taxonomy | `product_class` | Integrated; QA pending | Connect products to academic classes for class-wise catalog and subject filtering | Pivot to `products` and `academic_classes` |
| Edition system | `editions` | Integrated; cards user-confirmed | Standardize edition labels for product forms, filtering, and reporting | Referenced by `products.edition_id` |
| Edition system | `product_edition_groups` | Integrated; broader QA pending | Keep manually linked edition families together from backend | Can optionally store the selected main product |
| Edition system | `product_edition_group_products` | Integrated; cards user-confirmed | Store each related product inside an edition group with order | Links products to group with `sort_order` |
| Landing pages | `product_landing_pages` | Optional | Store landing page content/settings per product | Keep in plan; create only if product detail/order page needs landing-only content beyond existing product fields |
| Landing pages | `product_landing_orders` | Deferred / not used in current phase | Current direct orders reuse regular order storage and spam quarantine | Reconsider only after an explicit requirement change |
| Order source | `order_sources` | Active | Standardize TRSP Website, POS, App, Knowledge Drive, and Kids sources | Referenced by `orders.order_source_id`; legacy `orders.source` remains during transition |
| Order spam | `spam_orders` | Phase 1 user-reviewed; regression QA pending | Separate review queue for suspicious order submissions | References source and converted normal order where safe; legacy user/payment relations remain indexed |
| Order spam | `spam_order_items` | Phase 1 user-reviewed; regression QA pending | Product, edition, taxonomy, quantity, and price snapshots | Belongs to `spam_orders` with cascade delete |
| Order spam | `spam_order_shippings` | Phase 1 user-reviewed; regression QA pending | Customer and delivery snapshot plus normalized phone | One-to-one with `spam_orders` with cascade delete |
| Order spam | `spam_order_logs` | Phase 1 user-reviewed; regression QA pending | Automated detection and admin review/conversion history | Belongs to `spam_orders` with cascade delete |
| Representative | `representatives` | Provisional | Representative profile and account linkage | Link to `users` if reused as auth user |
| Representative | `representative_areas` | Provisional | Area/zone assignment for representatives | Link to `representatives` and geography tables |
| Specimen | `specimen_requests` | Provisional | Request/approval/delivery tracking | Link to products, representative, user |
| Quiz | `quiz_categories` | Add Now | Category list for daily quiz | Independent quiz taxonomy |
| Quiz | `quizzes` | Provisional | Quiz question/content records | Belongs to `quiz_categories` |
| Quiz | `quiz_attempts` | Provisional | Participation/result tracking | Link to `quizzes` and `users` |
| Information collection | `information_forms` | Add Now | Define dynamic form containers | Created by admin |
| Information collection | `information_form_fields` | Add Now | Define each dynamic field | Belongs to `information_forms` |
| Information collection | `information_form_entries` | Provisional | Store submitted form records | Belongs to `information_forms` |
| Information collection | `information_form_values` | Provisional | Field-wise submitted values | Belongs to entries and fields |
| Portfolio | `portfolio_items` | Provisional | Main portfolio records | Content/media oriented |
| Portfolio | `portfolio_categories` | Provisional | If portfolio grouping is needed | Optional support table |
| Cover answer | `cover_answer_pages` | Add Now | Store answer content for cover questions | Usually linked to `products` or `product_editions` |
| Cover answer | `cover_answer_qr_logs` | Provisional | Track scan/use history if needed later | Belongs to answer page |
| Legal content | `legal_contents` | Optional | Terms, privacy, and similar legal pages | Keep in plan; create only if existing `pages` or `options` structure is not enough |
| Career | `careers` | Add Now | Publish job openings | Standalone content table |
| Career | `career_applications` | Add Now | Store applicant data and file references | Belongs to `careers` |
| Review support | `review_replies` | Provisional | Admin reply or moderation notes | Belongs to `reviews` |
| Review support | `review_moderation_logs` | Provisional | Track moderation history | Belongs to `reviews` |

## Suggested Starting Adjustment Order

This is the recommended order for table planning and manual creation.

1. Product foundation support
   Tables: `child_categories`, `academic_classes`, `product_child_category`, `product_class`, `editions`, `product_edition_groups`, `product_edition_group_products`, `order_sources`
   Optional in this phase if needed: `product_landing_pages`
2. Content and legal support
   Tables: `cover_answer_pages`, `careers`, `career_applications`
   Optional in this phase if needed: `legal_contents`
3. Dynamic data collection and quiz foundation
   Tables: `information_forms`, `information_form_fields`, `quiz_categories`
4. Workflow-heavy or still-moving modules
   Tables: representative, specimen, quiz attempts, spam orders, portfolio, review support

## First-Pass Relation Direction

These are the safest relation decisions to preserve during table adjustments:

- `subcategories.category_id` should continue to point to `categories.id`
- `child_categories` should point to `categories.id` and `subcategories.id`
- `class_subject` should point to `subjects.id` and `academic_classes.id`
- `products.edition_id` should point to `editions.id`
- `product_edition_groups.main_product_id` should point to `products.id`
- `product_edition_group_products.product_edition_group_id` should point to `product_edition_groups.id`
- `product_edition_group_products.product_id` should point to `products.id`
- `product_landing_pages.product_id` should point to `products.id`
- `order_sources` should become the standard source dictionary for order-related flows
- Existing orders should be backfilled only when `orders.order_source_id` is null; do not overwrite the legacy `orders.source` key until checkout/POS compatibility is fully migrated.
- `spam_orders.order_source_id` should point to `order_sources.id`; `spam_orders.converted_order_id` should point to the normal `orders.id` after an approved conversion.
- `spam_order_items`, `spam_order_shippings`, and `spam_order_logs` should use cascade foreign keys to `spam_orders`; legacy parent table relations should stay indexed until each parent engine/data is audited.
- `career_applications.career_id` should point to `careers.id`
- `information_form_fields.information_form_id` should point to `information_forms.id`
- `cover_answer_pages.product_id` or `product_edition_id` should be chosen consistently, not both loosely

## Edition Foundation Update

Current working direction for linked book editions:

- Each edition remains a separate record in `products`
- `products.edition` may remain temporarily for backward compatibility and display fallback
- New normalized edition selection should use `products.edition_id`
- Same-book edition families should be managed from backend through `product_edition_groups`
- Linked products inside a family should be stored in `product_edition_group_products`
- `sort_order` decides the forward edition flow, so older product pages can show newer editions while the latest edition page shows none

## Caution Areas

- Do not rush hard foreign keys onto fragile legacy tables that are already live unless the data is cleaned first.
- New tables can use stronger constraints from day one, but existing legacy relations may need a staged cleanup.
- If a module is still unclear, create the parent/master table first and delay complex child tables until the business rules are clearer.
- Keep naming consistent now so later SQL, Laravel models, and reports stay maintainable.

## Practical Next Step

Before manual table creation begins:

1. Mark each `Add Now` table as `Confirmed` or `Provisional for now`
2. Keep `Optional` tables in the plan and create them only if the real module flow needs them
3. For each confirmed table, write the first-pass column list
4. For each relation column, decide whether to add a live foreign key immediately or after data cleanup
5. Create the tables in dependency order, not random order

## Confirmed First-Pass Column Drafts

These are the recommended starting columns for the currently confirmed `Add Now` tables. They are designed to match the existing panel where needed, while keeping the new tables cleaner and easier to maintain.

### 1. `child_categories`

Purpose:
Third taxonomy layer under category and subcategory.

Suggested columns:

- `id`
- `category_id`
- `subcategory_id`
- `name`
- `slug`
- `icon` nullable
- `cover_image` nullable
- `description` nullable
- `meta_title` nullable
- `meta_description` nullable
- `meta_image` nullable
- `status` default active
- `sort_order` nullable
- `created_by` nullable
- `updated_by` nullable
- `deleted_by` nullable
- `created_at`
- `updated_at`

Suggested indexes and relations:

- index: `category_id`
- index: `subcategory_id`
- unique: `slug`
- optional unique pair later if needed: `subcategory_id + name`
- foreign key later if safe: `category_id -> categories.id`
- foreign key later if safe: `subcategory_id -> subcategories.id`

### 2. `academic_classes`

Purpose:
Store academic levels such as `8`, `SSC`, `HSC`.

Suggested columns:

- `id`
- `name`
- `slug`
- `short_name` nullable
- `description` nullable
- `status` default active
- `sort_order` nullable
- `created_by` nullable
- `updated_by` nullable
- `created_at`
- `updated_at`

Suggested indexes and relations:

- unique: `slug`
- optional unique later: `name`
- index: `status`
- no parent foreign key needed

### 3. `product_child_category`

Purpose:
Connect products to child categories if product taxonomy remains relation-based.

Suggested columns:

- `id`
- `product_id`
- `child_category_id`
- `created_at`
- `updated_at`

Suggested indexes and relations:

- index: `product_id`
- index: `child_category_id`
- unique pair: `product_id + child_category_id`
- foreign key if safe: `product_id -> products.id`
- foreign key if safe: `child_category_id -> child_categories.id`

### 4. `order_sources`

Purpose:
Standardize source values used by orders and reports.

Suggested starter rows:

- `website`
- `pos`
- `knowledge_drive_website`
- `knowledge_drive_app`
- `kids`

Suggested columns:

- `id`
- `name`
- `slug`
- `code` nullable
- `description` nullable
- `status` default active
- `sort_order` nullable
- `is_system` default true
- `created_at`
- `updated_at`

Suggested indexes and relations:

- unique: `slug`
- optional unique later: `code`
- index: `status`
- later relation direction: add `order_source_id` to `orders` while keeping legacy `source` temporarily if needed

### 5. `quiz_categories`

Purpose:
Category master for daily quiz.

Suggested columns:

- `id`
- `name`
- `slug`
- `description` nullable
- `icon` nullable
- `cover_image` nullable
- `status` default active
- `sort_order` nullable
- `created_by` nullable
- `updated_by` nullable
- `created_at`
- `updated_at`

Suggested indexes and relations:

- unique: `slug`
- index: `status`
- optional unique later: `name`

### 6. `information_forms`

Purpose:
Define each dynamic information collection form.

Suggested columns:

- `id`
- `title`
- `slug`
- `description` nullable
- `target_type` nullable
  Example: `public`, `representative`, `admin`
- `success_message` nullable
- `submit_button_text` nullable
- `status` default active
- `starts_at` nullable
- `ends_at` nullable
- `created_by` nullable
- `updated_by` nullable
- `created_at`
- `updated_at`

Suggested indexes and relations:

- unique: `slug`
- index: `status`
- index: `target_type`
- index: `starts_at`
- index: `ends_at`

### 7. `information_form_fields`

Purpose:
Store the configurable fields for each dynamic form.

Suggested columns:

- `id`
- `information_form_id`
- `label`
- `name`
- `field_type`
  Example: `text`, `phone`, `email`, `select`, `checkbox`, `radio`, `date`, `textarea`, `file`
- `placeholder` nullable
- `help_text` nullable
- `default_value` nullable
- `options_json` nullable
- `validation_rules` nullable
- `is_required` default false
- `is_active` default true
- `show_in_list` default false
- `sort_order` nullable
- `created_at`
- `updated_at`

Suggested indexes and relations:

- index: `information_form_id`
- index: `field_type`
- index: `sort_order`
- unique pair: `information_form_id + name`
- foreign key if safe: `information_form_id -> information_forms.id`

### 8. `cover_answer_pages`

Purpose:
Store answer content linked to a book/product cover question and QR destination page.

Suggested columns:

- `id`
- `product_id` nullable
- `title`
- `slug`
- `question_text` nullable
- `answer_title` nullable
- `answer_content` nullable
- `answer_image` nullable
- `answer_file` nullable
- `external_video_url` nullable
- `seo_title` nullable
- `seo_description` nullable
- `seo_image` nullable
- `status` default active
- `published_at` nullable
- `created_by` nullable
- `updated_by` nullable
- `created_at`
- `updated_at`

Suggested indexes and relations:

- unique: `slug`
- index: `product_id`
- index: `status`
- index: `published_at`
- foreign key if safe: `product_id -> products.id`

### 9. `careers`

Purpose:
Store job openings published on the website.

Suggested columns:

- `id`
- `title`
- `slug`
- `job_code` nullable
- `department` nullable
- `location` nullable
- `employment_type` nullable
  Example: `full_time`, `part_time`, `contract`, `internship`
- `vacancy` nullable
- `salary_text` nullable
- `short_description` nullable
- `description` nullable
- `requirements` nullable
- `responsibilities` nullable
- `benefits` nullable
- `application_deadline` nullable
- `status` default active
- `is_featured` default false
- `published_at` nullable
- `created_by` nullable
- `updated_by` nullable
- `created_at`
- `updated_at`

Suggested indexes and relations:

- unique: `slug`
- optional unique later: `job_code`
- index: `status`
- index: `application_deadline`
- index: `published_at`

### 10. `career_applications`

Purpose:
Store submitted job applications.

Suggested columns:

- `id`
- `career_id`
- `full_name`
- `email` nullable
- `phone`
- `alternate_phone` nullable
- `address` nullable
- `current_organization` nullable
- `current_designation` nullable
- `experience_years` nullable
- `expected_salary` nullable
- `cover_letter` nullable
- `resume_file` nullable
- `portfolio_url` nullable
- `linkedin_url` nullable
- `status` default pending
  Example: `pending`, `reviewed`, `shortlisted`, `rejected`, `hired`
- `admin_note` nullable
- `applied_at` nullable
- `reviewed_at` nullable
- `reviewed_by` nullable
- `created_at`
- `updated_at`

Suggested indexes and relations:

- index: `career_id`
- index: `status`
- index: `applied_at`
- index: `reviewed_at`
- foreign key if safe: `career_id -> careers.id`
- foreign key later if safe: `reviewed_by -> users.id`
