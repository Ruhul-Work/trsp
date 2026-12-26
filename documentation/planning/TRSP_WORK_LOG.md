# TRSP Work Log

## 2026-12-26 - Current Order Logic Reconciliation

- User requested notification before future browser automation and a completed/remaining comparison. Used files only: active old routes/order methods and latest current routes, OrderService, OrderController, ReturnController and views. No application/schema/data/grant changes or new test run.
- Reconciled the original O-01 to O-14 baseline with completed status/stock/payment/audit, Representative, role extras, support/confirmation, packaging/urgent/print and list UI work. Preserved the user's no-Packed-step decision and deferred providers/reports/frontend/API.
- Verified remaining gaps: date/reset/search user-facing semantics and older queues; detail summary/action links/list paid-due-note preview; escaped row output and permission-aware controls; fuller edit/transition/Hold/paid-archive policy and POS/concurrency QA; original-order-linked returns/refunds; delayed and separate feedback/fraud workflows; optional incomplete-payment/gift/intake extras.
- Confirmed list and filtered invoice share the last-30-days fallback and search/date behavior; did not claim a different default date window. Found ReturnController::store reads purchase_date while handling return_date; recorded for the Return review without editing it.
- Added a current coverage table to MODULE_REQUIREMENTS and updated existing checkpoints/work order; fixed a stale TEAM_TASKS row that still said support implementation had not started. Browser notification preference recorded. Daily log unchanged; prior suite results remain historical verification evidence.

## 2026-12-26 - Order List Layout and View Comparison

- Height/alignment follow-up: compacted filter controls and placed Apply/Reset in the spare filter-grid cell, reduced table padding and reclaimed the lower viewport margin. Explicit flex alignment keeps Search left and Show/select/Results on one line at right. Blade compilation and desktop browser verification passed; more rows now fit without moving the filters. CSS/markup-only follow-up; no additional suite run or new tests.
- User requested old/current view gaps, then assigned duplicate Email removal, wider Order Info, filter/action colors and a fixed-filter/scrolling-table layout. Read Claude's released packaging/urgent/print implementation and user decisions before editing; preserved its routes, actions, filters, permissions and tracking logic.
- Removed one Email header and corresponding response cell from each of the six lists; retained email inside Shipping Details. Added a shared scoped style partial for wider Order Info. All Orders separates colored bulk actions from stage shortcuts, marks the selected shortcut and uses six filter columns on large screens.
- Desktop result card fits the remaining viewport; table rows scroll independently with sticky headings. Moved page-size controls to the table toolbar and pagination/count to a footer outside the scroller, overriding scoped theme absolute positioning. Scoped action colors override theme defaults. Small/short viewports keep natural document flow.
- Local MySQL rolled-back fixtures checked all six AJAX responses against rendered headers: 12 headers / 12 cells, labelled shipping email present. All six pages rendered; 30 inline scripts passed Node syntax checks. PHP lint, Blade compilation and the latest PHP 8.4 full suite passed: 127 tests / 904 assertions. No new low-impact layout test file; no schema/data/grant changes.
- Browser verified email removal, wider column, colors and actual row scrolling while filters/table headings/footer stayed visible. Recorded remaining detail summary/quick actions, list paid/due/note preview, ownership names, date/reset/search behavior and escaping/permission-control gaps in MODULE_REQUIREMENTS. Do not recreate Claude's completed features or the user-omitted Packed step. Daily log unchanged.

## 2026-12-26 - Packaging / Urgent / Print / Stage Permissions Implemented

- Assigned by the user to Claude Code after the comparison and decisions. Claimed files in TEAM_TASKS before editing; one extra fixture line in RepresentativeManagementTest was added and recorded there.
- Migration `2026_12_26_120000_add_order_packaging_urgent_print` + SQL companion: InnoDB check, guarded/idempotent steps, `orders.is_urgent` (indexed), `first/last_printed_at/by`, `print_count`, index + restrict FK on existing `packager_id` (stops with a clear message if orphan IDs exist), catalogue rows Urgent Flag (63), Packaging Actions (64), Mark Completed (65) locally; `down()` throws. No grants.
- OrderService: URI constants, `canMoveToStatus()` (Packaging/On The Way need `stage/packaging`, Completed needs `stage/completed`) used by `updateAdminStatuses` and the status dialog; `setUrgent`, `eligiblePackagers`, `assignPackager` (locked, audited, repeats skipped); `recordPrints` (direct updates; keeps first print, counts every print, does not touch `updated_by` or history).
- OrderController/routes: POST `orders.urgent`, `orders.assignPackager`; single invoice records after render, bulk invoice records the printed set and validates selected IDs; urgency/packager filters on All Orders and bulk invoice; shared `orderWorkInfo()` row helper (urgent badge, support, packager, print) in all six lists. Order model: `packager`, `firstPrinter`, `lastPrinter`, `urgency` and `forPackager` scopes.
- Views: All Orders bulk-invoice entry restored, Mark/Clear Urgent and Assign Packager buttons (permission-guarded), Packaging shortcut, Urgency/Packager/Packager Assignment filters (reset and bulk-print aware); detail page shows priority/packager/print info with urgent toggle and packager selector; history shows Urgent Yes/No and Packager ID changes.
- Checks: PHP lint; new `OrderPackagingUrgentPrintTest` 7 tests / 65 assertions; full suite 127 tests / 904 assertions passed on PHP 8.3.28; `view:cache` OK. Local MySQL: private backup of `orders`/`permissions` taken, migration applied, columns/indexes/FK/catalogue verified, 0 users with the new grants, SQL companion rerun is a no-op. Rolled-back MySQL run: urgent, packager, single invoice print, All Orders/detail render, urgent filter row and the five other lists worked; data unchanged after rollback. Rendered All Orders inline scripts passed `node --check`.
- Remaining: administrator grants for the three permissions, browser/non-super staff QA, live migration after backup. PHP 8.4 run not repeated. Daily log not changed.

## 2026-12-26 - Packaging / Priority / Print / Stage Capabilities Comparison Only

- Assigned by the user to Claude Code; comparison before implementation. Active reference methods found with the PHP tokenizer and matched to routes and views; reference database `royalsp_ecom` and local `royal` queried read-only. Reference code was not run or edited.
- Old usage: urgent flag is active (1,763 of 12,591 orders in 2026); print tracking used (latest 2026-04-02); packager assignment used until 2025-07; the Packed sub-state and packaging history stopped in 2022-11; packer weight/salary used once.
- Reference defects to avoid: `orders_for_packaging_by_ajax` exits before returning rows; `packaging_to_ontheway` moves every Packaging order by GET without permission; urgent and packager actions have no permission check and urgent cannot be cleared; bulk prints skip print tracking; urgent/regular print variants exclude mixed pre-order orders and the pre-order variant prints only pre-order items; packager eligibility and stage limits use hardcoded role IDs 13/14.
- Current: Packaging status 2 exists; packaging columns exist but are unused; no urgent or print-tracking fields; `bulkInvoice` already supports selected rows and list filters but its toolbar button is commented out; no packaging/urgent/print/completion permissions.
- Recorded the comparison table, seven decisions and a proposed slice in TRSP_MODULE_REQUIREMENTS.md (Order section). No application code, schema, data or permission changes; no tests run. Daily log not changed.

## 2026-12-26 - Role Inheritance / User Extras and First Order Support Slice

- User approved implementing the next support/confirmation slice and clarified that every role member inherits common changes while each user's explicit extra grants remain. HasAccess/sidebar checks now use live role + extras; role/user permission actions validate selections, empty selections are supported, profile role changes preserve extras, and the user modal labels inherited permissions separately from extra checkboxes.
- Applied `2026_12_26_100000` to local royal DB after engine checks and a scoped private pre-migration snapshot. Added users.extra_permissions, indexed/FK orders.support_user_id, orders.estimate_date and order_logs.reason. Initial extras are old copied IDs minus current common IDs; original copies remain unchanged. Overlapping historical manual intent cannot be inferred, but new explicitly saved overlaps survive role removal. No role definitions or new action grants were assigned.
- Implemented transactional/idempotent support assignment/clear with active admin/order-capability eligibility; confirmation retains the owner and audits the operator. Added required Cancel/Hold event reasons, On The Way regression guard and optional 1-10 day estimate without repeated-confirmation date drift. Existing stock/payment services remain authoritative.
- All Orders has staff/assignment filters, call-stage shortcuts and bulk assignment; filtered invoices propagate staff filters. Six lists show the owner and share one status script. Row badges now target that row, while toolbar actions target checked rows. Details show assignment/status controls, internal notes and paginated escaped actor/time/reason/history. Legacy admin/customer notes and log JSON remain intact.
- Added 11 focused tests / 64 assertions for common changes across staff, additive and overlapping extras, role changes/middleware, one-time legacy separation, eligibility/forbidden writes, actor/owner distinction, repeats, estimate, reason/stage guards, audit rollback, note escaping and filters. Updated the existing stock/status regression fixture for required reasons.
- PHP 8.3.28 and 8.4.15 each passed the full 120 tests / 839 assertions. PHP lint and Blade compilation passed. Seven populated local order pages rendered; 35 inline scripts passed Node syntax checks. Local MySQL assignment/confirmation/estimate/note/clear checks rolled back. Original-column fingerprints match 6 users, 35 orders, 23 logs, 4 roles, 25 stock rows, 45 order items, 28 transactions and 7 products; only two new permission catalogue rows were added.
- SQL alternative cursor backfill and catalogue rerun were checked using temporary user/order/role tables, with existing catalogue unchanged. Browser verified the new list controls, row status dialog and detail form/history layout without saving. Remaining: chosen non-super staff rollout and actual concurrent/browser/full POS/provider regression. Packaging/priority/print/stage-capability reference comparison is ready next; no worker automatically assigned. Daily log was not updated.

## 2026-12-26 - Live Reference Staff Permissions Verification

- User confirmed staff access follows administrator-configured role/permissions. Inspected the supplied running old dashboard, All Roles and Customer Care edit form; no form was saved. Reference `.env` supplied the local royalsp_ecom connection without exposing credentials or bootstrapping its Laravel application.
- Independent PDO read-only transaction verified role 9 Customer Care, 12 Customer Support Elite, 13 Package Department and 14 Packager plus relevant permission slugs. Roles 9/12 have order/support/update/status capabilities; 13 includes package_management. Role 14 has none of the inspected relevant grants in this snapshot; legacy stage hardcoding is not an access grant.
- Matched old IsAllowed/NavAllowed live role lookup to current HasAccess/can_view and CoreController role/user actions. Current user permissions are copied from role templates on user create/update, with direct user overrides; update_role does not synchronize existing user grants. Recorded this gap without changing grants or inventing ownership restrictions.
- Updated existing requirements/checkpoints/task order. No application/reference edits, migrations, business-data writes, integrations, daily-log update or new test run. Prior 109 tests / 775 assertions remains historical implementation evidence. Call/assignment implementation remains unstarted pending the user's assignment.

## 2026-12-24 - Call Confirmation / Staff Assignment Comparison Only

- User requested matching before implementation. Tokenized reference OrderController to separate active methods from commented/unrouted copies, then matched routes, forms, helpers, history relations/views and queue filters. Reference was not bootstrapped or edited.
- Verified initial 0/1/6/7 stages, separate confirmed/not-picked/bulk queues, confirm_at, optional 1–10 day estimate, Cancel/Hold notes and textual support history. assign_to identifies support staff but status changes replace it with the operator. Feedback ownership/outcomes/latest actor/time are separate, including status-1 Call Confirm Feedback and status-4 delivery feedback lanes.
- Read-only local MySQL confirmed current roles/URI permissions and reusable confirmation/note/packaging/order_logs foundations; support-owner/feedback/call/estimate fields and support/call-attempt tables are absent. No own-assignee filter or per-role transition graph exists in the inspected current flow.
- Recorded reference owner overwrite, broad read flags, category-26/search inconsistencies and external SMS/completion side effects as adaptation concerns. No structured retry scheduler or own-only queue guarantee was found in the inspected reference paths; these remain decisions/enhancements.
- Updated existing requirements/plan/roadmap/task list with proposed shared queues, nullable support ownership and reason/timeline controls using OrderService/order_logs. Staff eligibility, assignment authority, own/all visibility and stage/estimate policy remain decisions. Feedback calling/packaging/providers stay separately scoped. Repaired literal newline separators in the task table while updating its status.
- Comparison only: no application code, schema, business rows, permission grants, provider actions, runtime tests or daily-log change. Earlier 109 tests / 775 assertions remains implementation evidence. Shared code unclaimed; no next task/worker assigned.

## 2026-12-24 - Manual Order Representative Layout

- Live Chrome inspection had confirmed the selector worked and included the user's saved Representative; its lower position near the fixed Place Order bar made it easy to miss. Moved it to the start of the shipping form and clarified the optional label/placeholder.
- On the user's layout follow-up, paired Representative with the existing Sale Date in equal desktop columns on create/edit, stacking on mobile. Removed the old Sale Date instances and retained field names, form binding and the saved edit date.
- Blade compilation and local MySQL-backed render/DOM checks passed for both screens: exactly one selector/date field, the same row and submitting form, and unchanged saved date. PHP 8.4.15 full suite passed 109 tests / 775 assertions. No new tests, schema changes, business data changes or daily-log edit; browser visual review remains user-led.

## 2026-12-24 - Representative CRUD And Order Attribution

- User assigned reference comparison plus Representative CRUD/order-flow integration. Verified old name/phone/address CRUD, optional manual create/edit attribution, independent customer/shipping identity and report classification by nullable representative_id. No reference code/data was edited/imported and no integrations were run.
- Added current-style DataTable CRUD, shared create/edit form, active toggle, escaped search/pagination/export output, audit actors and soft deletion. Phone remains non-unique; name/phone/status indexed. Bulk deletion checks all selected records and rejects used/missing rows; historical deleted orders also protect the master.
- Added RepresentativeService and optional manual create/edit Select2 attribution through existing OrderService transactions. Active choices are preloaded minimally; unchanged inactive selection is preservable, omitted fields preserve and empty fields clear. Public/direct intake ignores client attribution. Customer, shipping, stock, source/type and payment rules remain independent.
- Added nullable indexed orders.representative_id with restrictive FK, six worklist name display, detail name/phone, Representative-list Orders shortcut, All Orders filters/preload/reset and shared invoice/source-filter propagation. Explicit invoice selection still takes precedence; existing date filters remain.
- Added nine auth/admin/HasAccess management routes and four View/Create/Edit/Delete permission catalogue entries for the existing user-permission screen. Existing permission rows and user grants are unchanged; staff access is assigned explicitly. Order selectors reuse existing order permissions without a new search-route grant.
- Applied scoped 2026_12_24_140000 migration locally under short maintenance. All 34 old orders remain unassigned, existing business/user fingerprints and old permission rows preserved. Application returned online. SQL alternative compiled and passed an aligned-schema no-op with no retained routine.
- PHP 8.4.15 and 8.3.28 each passed 109 tests / 775 assertions. New Representative suite: 11 tests / 66 assertions, covering CRUD/audit, safe output/counts, deleted-order/bulk guards, actual manual create/edit stock behavior, inactive preservation/clear, source/invoice/filter parity, public intake rejection, migration idempotence and staff permission boundaries.
- Local MySQL rollback verified master creation/link, separate shipping, unchanged stock/payment rules, used-record deletion refusal, inactive edit preservation, audited unlink and unused soft deletion. All nine affected table fingerprints restored; no QA rows retained. Seven Representative/order pages rendered and 35 inline scripts passed Node syntax checks. PHP lint, Blade compilation, route listing and whitespace checks passed.
- Browser/staff-role and actual concurrency QA remain. Representative/item-wise reports remain deferred; area/commission/targets/login/specimen links are not assumed. Main planning docs updated and shared files released; daily log unchanged.


## 2026-12-24 - Admin Order Correctness Foundation

- User assigned the next step after status alignment. Moved admin status/stock/delete/courier/payment orchestration into existing OrderService; bulk operations lock selected orders in ID order and roll back together on failure. No new stage/role/refund policy was invented.
- Status retries preserve timestamps and audit counts. Hold/cancel/delete release only active sale movements; reactivation reuses saved-item deductions. Product stock writes and POS edit acquire locks. Missing sold products stop the operation for ledger review.
- Corrected Order audit snapshots: capture raw original attributes before the first save, log final attributes after all saves, exclude loaded relations and allow nullable actors. Historical audit JSON remains untouched.
- Added nullable unique order_logs.request_key for order/operator-bound manual payment batches. Payment rows, recalculation and keyed audit commit together; replay does not duplicate or resurrect a removed payment. Success clears drafts after commit; failure retains them.
- Bound transaction-page drafts to an order/token across shared POS list add/remove endpoints. Revalidate method, amount and live due at save; retain explicit overpayment confirmation. Reject stale/wrong-screen drafts and pre-saved POS rows. Manual removal locks/recalculates/audits; gateway rows are protected and labelled in the UI.
- Payment-status/courier writes switched to POST on the same URI/permission, with all six callers/error messages updated. Existing global delete routes/pattern remain. Transactions relations eager-loaded.
- Applied 2026_12_24_130000 locally under a short maintenance window. Seven existing business-table fingerprints stayed unchanged; all were already InnoDB. SQL alternative compiled and passed an aligned-schema no-op; no routine remained.
- PHP 8.4.15 and 8.3.28 each passed 98 tests / 709 assertions. New OrderCorrectnessTest: 14 tests / 86 assertions, including injected mid-batch rollback failures, repeated writes/deletes, genuine before/after audit, draft retention/binding, replay ownership and gateway/overpayment guards. PHP lint, Blade compilation and whitespace checks passed.
- Local MySQL rollback exercised Hold/reactivation/retry stock, two-payment batch/replay, payment removal/recalculation, audit and repeat-safe soft deletion. All seven fingerprints restored; no QA rows retained. Seven order/payment pages rendered; 35 inline scripts passed Node syntax checks. Runtime route list confirms POST on unchanged payment/courier URIs.
- Legacy courier create migration declares its primary key twice; this task did not alter it. SQLite tests use an isolated courier fixture. Existing-schema verification is not a claim that the full legacy migration chain can build a fresh database.
- Remaining: browser/staff-role/full POS and real concurrent-browser/provider QA; transition/edit capabilities, Hold/Return/refund/archive policy, full POS payment-list reconciliation/request replay and operational call/packaging/history parity. Manual Transactions replay protection does not claim every intake/callback is idempotent. Representative is next missing foundation and remains unassigned. Main docs updated; daily log unchanged.


## 2026-12-24 - Order Status Alignment And Representative Gap

- User authorized matching reference status IDs/data and necessary current code/table corrections. Implemented canonical 0–7 plus preserved Return 8, shared constants and all active order intake/status, callback, SMS/spam, dashboard/report and tracking consumers. Existing provider logic/report inclusion rules were retained; integrations were not called.
- Added guarded semantic migration/service and SQL alternative: unknown/custom mappings fail closed, overlapping IDs remap in one CASE, MySQL zero IDs/session mode are handled, and aligned reruns do not remap orders. Seeder refuses legacy remapping outside the dated migration. Fixed status master is read-only and mutation endpoints return 422.
- Fixed Pending zero scalar/array/invoice filters, POST/CSRF/status-scheme guarded bulk status requests on six list views, per-order locking, confirmation/completion timestamp paths and generic Hold stock release. Existing saved-item stock service handles reactivation; no automatic payment/refund is generated.
- Historical audit JSON retains old numeric meanings through status_scheme=legacy_current_v1; new logs identify trsp_reference_v1. True before/after audit capture and the remaining transition/delete/payment foundations are still open.
- Local MySQL rollback dry-run remapped 34 orders and rolled back exactly. Scoped migration was then applied under a short maintenance window with private snapshot 20261224_102419_110933.json. The first post-check compared associative-array iteration order and stopped verification; sorting IDs and comparing the saved snapshot verified all 34 semantic mappings without another data remap. Application returned online. Counts: Pending=24, Confirmed=1, Completed=2, Cancelled=4, Hold=3 (including deleted records). Idempotent rerun remapped zero.
- Both PHP 8.4.15 and 8.3.28 passed 84 tests / 623 assertions. New alignment suite: 9 tests / 79 assertions, covering every old stage, deleted orders, unchanged order fields, historical JSON, zero filters/relations, seeding, unknown data rejection, stale writes, fixed-master guards, repeated Hold/cancel/reactivation stock, tracking and summary counts. PHP lint and Blade compilation passed.
- All six order list views and the fixed status master rendered against local MySQL; summary counts matched the 31 non-deleted orders. Node syntax checks passed for 35 rendered inline scripts across those seven pages. Runtime route listing confirms POST on the unchanged status URI/permission. These checks do not replace browser/staff-role QA.
- SQL companion verified on session-only MySQL temporary tables for all legacy IDs, Return/zero preservation, rerun safety, SQL mode restoration and custom-map rejection; no retained fixtures/routine or live business-table writes from this check.
- Corrected the omitted Representative gap: reference has name/phone/address CRUD, order linkage, selectors/filters and reports; current code/schema lacks its foundation. Added O-14/section 9 and future task; Representative reports remain deferred and implementation is unassigned. Remaining browser/staff-role/populated-flow QA and order correctness work are recorded in the main docs. Daily log was not changed.

## 2026-12-24 - Order Workflow Comparison Only

- Compared active reference/current Order routes and method bodies, checkout/guest/manual intake, canonical statuses, models, stock/payment/edit/delete flows, operational views, packing/assignment/feedback actions, print filters and return intake. Tokenized reference PHP to exclude commented alternate methods.
- Read-only local MySQL verified status IDs 1–8, order/shipping columns, existing packaging/note/timestamp fields and order_logs; support/package/call history tables were absent. No reference integrations were run and no business data/schema was written.
- Recorded O-01–O-13 in MODULE_REQUIREMENTS, including the old Call Not Picked 6 vs current Return 6 conflict, operational vs gateway Hold, missing call/assignment/packing/priority flows, audit before/after snapshot defect, non-atomic transaction batch/delete paths, and original-order return/refund policy.
- Found further local status-write bypass: courier assignment promotes Pending to Confirmed outside the generic confirmation timestamp path. Also noted generic completion missing completed_at, commented bulk-print toolbar entries and missing source-filter propagation to bulk invoices.
- Preserved existing checkout/direct/manual creation, source master/filter, preorder/bundles/promotions, spam quarantine, stock ledger, financial transactions, shipping and invoice foundations as reusable coverage rather than missing modules.
- Proposed correctness foundation before operational parity. Gift checkout, academic order snapshots, temporary checkout visibility, post-sale feedback and return details require user decisions. Provider integrations, extra reports/incentives and external POS sync remain deferred/out of scope.
- Updated only the five main planning/status files. No application implementation, new tests, live workflow execution or daily-summary edit was performed. The previous 75 tests / 544 assertions is historical evidence, not a test run for this comparison. The user selects implementation tasks and worker next.

## 2026-12-23 - Author/Publisher Comparison And Documentation Consolidation

- Completed Author then Publisher comparison. Old Author name/photo/bio maps to current name/icon/description; current cover/status/slug/SEO extras remain. Inspected reference publication search uses seller User accounts, so the current Publisher CRUD is retained rather than presented as a direct copy of an absent standalone reference module.
- Reused TaxonomyService for real WebP images, validation and transactional save/cleanup. Linked product/homepage records block deletion; Author/Publisher soft deletion keeps audit fields and images for restoration. Existing slugs remain when omitted on edit. No schema, route or permission grant was added.
- Fixed Publisher products() from hasOne to hasMany and corrected both Author/Publisher inverse homepage pivot keys. Added Books counts/links and author_id/publisher_id Product List filters, preserving earlier shortcut behavior.
- Repaired DataTable totals/filtering/pagination/export, escaped completed markup, eager creator loading, invalid encrypted-ID handling, author edit's duplicate DOM ID and punctuation-only slug generation.
- New AuthorPublisherTest: 8 tests / 106 assertions. Full suite passed 75 tests / 544 assertions on PHP 8.4.15 and 8.3.28. Local MySQL/InnoDB save/WebP, homepage/product relations, deletion guards and shortcut render/preload passed inside a rolled-back transaction; no synthetic rows remained.
- Consolidated the standalone Book Management and taxonomy correction notes into MODULE_REQUIREMENTS (behavior/comparison/gaps), ROADMAP (QA order) and this log (evidence), then removed the two redundant files and repaired links.
- Final checks: PHP lint, Author/Publisher create/edit/list JavaScript syntax, Blade compilation and whitespace checks passed. Verified 29 local Markdown links with no missing targets; the two redundant docs and temporary verification script are absent.
- Preserved historical verification: Book Management baseline 45 tests / 294 assertions on both PHP runtimes; layout follow-ups 27 / 252 and review-focused 5 / 55; taxonomy baseline 67 / 438 with its 11 / 98 new tests. All were scoped checks with browser QA outstanding, not full launch sign-off.
- Team Tasks is now a concise ordered list. The user chooses assignments/splitting; no automatic future allocation or reassignment. AGENTS and coding guidance now prioritize the main docs and avoid one new file per correction.
- Browser/staff-role/public navigation and populated-order regression checks remain open. No daily summary was updated.

## 2026-12-23 - Category/Subcategory Reference Comparison And Corrections

- Compared Category, Subcategory and Child Category fields/flows with old TRSP. Preserved current cover images, descriptions, type and SEO fields. Recorded reference presentation flags/meta_keywords as later scope decisions instead of altering homepage configuration.
- Added reusable TaxonomyService for validated transactional saves, GD/WebP uploads, failed-save cleanup and after-commit cleanup of unused owned image files. Shared global upload helpers and unrelated modules were not changed.
- Fixed child-parent ancestry validation, added Subcategory edit parent selection, and blocked parent/type changes that would invalidate existing child/product mappings.
- Protected taxonomy deletion against descendant/product links (including pivots of soft-deleted products), homepage sections and offer category links. Bulk deletion validates tokens and checks all selected records before deleting within one transaction.
- Corrected DataTable search totals, serial numbers, sort direction, all-row export queries, escaped output and legacy nested table-cell markup.
- Extended Claude's completed Product List shortcut foundation with category_id/subcategory_id filters and labels. Added Books count/link columns to Category/Subcategory lists and the Subcategory products relation. Existing Edition/Subject behavior and its tests remain intact.
- PHP 8.4.15 and PHP 8.3.28 each passed 67 tests / 438 assertions. New taxonomy tests: 11 / 98. PHP lint, JavaScript syntax, Blade compilation and whitespace checks passed.
- Local MySQL/InnoDB save, image conversion, reparenting and bulk-deletion guards passed in a rolled-back transaction with no retained fixtures. Read-only MySQL product-page rendering verified shortcut labels/filter preload.
- Initial upload-directory sandbox restrictions and a declined elevated full-suite request were resolved by isolating taxonomy image tests in private temporary folders. Final full suites ran in the sandbox.
- Implementation claim released. Browser/staff-role/public-navigation QA remains pending; Author then Publisher is next. No daily-summary edit, schema migration or historical cleanup was performed. See docs/TRSP_MODULE_REQUIREMENTS.md#taxonomy.

## 2026-12-23 - Edition/Subject Book-List Shortcuts

- Task board: claimed and released by Claude Code. User approved reusing the existing product list instead of copying the old TRSP `single_edition_products` / `single_subject_products` pages.
- Edition list: the Products column is now a "Books" button with the count, linking to `products.index?edition_id=<id>`. Subject list: new Products column (`withCount('products')`) with the same button linking to `products.index?subject_id=<id>`.
- Product list: `ProductController::index()` reads optional `edition_id` / `subject_id`, ignores unknown IDs, and passes `listFilters` and `filterLabels` to the view. The view shows an info bar ("Showing products of Edition: ... / Subject: ...") with a "Show all products" link, and sends the filters with every DataTable request through the existing `window.AjaxDataTableFilters` hook. `ajaxIndex()` validates both as nullable integers and applies them through the new private `applyListFilters()` (edition by `products.edition_id`, subject through the `subjects` relation).
- Also fixed in `ajaxIndex()`: the search branch counted rows after `skip/take`, so totals could drop to zero on later pages. Both branches now share one query; totals are counted before paging. Soft-deleted products and orphan pivot rows stay excluded.
- No new route, so no new permission is needed; the existing product list permission applies.
- Verification: PHP lint passed; new `ProductListShortcutTest` 7 tests / 24 assertions; full suite 56 tests / 340 assertions on PHP 8.3.28; Blade cache compiled. Read-only local MySQL render: edition 5 -> label "Edition: 2028", 4 rows; subject 2 -> "Subject: Bangla", 4 rows (one pivot row points to a missing product); unknown edition -> full list, no label.
- Pending: browser check by the user (Edition list -> Books, Subject list -> Books, Show all products). DataTables `stateSave` may restore an earlier search text on the product list; clear the search box if a filtered list looks empty.

## 2026-12-23 - Subcategory Slug Validation And Shared Team Workflow

- Fixed Subcategory creation checking slug uniqueness against categories instead of subcategories. Duplicate subcategory slugs now receive standard 422 validation; category-only slug matches do not fail the slug rule. Slugs require strings of at most 255 characters, matching the existing column.
- Kept existing edit behavior: changing a name preserves the stored slug, category and icon. No new editable slug field, schema change, historical cleanup or upload-helper rewrite was included.
- Added separate SubcategoryValidationTest coverage: duplicate rejection before upload/insert, category-only matches, invalid/oversized slug values and existing edit preservation. The category-match test deliberately retains the missing-icon error to exercise validation without invoking the legacy external upload converter; full image-create browser QA remains pending.
- PHP 8.4.15 and PHP 8.3.28 each passed 49 tests / 316 assertions. PHP lint and whitespace checks passed. Parallel runtime testing initially collided on shared compiled Blade cache; the failing PHP 8.3 suite passed when rerun alone.
- Added TRSP_TEAM_TASKS.md and linked its coordination rules from AGENTS.md. Separate file ownership, task-specific tests, handoffs and serial shared-cache checks are recorded. Edition/Subject shortcuts are proposed for Claude, not marked started. Existing dashboard work-log updates and files were preserved.
- Daily summary was not updated.

## 2026-12-23 - Admin Dashboard UI Refresh

- Request: modernize the admin dashboard design and visibility while keeping its functionality (parallel work: Codex handles a different module).
- Scope: `backend/modules/dashboard/home.blade.php` and `vue_script.blade.php` only. `DashboardController::dashboard()`, `/api/dashboard`, the Vue data names and the six figures are unchanged. All new CSS is scoped to `.trsp-dash` in the view; shared theme CSS was not touched.
- Layout: page header with date and quick actions (Add Sale -> `pos.index`, All Orders -> `orders.index`); six summary cards with Font Awesome icons and colour accents (Pending Orders links to `orders.pending`); chart panel; Recent Products and Low Stock panels with product images, prices, coloured stock badges (zero or below, under 5, otherwise) and loading/empty rows.
- Chart: area chart with gradient; sales on the left axis and orders on the right axis so the orders line is readable next to taka values; month labels; shared tooltip with taka formatting.
- Removed from the page: the global `* { font-family: Poppins }` override with its Google Fonts import (the dashboard now uses the same font as the rest of the panel) and the unused `vue-count-to@latest` script from unpkg.
- Follow-up (user): the cards use the original PNG icons again (profits, shopping-bag, order, growth, pending, order-done) inside soft tinted rounded boxes, and the Low Stock count uses the original round badge that pulses between dark and red (`.stock-alert`, now scoped to `.trsp-dash` with a standard `@keyframes`). The colour-coded stock badge was removed. Second follow-up: icon background boxes and the coloured top stripe removed so the cards are plain white like the theme; badge reduced from 50px to 40px.
- Verification: Blade cache compiled; the rendered dashboard script passed `node --check`. Browser visual check pending (user).
- Findings, not changed: `/api/dashboard` is in `routes/api.php` without authentication, so anyone with the URL can read order and sales totals; moving it under the admin web middleware needs a decision. `todaySales` excludes statuses 5, 7, 8 (Completed is excluded, Return is included) while the other figures exclude 5, 6, 8.

## 2026-12-23 - Stock, Reviews And Edition Linking Corrections Implemented

- Completed the approved three-step sequence. Shared ledger totals include opening/signed adjustments; report dates limit entry-date movements while current balance stays all-time. Legacy products without history and virtual bundles retain quantities.
- Repaired review routes/controller and DataTable CRUD/moderation. Existing reviews remain published; new customer reviews await approval. Public ratings/list/API/homepage use published records. Legacy API writes require Sanctum/admin/HasAccess. Applied the scoped review migration locally.
- Reused Edition Linking for independent products and added older/main-edition navigation alongside newer-edition cards. Missing sort orders validate cleanly and optional titles default correctly.
- PHP 8.4.15 and 8.3.28 each passed 45 tests / 294 assertions. Rolled-back local MySQL/InnoDB checks passed with no retained fixtures. PHP lint, JavaScript syntax and Blade compilation passed.
- Browser QA, role permission checks and populated-order regressions remain pending. Whole-catalog live stock refresh was not invoked. No daily-summary edit or permission grant was made. See [full checkpoint](docs/TRSP_MODULE_REQUIREMENTS.md#book-management).

Use this file to keep a human-readable history of decisions and implementation steps.

## 2026-12-23 - Confirmed Old TRSP Matching And Future API Direction

- User confirmed old TRSP is the functional reference for rebuilding approved behavior in the current project with improved structure, maintainability and performance.
- Approved the immediate Stock Report/manual refresh, Book Reviews correction and Child Books/Edition Linking alignment sequence. Remaining module priorities will be agreed after this sequence. Best Selling and additional reports stay later.
- Recorded later frontend reconciliation with a new design and the future mobile-app ecommerce API requirement. Shared business rules should remain reusable under the current MVC/service conventions.
- Updated the project plan, roadmap, module decisions, coding rules and agent guidance. This checkpoint records scope and order. The application corrections remain pending and no new application tests were run for these documentation edits.

## 2026-12-23 - Reference Book Management Menu Review

- Compared all eight reference menus with current routes, controllers, models and views. Recorded the detailed mapping in TRSP_EXISTING_PANEL_INVENTORY.md.
- Child Books links separately stocked products under a parent and supports related edition navigation. Current Edition Linking provides the closest existing flow. Review the desired all/older-edition navigation before introducing additional parent/child structures.
- All Books, Tag master, Edition master and Subject master have current implementations. Dedicated Best Selling and Low Stock admin views are incomplete, while edition-specific and subject-specific admin book-list shortcuts are absent.
- Book Reviews needs route/controller and product moderation repairs. Current website rating/comment submission exists, while the generic admin review flow has missing routed methods.
- Found a remaining stock consistency gap in the active Stock Report aggregation and Update Stocks endpoint. They omit initial/adjustment and can overwrite available product quantities. The queued recalculation was corrected earlier, while this separate path still requires correction.
- This was a static review. No application code or business data was changed, no stock refresh was invoked and no new runtime tests were run. Daily summaries remain deferred until the user requests the end-of-day update.

## 2026-12-23 - Hidden FAQ Section And Inline Tag Creation

- Follow-up styling matched Tags Add New to Category using add-newplus, the small plus-circle icon and an underline-free link. The user requested daily summaries only once at day end on request. This workflow is recorded in AGENTS.md, while technical/planning updates continue per task. PHP lint, Blade compilation and the PHP 8.4.15 suite passed with 37 tests / 196 assertions.

- Hid Product FAQ & YouTube Videos on normal/bundle create/edit using the existing d-none utility. Existing fields remain in their product forms, preserving their submitted values and saved content.
- Replaced the Tags Add New navigation link with a Bootstrap modal matching the category modal pattern. The shared modal is included outside each main product form.
- Modal creation uses the existing protected tags.store endpoint through AJAX. Its additive response now includes tag id/text. Successful creation selects the new tag alongside existing selections, closes the modal and resets its fields. Validation errors stay inside the modal and the product form remains available.
- No new route, permission grant or schema change was needed. The existing standalone Tag CRUD response remains compatible.
- PHP lint, JavaScript syntax checking and Blade compilation passed. PHP 8.3.28 and 8.4.15 each passed 37 tests / 196 assertions. Browser modal open/save/error and FAQ visibility checks remain pending under the recorded Chrome access limitation.

## 2026-12-23 - Tag Management And Multiple Product Tags

- Inspected reference Tag CRUD, product tags selection and product_tag mapping. TRSP had the tags table and legacy blog_tag references, but no Tag model, admin CRUD or product relation.
- Reused tags with soft-delete and audit fields and added product_tag with unique product/tag pairs. Added the Tag Management sidebar entry, DataTable list, create/edit forms, single/bulk deletion and paginated search.
- Normal/bundle create/edit now use AJAX Select2 multiple selection from saved tag IDs. Selected values preload on edit and clearing all selections persists correctly. Add New opens the master form in a separate tab.
- Product-tag syncing shares the product transaction and locks selected tags before assignment. Invalid, repeated or deleted tag IDs are rejected. Referenced tags, including historical/orphan pivot links, are protected against deletion. A blocked bulk delete rolls back earlier deletions in that batch.
- Preserved the legacy products.product_tags text and blog_tag data. Earlier text is shown as retained information on edit. No automatic historical text-to-master backfill was run.
- Applied only the two dated tag migrations locally. The server default created the new pivot as MyISAM, so the follow-up migration ensures InnoDB and both foreign keys. Local rolled-back verification checked persistence, edit preload, clearing, legacy preservation, delete protection, engines and foreign keys.
- Retained HasAccess on all nine new routes. Non-super-admin access requires configuring permission records through the existing Permissions UI and assigning them through the existing user permission workflow. No user/role grants were changed.
- Permission URI groups are backend/tags plus backend/tags/ajax for list, backend/tags/create plus backend/tags/store for create, backend/tags/edit/{id} plus backend/tags/update/{id} for edit, backend/tags/delete/{id} plus backend/tags/all-delete for delete, and backend/tags/search for product selector search.
- PHP 8.3.28 and 8.4.15 each passed 37 tests / 193 assertions. Changed PHP files passed lint, JavaScript syntax checking and Blade compilation passed. Browser visual verification remains pending under the previously recorded Chrome access limitation.

## 2026-12-23 - Preview Pages Drag And Drop And Specification Delete Control

- Checked the reference Book Management Pages field and this panel's Thumb Image control. Preview Pages now has a shared drag-and-drop upload area, Add Images button and individual image cards in normal/bundle create/edit.
- Click selection and dropped files accumulate in one selected list. Each card has its own remove button. Removing any selected image updates the submitted FileList, including the first image. Invalid formats, files over 2 MB and selections over 30 images show an inline error while preserving the current valid selection.
- New previews use the existing uploader CSS with scoped overrides for 140 by 160 pixel cards. Saved preview pages display separate cards. Existing edit replacement behavior and backend validation remain in effect.
- Specifications now uses a round icon-only delete button with an accessible label. Existing Add/Remove behavior is retained.
- JavaScript syntax checking, changed test-file PHP lint, Blade compilation and the PHP 8.4.15 suite passed with 32 tests / 146 assertions. Browser inventory reported an unavailable browser host, and native Google Chrome control was not approved. Visual and interactive drag/drop checks remain pending.
- Updated the daily work log for 2026-12-23. No new database migration was needed for these UI changes.

## 2026-12-22 - Product Catalog Implementation And Form Corrections

- Implemented reference classifications, publication year text, subtitle, exam year, Royal ID, optional unique SKU, country origin, tags, meta keywords, specifications, return policy and per-product website quantity limits. Existing additional publication fields, taxonomy, editions, FAQ, videos and payment restrictions are retained.
- Applied the user's form corrections to normal and bundle create/edit. Catalog Type is a hidden field preserving the existing kind, with Book as the create default. Specifications have Add/Remove rows and store a JSON list in the existing new TEXT column while supporting earlier newline text. Country Origin lists existing countries and preserves an unchanged historical value after a country rename.
- Preview Pages accepts multiple JPEG/PNG/GIF/WebP images. Create and replacement-edit tests upload two images. New page uploads replace current pages, with that behavior stated in the form. Old image deletion waits for commit and failed saves clean up new files. Product uploads use the installed Intervention GD driver.
- Product, relations, edition selection and stock writes now use a transaction. Opening stock creates an initial ledger movement and manual edits create signed adjustments. An unchanged stock input preserves sales made while a form was open. A stale deliberate stock adjustment returns validation errors and rolls back the edit.
- Recalculation now includes initial, adjustment, purchase, sale and return, excludes deleted movements, and handles an empty active ledger as zero. Pending markers are consumed under transaction locks. No bulk historical stock correction was run.
- Base prices use whole-taka rounding consistently. Product minimum/maximum quantities are checked in cart updates, checkout, direct orders and direct shipping. A product maximum overrides the website default, and blank maximum uses the website default.
- Completed the earlier Purchase visibility decision by hiding its sidebar menu. Legacy Purchase routes, records and implementation remain available.
- Applied only `2026_12_21_120000_extend_product_catalog_fields` on local MySQL. The SQL companion is an alternative deployment method and was not run locally. Publication text and catalog additions require an explicit data-preserving rollback migration.
- Verification passed on PHP 8.3.28 and 8.4.15 with 32 tests and 144 assertions on each runtime. Changed PHP files passed lint, Blade caching passed, and a rolled-back local MySQL check verified initial 17 plus adjustment -5 equals product/ledger 12, publication text and rounded pricing.
- Browser visual verification remains pending because the tool could not obtain approval to control Google Chrome. Next checks cover normal/bundle create/edit layout, specification Add/Remove, country selection, multiple-page selection, and populated website/POS order regressions. Gateway, courier and final report reviews remain deferred.

## 2026-12-21 - Local Reference Ignored And Ecommerce Stock Scope Clarified

- Request: Exclude the local reference project from Git, inspect its Book Management as a field/flow reference and record the clarified ecommerce/manual-stock model.
- Git: Added `/refarence/` to root `.gitignore`. No reference paths were already tracked, so no index removal was needed. Normal Git add/status excludes the directory; the reference files were not modified or staged.
- Reference review: Followed `refarence/trsp/core/routes/admin.php` to ProductController create/store and `backend/products/create.blade.php` (Add Books), plus product stock edit/update. The reference writes entered stock to the product. TRSP additionally requires a corresponding `stocks` ledger record, so its logic must be adapted rather than copied.
- Confirmed direction: This is ecommerce administration; Purchase stays hidden and no procurement/standalone inventory system is required. Product opening/manual stock is recorded in `stocks`; manual/ecommerce sale deductions use the same ledger. This replaces the earlier assumption of stock synchronization from a separate POS system.
- Current gap: TRSP's create stock input/assignment are commented out, while edit can write product stock directly. `ProcessStockUpdatesJob` currently ignores `initial`/`adjustment` types. Reconcile these paths before implementing manual stock and keep historical movements intact.
- Documents: Updated AGENTS.md and the decision, requirements, roadmap, backlog, project/database/dependency plans and panel inventory. Purchase visibility and product/stock logic have not been changed by this task.
- Verification: `git check-ignore` confirms nested reference code is ignored; tracked reference files = 0 and reference status entries = 0. All 12 planning Markdown documents passed local-link and table-column checks. No application execution, reference-project execution, migration or database write was performed.

## 2026-12-21 - Purchase Panel Background Matched To POS

- Correction: The user wanted the POS pattern: colored containers behind white inputs, not color directly on the inputs.
- Change: Compared the active POS create view's `pos-card-bg` filter card and `selling-info` container with Purchase create. Removed the direct input/Select2 tint and focus overrides; applied the existing POS pale blue (`#e4f6ff`) to the Purchase filter card and Shipping/Discount/Packing container only. The main page and totals retain their neutral backgrounds.
- Scope: Purchase create styling only; no form values, JavaScript, payment or purchase-save logic changed.
- Verification: Blade compilation passed; PHPUnit passed (18 tests / 42 assertions) on PHP 8.4.15. Browser appearance remains to be checked.

## 2026-12-21 - Purchase Inputs Tint And Missing Controls Investigation

- Request: Lightly tint the left filter inputs and right input area, and investigate the missing Purchase controls.
- UI: Added page-scoped pale blue-grey backgrounds to the publisher/category Select2 fields, product search and right-side shipping/discount/packing/date/note inputs. The rest of the page stays neutral; no shared CSS or save logic was changed.
- Supplier finding: `Supplier`, the suppliers migration, `Purchase::supplier()` and nullable `purchases.supplier_id` exist, but no active Supplier controller/routes or purchase supplier selection/save wiring were found. The Publications filter selects a publisher for product search, not a supplier. This is an incomplete integration, not a CSS-hidden supplier field.
- Payment finding: The create button/summary are explicitly hidden by `d-none`; the payment modal, AJAX handlers and `purchaseTransactions()` save path already exist. Edit and Transactions pages expose payment controls. Purchase create does not reset/isolate the shared `payment_details` session before its save path consumes it, so merely revealing the button would not address the payment-session boundary.
- Admin note finding: Create/edit have the textarea, the database column and model field exist, but both store/update omit validation and assignment of `admin_note`.
- History: The hidden controls and omitted supplier/note assignments are already present in the initial tracked version; no recorded decision explaining those omissions was found. Do not treat an inferred reason as a confirmed requirement.
- Verification: Blade compilation passed and PHPUnit passed (18 tests / 42 assertions) on PHP 8.4.15. Browser appearance remains to be checked. Supplier/payment/note behavior is reviewed only; no purchase/database write was performed.

## 2026-12-21 - Purchase Create Interface Review

- Request: Review the existing Purchase create interface for missing elements and remove the colored background.
- Scope: Remove the page's green/blue background styling and reveal the existing Shipping, Discount and Packing inputs hidden by `opacity: 0`, which left an empty blue panel. Retain the existing layout and calculation/save flow.
- Review findings: The create-page Payment button/summary are hidden with `d-none`; supplier selection is absent; the Admin note input is present but `PurchaseController::store()` does not assign it. These functional follow-ups are not implemented as part of the visual change.
- Implementation: Only `purchase/create.blade.php` changed. Page-scoped overrides remove inherited green/blue and summary-panel backgrounds without editing shared theme CSS; the existing Shipping/Discount/Packing row is visible again.
- Verification: Blade compilation passed and PHPUnit passed (18 tests / 42 assertions) on PHP 8.4.15. Browser appearance and purchase-save QA remain to be checked; no purchase was submitted during this change.

## 2026-12-21 - QA: POS Manual Shipping; Local bKash Switched To Sandbox

- POS create with manual shipping (product 3, bundle of products 1 and 2, 680): #49467 shipping 0 -> total 680; #49468 shipping 50 -> total 730. Both saved the division, district, upazila and post code, and created one `stocks` sale row per bundle component. No payment was added, so both are unpaid. Auto shipping was confirmed earlier by the user.
- Local `.env` (user request): the five live `BKASH_*` lines are commented out and a sandbox block is active with the sandbox base URL and empty credentials. Until the sandbox credentials are filled in, bKash checkout stops at the missing-credentials guard. The live server `.env` is not affected.

## 2026-12-20 - Guest Customer Matched By Phone Only

- Decision (user): match a guest customer by phone only; leave negative stock as `in_stock` for now. Recorded in `TRSP_MODULE_DECISIONS.md`.
- Implementation: `OrderService::storeCustomer()` (website checkout and direct order) and `SpamOrderService::resolveCustomer()` (spam conversion) no longer use `orWhere('email')`. Because `users.email` is unique, a new account gets the typed email only when no other account uses it.
- Verification: PHP syntax checks and PHPUnit (18 tests / 42 assertions) passed. Rolled-back run: admin email + new phone -> new customer without email (checkout and spam conversion); same phone again -> same customer; new phone + unused email -> email kept; user count unchanged afterwards.
- Existing data: order #49466 stays linked to user 30357; change it only if the user asks.

## 2026-12-20 - QA: Buy Now Order And Spam Conversion

- Buy Now order #49465 (website, COD): 330 + shipping 70 = 400; `discount_amount` 20 is the MRP saving (350 - 330) and is not subtracted again; division, district and upazila saved; one `stocks` sale row; COD row with amount 0. Cart keeping is to be confirmed by the user in the browser.
- Spam conversion SPM1209262 -> order #49466: order, items, shipping, COD row and one `stocks` sale row created; spam log records `converted_to_order`. Amounts are copied from the spam snapshot captured on 2026-09-12 (price 330.02, shipping 90, adjust -0.01, total 420), before the rounding fix, so they differ from current prices. Conversion keeps the snapshot by design (the customer saw those amounts).
- Observation (existing behavior, not changed): the converted order was linked to the admin account 30357 because the guest checkout used that account's email with a different phone. `SpamOrderService::resolveCustomer()` and `OrderService::storeCustomer()` both match a customer by phone OR email. Needs a decision before launch.
- Observation (existing behavior, not changed): products 4 and 5 show stock -4 with `stock_status` `in_stock`; website orders are accepted without stock. Needs a decision.
- Remaining test data: spam order #4 (pending review, 2026-09-14 snapshot amounts).

## 2026-12-20 - bKash Credentials Moved To .env

- Request: move the bKash credentials out of the code into `.env` (user request: "bkash er code env te niye jan age"). The bKash API calls and flow are unchanged.
- Config: new `bkash` block in `config/services.php` (`base_url`, `username`, `password`, `app_key`, `app_secret`) reads `BKASH_BASE_URL`, `BKASH_USERNAME`, `BKASH_PASSWORD`, `BKASH_APP_KEY`, `BKASH_APP_SECRET`. `BkashController::__construct()` reads `config('services.bkash.*')`; the hard-coded live values and the old commented-out values were removed from the controller.
- Guard: new private `BkashController::hasCredentials()`. When any value is empty, `createPayment()` logs an error, cancels the unpaid Hold order through the existing `cancelUnpaidHoldOrder()` and redirects to `payment.failed` ("bKash payment is not available right now") instead of calling the API.
- `.env`: the local `.env` received the five keys with the same values the controller used. `.env.example` lists the keys empty, with the live and sandbox base URLs in a comment. `.env` is git-ignored.
- Verification: PHP syntax checks and PHPUnit (18 tests / 42 assertions) passed. All five config values matched the old controller values (compared by hash, never printed) after `config:clear`. A guard run with one value blanked redirected to `payment-failed` and wrote the log entry; no bKash request was sent. `route:list` still shows `create.bkash.payment`.
- Deployment: the live server `.env` must get the five `BKASH_*` keys before this code is deployed, then run `php artisan config:clear` (or `config:cache`). Otherwise bKash checkout stops at the guard.
- Security: the old values remain in the git history of the initial commit. Rotate them in the bKash merchant panel if the repository was ever shared or public. Test bKash locally only with sandbox keys.

## 2026-12-20 - Payment Status Must Match Payments; Overpayment Warning

- Request: fix payment review items 4 (manual "paid" without payments) and 5 (no overpayment warning). Item 3 (courier "delivered" without a payment record) is deferred until courier requirements are clear; noted in the backlog with the courier "cancelled" stock question.
- Item 4: `Order::calculatePaymentStatus()` returns the status the active payments support; `refreshPaymentStatus()` uses it. `OrderController::updatePaymentStatus()` validates the chosen status and changes only orders whose payments support it; others are skipped and listed in a `warning` response. The Payment Status handler in the six order lists (`order/index`, `hold_order`, `paid_order`, `pending_order`, `pre_order`, `unpaid_order`) shows a warning dialog for that response.
- Item 5: `PosController::paymentMethodStore()` accepts `payable_amount` and `confirm_overpayment`. When the session list plus the new payment exceeds the payable amount and it is not confirmed, it returns 409 with the excess and a message. New shared partial `pos/partials/payment_list_script.blade.php` (`AddPaymentToList`, `ReadPageAmount`) sends the payable amount, asks "Add anyway?" on 409 and resends with the confirmation. Payable amount: POS create = order total; POS edit = order total minus bKash gateway payments; Transactions page = total minus saved payments. Purchase pages send no payable amount and are not checked.
- Verification: PHP syntax checks, Blade cache and PHPUnit (18 tests / 42 assertions) passed. Controller run: 450 due with 500 entered -> 409 (50 Tk over); confirmed -> added; 450 -> added; 200 then 300 -> 409; 200 then 250 -> added; no payable amount -> added. Status action (rolled back): #49464 (400 of 1080) to paid -> skipped as partial; to partial -> updated; #49459 and #49464 to unpaid -> both skipped. Rendered pages: Transactions page amount due 680 for #49464; edit page gateway paid 0.

## 2026-12-20 - POS Order Edit: Shipping, Division, Saved Values; "No Payment" Label

- Decisions (user confirmed): fix POS edit shipping and add the Division dropdown; keep the POS edit payment list; show "No Payment" instead of "Unknown". Recorded in `TRSP_MODULE_DECISIONS.md`.
- Shipping: `pos/edit_order.blade.php` no longer recalculates shipping on page load with the hardcoded 60 base or sets it to 0 for paid orders. Mode `saved` keeps the stored charge while products and quantities match the loaded order; a product or quantity change switches to `auto`, which calls `pos.shipping.summary` (`ShippingChargeService`, same as order creation); typing an amount switches to `manual`; the "Auto" button recalculates. The page sends `shipping_mode`. `OrderService::orderUpdate()` validates it and uses the new private `resolveEditShipping()` (saved = stored charge from the database, auto = server calculation, manual or missing = submitted amount), and now calculates the total on the server with the POS creation formula instead of trusting the page total.
- Address: the address JavaScript moved from `create_order.blade.php` into the shared partial `pos/partials/address_script.blade.php`; both pages include it. The edit page has Country -> Division -> District -> Upazila and starts from the order's saved address (`FillAddress`). The old `setTimeout` customer prefill and `GetCities()` code on the edit page were replaced. `OrderController::edit()` passes the divisions and division country IDs; `orderUpdate()` validates `division_id`.
- Saved values that were lost on save: the edit page read `$order->discount`, `$order->coupon_amount` and `$order->coupon_code`, which do not exist, so saving an order cleared its discount and coupon discount. It now reads `discount_amount`, `coupon_discount` and selects the coupon by `coupon_id`. Post code was never stored (0 of 26 shipping rows): `createOrUpdateOrderShipping()` checked for `zip_code` but POS forms send `zip`. It now stores `zip` (or `zip_code`). The edit page and `PosController::getCustomerInfo()` read `zip_code`.
- Order lists: the six "Unknown" payment-method badges in `OrderController` now read "No Payment" (grey).
- Verification: PHP syntax checks, Blade cache and PHPUnit (18 tests / 42 assertions) passed. A rolled-back run on #49464 (tables are InnoDB now, and the rollback was confirmed) rendered the edit page (division select present, saved mode, old formula gone, saved address 1/3/22/186, saved shipping 70) and saved it four ways: saved mode with the page sending 0 -> shipping 70, total 400, paid; auto with 1.0 kg -> 70, total 730, partial; auto with 1.5 kg -> 90, total 1080, partial; manual 50 -> 50, total 380. Post code 5900 was stored. The database was unchanged afterwards.
- Pending: browser QA of the edit screen.
- Browser QA (user, 2026-12-20): #49464 edited from 1 to 3 copies (1.5 kg) -> shipping 90, total 1080, partial against 400 paid; order item and stock row show quantity 3. #49459 edited to 3 copies -> shipping 90, total 1080 (adjust -0.03 from its old 330.01 prices), a 500 bKash payment added in edit and 580 cash on the Transactions page -> paid; stock rows updated. Post code was left empty in both.

## 2026-12-20 - QA #49464 and MyISAM Finding

- QA: POS order #49464 (total 400) has a 200 bKash payment from POS and a 200 Rocket payment saved from the Transactions page; status is paid, an "Order Transaction Updated" log was written, and stock row 25952 is active. Orders #49461-#49463 were soft-deleted by the user and their stock rows were restored.
- Finding: 49 of 110 tables in the local `royal` database use MyISAM, including `order_transactions`, `orders_items`, `order_logs`, `stocks`, `options`, `permissions`, purchase and return tables. MyISAM ignores transactions, so `DB::transaction()` rolls back only the InnoDB tables (`orders`, `order_shippings`, `users`, `products`). In a failed order, payment or stock write, items, payments, stock rows and logs can stay behind.
- Correction: the "rolled-back" dry runs on MyISAM tables were not rolled back. Leftovers: `order_transactions` 36477 and 36478 (created and soft-deleted, order #49463), `order_logs` 82934-82937 (#49463), and `stocks` 25947 (created and soft-deleted, order #49458, from 2026-12-19). The soft-deleted rows do not change totals or stock. Cleanup is waiting for the user's approval. Future dry runs must not rely on rollback for MyISAM tables.
- Proposal (waiting for the user): convert the order, payment, stock, purchase and return tables (or all MyISAM tables) to InnoDB with an SQL file, locally first, then on the live database after a backup.

## 2026-12-20 - All Tables Converted to InnoDB; POS Edit Review

- Decision: user confirmed that every table uses InnoDB (recorded in `TRSP_MODULE_DECISIONS.md` and `docs/TRSP_DATABASE_MASTER_PLAN.md`).
- Backup: a full local dump was taken before the change (`royal_before_innodb_2026-12-20.sql` in the session scratchpad; temporary, not part of the repository).
- Cleanup (user approved): deleted the 7 dry-run leftovers: `order_transactions` 36477 and 36478, `order_logs` 82934-82937 (order #49463) and `stocks` 25947 (order #49458).
- Conversion: added `core/database/sql/2026_12_20_trsp_convert_myisam_to_innodb.sql` (header with steps, two check queries, 49 explicit `ALTER TABLE ... ENGINE=InnoDB` statements). Pre-checks found no FULLTEXT/SPATIAL indexes, no secondary auto-increment keys and no zero dates. Ran it on local `royal`: 110 of 110 tables are InnoDB.
- Verification: inserts into `order_logs` and `order_transactions` inside a transaction were rolled back (row counts back to 23 / 16). PHPUnit (18 tests / 42 assertions) passed.
- Live database: not changed. Needs a backup, the file's check queries, then the conversion at a quiet time.
- POS order edit review (not changed yet): `pos/edit_order.blade.php` recalculates shipping on every page load (`window.onload` -> `renderCart()` -> `getCartTotalWeight(60, cart)`). It uses a hardcoded base charge of 60 instead of the shipping settings (70 base, 20 per extra kg), and returns 0 for orders whose payment status is paid. Opening and saving an existing order can therefore change its shipping (70 -> 60), and a paid order's shipping becomes 0, leaving it overpaid. Other open items: the edit screen has no Division dropdown, and the keep/revert decision on the POS edit payment list is pending.

## 2026-12-20 - Order Transactions Page: Save and Delete Fixes

- QA: POS order #49463 (total 400) got a 200 bKash payment in POS, so it was partial. On the order Transactions page a second 200 was added, but the database shows it was never stored: no transaction row, no order log, and the order was not updated. The "Make Payment" modal only adds to the session list; only "Save Order Payment" stores it, but the modal's message said "Payment method saved successfully". Deleting the bKash row soft-deleted it, but the order stayed partial because delete did not recalculate the status. With no active payment the order list shows the method as "Unknown".
- Fix: new `Order::refreshPaymentStatus()` recalculates `payment_status` from active payments (paid when payments cover the total, unpaid when nothing is paid, otherwise partial; same rule as the POS flow). `OrderController::transactionsStore()` uses it. `transactionsDestroy()` now deletes the payment, recalculates the status and writes an "Order Payment Deleted" log inside one DB transaction, and returns 404 with `error` when the payment is not found.
- UI: the shared "Make Payment" message now says the payment was added to the list and the Save/Place Order button stores it. The Transactions page shows a note that new payments are not saved until "Save Order Payment" is clicked. Its delete link now uses its own `transaction-delete-btn` class, because the global `.delete-btn` handler also fired and sent a GET request to this POST-only route.
- Verification: PHP syntax checks, Blade cache and PHPUnit (18 tests / 42 assertions) passed. A rolled-back run on #49463 gave: bKash 200 -> partial, cash 200 -> paid, delete one -> partial, delete all -> unpaid, missing ID -> 404; logs were written; the database was unchanged afterwards.
- Open: #49463 itself still shows partial with no payments (old delete); recalculating it needs the user's approval. The order list label "Unknown" for orders without payments and the Transactions page "Received By" column (shows the customer, not the staff member) are not changed yet.

## 2026-12-20 - Coding Rules Document

- Request: Record the team coding rules: follow the existing formats (DataTables, helpers and other patterns), write readable and debuggable code, no minified code, follow MVC, no shortcuts.
- Added `documentation/planning/TRSP_CODING_RULES.md`, based on the current code (Edition module as the reference; global DataTable and delete handlers in `backend/include/scripts.blade.php`; helpers in `app/Helpers/helper.php`; `HasAccess` permission check; SQL files in `core/database/sql/`). `AGENTS.md` now points to it.
- Open for the user: new modules (Editions, Spam Orders) have no `permissions` rows, so only super admins can open them; schema changes currently use both SQL files and migrations.

## 2026-12-20 - POS Layout Polish and Payment Session Fix

- QA: POS order #49462 (customer 30361, Joypurhat / Joypurhat Sadar) saved division 2 (Rajshahi) from the new dropdown, reduced stock for product 4 (row 25950) and has no payment, so it is unpaid. Shipping 70 for 500g, total 400.
- Layout: in `pos/create_order.blade.php` the Address field is `col-md-6` (one-line textarea), so it sits on the same row as Upazila and Post Code again after the Division column was added. The "Shipping Information" heading and the customer "Create" button use new scoped styles (`.pos-section-title`, `.pos-create-customer-btn`, indigo accent) instead of the green Bootstrap classes.
- Payment fix: the order Transactions page (`OrderController::transactionsShow/transactionsStore`) shares the `payment_details` session with POS. After the POS edit screen loaded saved payments, adding a payment on the Transactions page would have stored those payments again. `transactionsShow()` now clears the session list, and `transactionsStore()` skips entries that already have a saved id. The " unpaid" typo (leading space) in `transactionsStore()` is fixed; no stored order had it.
- Verification: PHP syntax check, Blade cache and PHPUnit (18 tests / 42 assertions) passed. Browser check of the layout is pending.
- Payment list validation (user approved items 1 and 2 of the payment review): `PosController::paymentMethodStore()` now requires an existing payment method and an amount greater than 0 (max 999999.99, rounded to 2 decimals), and limits transaction ID and note length. `removePaymentMethod()` requires a non-negative integer index inside the list; the old `>= 0 || <` check let a wrong index remove another payment (for example -1 removed the last one). An out-of-range index returns 422 with an `errors` message. These routes are shared by POS create/edit, order Transactions and purchase pages, which all use the same field names and show `errors`. Tested through the controller: missing/invalid method, empty, negative and zero amounts and bad indexes are refused; valid adds and removes work.
- Open (waiting for the user): courier "delivered" marks paid without a payment record, manual payment status can be set to paid without payments, overpayment is accepted silently, Nagad takes no real payment.

## 2026-12-19 - POS Address: Division -> District -> Upazila

- QA: Website order #49460 reduced stock at creation (stock row 25948), and cancelling it soft-deleted that row, so stock came back. POS order #49461 saved division 2 (Rajshahi) from Joypurhat.
- Request: POS create order should have a Division dropdown so choosing a division lists its districts, and a district lists its upazilas.
- Change: `pos/create_order.blade.php` now has Country -> Division -> District/City -> Upazila. Division is enabled only for countries whose districts have a division (Bangladesh); other countries list districts by country as before. Picking a district without a division fills its division. District and upazila start empty with placeholders, so the first entry is no longer selected by default. Selecting a customer fills the address in order using promises instead of fixed `setTimeout` delays. Uses the existing `places.districts_by_division` route.
- Backend: `PosController::index()` passes divisions and the division country IDs; `getCustomerInfo()` returns `division_id` (from the shipping row or its city); `posOrderStore` validates `division_id` as optional. Shipping still derives division from the city when none is sent.
- Not changed: `pos/edit_order.blade.php` still has Country -> City -> Upazila; division is derived from the city on save.
- Data notes (not changed): duplicate districts 73 Patuakhali, 74 Chittagong and 75 Tangail have no division, so they no longer appear once a division is chosen; no order uses them. City 65 "West Bengal" has country 2 (no such country) and division 1, so it appears under Chattagram; no order uses it.
- Verification: PHP syntax checks, Blade cache and PHPUnit (18 tests / 42 assertions) passed. Barisal returned its 6 districts, and customer 30361's info returned division 2. Browser QA is pending.

## 2026-12-19 - Order Flow QA Fixes: Stock, bKash, Rounding, Division

- QA: Website COD order #49458 and POS order #49459 were checked in the `royal` database after the Laravel 13 upgrade. Source IDs, COD transaction, shipping (500g = 70, exactly 1.00kg = 70), address and child-category snapshots were correct. Gaps found: Website orders never reduced stock, discount prices produced paisa mismatches (330.01 vs 330.02), and POS shipping rows had no division.
- Decisions: Recorded in `TRSP_MODULE_DECISIONS.md` (2026-12-19). Normal orders reduce stock at creation; bKash Hold orders reduce stock only on payment success; failed/cancelled bKash payments cancel the Hold order; reactivating a cancelled/hold order reduces stock again; POS may sell into negative stock; prices are rounded to whole taka; payment/courier API code stays as-is.
- Stock: `OrderService::saveStockInfo()` now skips only Cancelled (5) and Hold (8) orders instead of all Website COD orders. Website checkout and direct orders call it at creation. New public `saveStockForOrder()` rebuilds stock from saved order items and is used by spam conversion, the bKash success callback and status changes out of Cancelled/Hold. Cancel and single/bulk delete already returned stock and were not changed.
- bKash: the success callback crashed after saving the payment because it built `OrderService` with one of its three dependencies; it now resolves the service from the container. Payment, payment status, status change and stock are saved in one DB transaction, a repeated callback for the same trxID is ignored, and stock comes from order items instead of the session cart. The cart is cleared only for cart-checkout bKash orders, so direct orders keep the visitor's cart. Failed/cancelled callbacks cancel an unpaid Hold order inside a DB transaction. bKash API calls were not changed.
- Rounding: `priceAfterDiscount()` returns whole taka (350 - 5.71% = 330).
- Division: POS shipping derives `division_id` from the selected city. `core/database/sql/2026_12_19_trsp_order_shipping_division_backfill.sql` filled the 6 empty rows.
- POS edit payments: the edit screen now loads the order's non-gateway payments into the editable list and saving syncs to it (soft delete), with a guard against another order's list. Correction: the reported duplicate payments on #49456 were already soft-deleted by the operator; the original flow was working. Keep/revert is pending the user's decision.
- Files changed: `core/app/Helpers/helper.php`, `core/app/Services/OrderService.php`, `core/app/Services/SpamOrderService.php`, `core/app/Http/Controllers/BkashController.php`, `core/app/Http/Controllers/backend/OrderController.php`, `core/app/Http/Controllers/backend/PosController.php`, `core/resources/views/backend/modules/pos/edit_order.blade.php`, the SQL file above, and planning docs.
- Verification: PHP syntax checks, Blade cache and PHPUnit (18 tests / 42 assertions) passed. Rolled-back database dry runs confirmed: stock reduced once for #49458 and not again on a repeat run, no stock for a Hold order, and the POS payment sync plus the other-order guard. Browser QA of the new behavior is pending.
- Open: courier sync (`CoreController::updateOrderStatus`) sets Cancelled without returning stock; left unchanged until the user decides how courier returns interact with the Return module.

## 2026-12-19 - Planning Status Reconciled

- Request: Update all planning documents to reflect completed work, actual verification and the next starting point.
- Evidence: Reviewed earlier dated work-log entries, recorded user confirmations, current taxonomy/edition/source model relations, direct-order/shipping/spam service code and relevant admin/POS routes. This was a documentation review, not a new runtime/database QA session.
- Updates: Reconciled the project plan, module requirements/decisions, roadmap, backlog, panel inventory, database plan, dependency map and upgrade follow-up. Kept decisions separate from implementation and verification status; removed obsolete pending decisions for taxonomy, editions, source names, direct orders and shared shipping.
- Confirmed scope: Taxonomy/class-subject wiring, edition CRUD/linking/cards, Website/POS source IDs and filter, direct ordering, spam Phase 1, shared shipping and Laravel 13 compatibility are implemented. Edition cards, spam Phase 1, POS automatic Add Sale shipping and later login/warning resolution have recorded user confirmations; their broader regression QA is not assumed complete.
- Verification boundary: The 18-test/42-assertion results remain dated 2026-12-17. Full populated MySQL Website/direct/POS orders, manual shipping zero/nonzero/Auto, payment/stock/invoice/report checks and sandbox integrations remain pending. The user is testing; no unreported result was promoted to Done.
- Next checkpoint: Follow the roadmap resume checklist, record QA results and fix failures; then review legacy POS order-edit paid-order/shipping behavior before any migration. Full launch scope and future operational/content workflows remain unconfirmed.
- Changes: Planning Markdown only. Historical implementation log entries were retained; no application code, configuration, database or migration was changed.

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
