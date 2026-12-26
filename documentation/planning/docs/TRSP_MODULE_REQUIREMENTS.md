# TRSP Module Requirements

This is the main source for confirmed behavior, reference comparisons and remaining gaps. Use PROJECT_PLAN for overall scope, ROADMAP for the next checkpoint, WORK_LOG for dated evidence, and TEAM_TASKS for the ordered work list. The user decides assignments.

## Current verified checkpoint

Catalog corrections, status alignment, admin Order correctness and Representative CRUD/order attribution are implemented. PHP 8.3.28 and 8.4.15 each passed 109 tests / 775 assertions. Scoped migrations and local MySQL rollback verification are complete. Browser, staff-role, concurrent-browser and full populated business-flow QA remain open. Historical sections retain their original scope; section 9 records current Representative behavior.

## Author and Publisher

| Reference/current comparison | Result |
| --- | --- |
| Reference Author name / photo / bio | Existing name / icon / description cover them; preserve full biography |
| Current extra fields | Keep cover image, status, slug and SEO title/description/image |
| Reference publication representation | Inspected reference search uses seller User records for publications; a separate matching Publisher CRUD model/controller was not found. Keep the current Publisher master; do not migrate seller accounts into it |
| Publisher products | Corrected inverse to hasMany; a publisher may have multiple independently stocked products |
| Homepage links | Corrected Author and Publisher inverse pivot keys to author_id/home_author_id and publisher_id/home_publisher_id |
| Book-list navigation | Author/Publisher Books counts/links reuse Product List filters and labels, alongside Edition/Subject/Category/Subcategory filters |

Confirmed implementation:

- Validate names/text lengths, status, files and unique slugs before writes. Soft-deleted slugs remain reserved by application validation. No legacy duplicate cleanup or new database index was applied.
- Keep existing URLs when an edit omits slug. Existing encrypted edit/delete URLs and numeric update-form IDs retain their contracts; invalid encrypted IDs return 404.
- Reuse TaxonomyService for transactional saves and real GD/WebP conversion. Keep prior images until commit; clean failed uploads. Tests write into private temporary directories.
- Reject deletion when products (including soft-deleted products) or homepage sections reference the record. Bulk deletion validates IDs and is atomic.
- Author/Publisher deletion remains soft deletion with audit fields; retain their images for history/restoration. Existing product mappings are not rewritten.
- Lists escape text, eagerly load creator/count data, report correct total/filtered counts, paginate with correct serial numbers and support all-row exports. Active Select2 search excludes hidden/deleted records.
- No new route, role grant, database column or migration was needed. Existing list/search/product permissions apply.

## Taxonomy

| Reference/current comparison | Confirmed behavior |
| --- | --- |
| Category -> Subcategory -> Child Category | Validate the actual ancestor chain; Subcategory edit includes a searchable parent selector |
| Parent/type changes | Block changes when descendants or product links would become inconsistent; do not silently rewrite mappings |
| Existing extras | Preserve cover images, descriptions, category type, status and SEO fields |
| Slugs | Validate creation against the correct table; Category/Subcategory name edits preserve stored URLs; child slugs use their existing editable form |
| Images | Localized transactional image handling via installed GD library; shared legacy upload helper remains unchanged |
| Deletion | Protect descendants, product pivots including archived products, homepage category sections and offer category links; bulk checks are atomic |
| DataTables | Correct counts, serials, sort direction, escaping, legacy missing-parent display and all-row export queries; remove invalid nested table-cell markup |
| Books shortcuts | Category/Subcategory lists reuse the existing Product List and relation counts; Edition/Subject behavior stays covered by regression tests |

Reference home/header_subject/text_category switches and meta_keywords remain later frontend/SEO decisions. Keep current homepage sections. Converting all legacy taxonomy tables to a uniform soft-delete schema is also a separate decision. No schema migration or historical cleanup was included.

## Book Management

### Stock Report and Update Stocks

- Current balance = initial + signed adjustment + purchase + return - sale, excluding deleted movements. Queue/manual refresh/report share the calculation.
- Date ranges filter stock_entry_date period movements and matching products; Current Stock remains all-time. Opening and adjustment columns are shown.
- Preserve stored stock for legacy products with no ledger history. Products with history but no active movements calculate to zero. Exclude virtual bundle parents from the report and preserve their quantities.
- Refresh uses authenticated/admin/HasAccess-protected POST /stocks/update with AJAX feedback; GET does not write. No full live-catalog refresh or historical backfill was performed during verification.
- Product images use constrained thumbnails beside wrapped names; columns retain separate movement/balance data.

### Book Reviews

- Existing reviews retain status 1 (published); new customer submissions explicitly use status 0 (pending), with an awaiting-approval message.
- Customer rating is 1–5 for an active product, with one active submission per user/product, including pending/hidden reviews. A soft-deleted review may be replaced.
- Admins can edit, publish/hide and single/bulk soft-delete. General testimonials retain optional product/rating, images and long existing comments. Product-linked reviews require ratings.
- Public product lists/counts/ratings, public review API and homepage rendering use published, nondeleted records. Legacy API mutation/edit endpoints require Sanctum/admin/HasAccess.
- Moderation migration 2026_12_23_130000 is applied locally: indexed status, audit fields and deleted_at. SQL companion is an alternative deployment artifact, not an additional local execution.
- Publication filter sits in a separate card above the table. Header actions wrap together; row actions are equal 34px edit/publish-hide/delete icons with accessible labels. Product/reviewer/comment cells wrap.
- Create/edit product Select2 uses explicit field width and a local dropdown parent to avoid the global theme width expansion.

### Child Books and Edition Linking

- Reuse existing Edition Linking for independent versions, each retaining its price, stock, SKU and metadata; no second parent/child stock structure.
- Main product order is 0; linked editions use unique positive sort orders. Missing order validates cleanly; omitted group titles default to the main product name.
- Keep newer-edition cards and expose other active older/main editions on book/stationery pages. Exclude disabled/deleted groups and inactive/deleted products.
- Unlinking/deleting a group preserves products and stock. A separate Child Books menu/list was not added by this alignment.
- Edition/Subject Books shortcuts and the later taxonomy/Author/Publisher shortcuts all reuse the existing Product List.

### Remaining verification

1. Browser-check product/bundle forms, tags, preview pages, stock date/current-balance display, refresh feedback, reviews/moderation and older/newer edition navigation.
2. Browser-check taxonomy and Author/Publisher create/edit/image replacement, deletion guards, parent selection, list alignment and Books links/search/pagination.
3. Verify staff permissions for existing list/search/actions and protected stock refresh. No role grants were made automatically.
4. Record populated website/direct/manual orders, cancellations/returns, bundles and public navigation results. Automated/MySQL checks do not replace this QA.
5. Inspect target schema before deployment and apply required migrations once; consult DATABASE_MASTER_PLAN for details.

---

This file stores module-level requirements for TRSP. Requirements are expected to change as decisions become clearer.

## Scope Clarification - 2026-12-21

Confirmed: ecommerce administration with manually entered product stock and an auditable `stocks` ledger. Purchase/procurement and a standalone warehouse inventory module are outside the active scope; Purchase is to stay hidden. An external POS synchronization integration is not confirmed. Earlier purchase-review or external-stock assumptions are superseded by this clarification.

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

2026-12-23 form visibility update is implemented. Hide the FAQ/YouTube section while retaining saved content and input values. Tags Add New uses an AJAX Bootstrap modal on normal/bundle create/edit, selects a newly created tag and displays validation errors in place. Existing Tag CRUD remains available.

2026-12-23 tags requirement is implemented with automated and rolled-back local MySQL verification. Manage saved tags through CRUD and select multiple tags through AJAX Select2 search on normal/bundle create/edit. Existing selected values must load on edit and clear correctly when removed. Keep legacy free-text values visible and preserved. Tags used by products or blogs are protected from deletion. New Tag routes require existing permission configuration for non-super-admin users. Browser visual QA remains pending.

2026-12-22 catalog corrections are implemented and automatically verified. Specifications require repeatable items, Country Origin must list existing countries, Catalog Type stays hidden, and Preview Pages supports multiple images. Existing catalog kind is preserved when editing. New books default to the Book catalog kind.

Status: In Progress

Confirmed manual stock requirement, implemented with automated and local MySQL verification on 2026-12-22. Browser and populated-order QA remain pending.

- Use the local reference project's Book Management as a field/flow reference while retaining TRSP's existing product structure.
- Product creation accepts manual opening stock and records it in `stocks`. Later manual stock changes must also have a corresponding ledger movement.
- Manual sales and ecommerce order sales deduct through the same ledger; the available product quantity must agree with those movements.
- Initial/adjustment entries are included in recalculation, with deleted movements excluded. Stock edits are transactional and reject stale deliberate changes. Existing product stock was not bulk backfilled.
- Existing order payment-timing and negative-stock rules are unchanged by this scope clarification.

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

### Current Order logic reconciliation - 2026-12-26

File-only comparison requested after the completed support, packaging/urgent/print and list UI work. Checked active reference routes/methods and current OrderService/OrderController/ReturnController/views against the latest user decisions. No browser was used; no application, schema, retained data or grants changed. Earlier O-01 through O-14 rows below remain historical baselines, not the current backlog.

| Scope | Current verified state | Still open |
| --- | --- | --- |
| Status and stages (O-01) | Canonical 0-7 plus Return 8; POST/validation/locks/audit, confirmation/completion timestamps, On The Way regression guard and configured packaging/completion capabilities | Full allowed transition/edit-stage rules and the policy for editing shipped/completed or archiving paid orders are not complete |
| Stock and payments (O-02/O-09) | Shared ledger release/reactivation and repeat-safe delete/status writes; manual recorded-payment checks, atomic payment batches/replay guards and real before/after audit | Operational Hold versus payment Hold distinction, POS create replay, full POS edit/payment reconciliation and actual concurrent/provider scenarios still need review/QA |
| Initial confirmation/support (O-03/O-05/O-06) | Call Not Picked/Hold/Confirmed queues via filters, support assignment/clear, retained owner, reasons, optional estimate and visible note/history; live role common + additive user extras | Later feedback calling is separate; assignment change details still show staff IDs; list internal-note preview and detail customer-note/date summary are missing |
| Packaging/urgent/printing (O-04/O-07/O-08) | Packager assignment/filter, selected stage moves, urgent set/clear/badge/filter, single/bulk invoice and first/latest/count tracking; whole mixed orders print | Staff rollout/QA. Urgent-first sorting, weight/salary, reports and PDF zip variants remain deferred. Print tracking records invoice generation, not proof of a physical printer completing a print |
| Delay/follow-up (remaining O-07) | Estimated date exists | No routed delayed-order worklist equivalent to old delay_orders, which uses confirmed/estimated dates and elapsed days. Its exact follow-up rule must be reviewed before adaptation; no structured retry scheduler was proven in old code |
| Return/refund (O-10) | Return status and a separate Return module exist | No reviewed bridge from original order/items into return quantities, receipt/stock and refund records. A status change alone does not perform that workflow. Existing ReturnController::store also selects purchase_date while handling return_date; include in the Return review |
| Post-sale support (O-11) | Current support ownership/history and product Book Reviews exist | Old confirmed-order feedback and completed-order feedback lanes, feedback owner/outcome/time and customer fraud-note handling are not equivalent current workflows. COD spam quarantine is already present and must remain separate |
| Temporary/intake extras (O-12/O-13) | Current prepaid Hold, normal checkout, recipient shipping and promotional gifts exist | Old temporary/incomplete-payment order visibility, customer_type/exam_year snapshots, dedicated gift checkout and manual Make Gift flow are unconfirmed carryover scope; do not describe every gift/payment feature as absent |
| Representative (O-14) | CRUD, optional manual-order attribution, display/filter and invoice propagation are implemented | Representative reports/commission/targets remain later |
| View/filter corrections | Duplicate Email removed; wider Order Info, colors, fixed desktop filters/table scrolling, taller table and aligned Search/page size implemented | Detail dates/customer note and links to existing invoice/Transactions/shipping/editor; list Paid/Due and internal-note summary; readable assignment names; consistent escaping and permission-aware buttons |

**Verified filter behavior:** All Orders and filtered bulk invoice both fall back to the last 30 days when date_range is absent, and both skip the date condition when search is nonempty. Reset clears the visible date input but does not mean All-time in the backend. The gap is explicit/consistent user-facing date/reset/search semantics and older outstanding-order visibility; it is not evidence that current list and invoice have different default date windows.

**Confirmed adaptations, not missing features:** no separate Packed sub-state; no hardcoded old role IDs; status actors do not overwrite the support owner; no unrestricted GET move-all-orders action; no automatic Paid mark without recorded-payment support in the current manual admin path. Old completion/POS/SMS side effects are not a reason to bypass current payment/stock rules. Provider-specific reconciliation stays deferred.

**Suggested remaining order:** (1) scoped Order usability/data-output/date-filter corrections, (2) edit/transition/Hold/paid-archive policy and affected POS regression, (3) original-order-linked returns/refunds, (4) separate feedback/customer-care workflow, (5) decide optional intake/gift extras. Reports, gateway/courier, frontend redesign and mobile API keep their existing later placement. The user chooses assignments; no implementation is authorized by this comparison.

### Order list UI corrections and remaining view parity - 2026-12-26

User requested comparison, then prioritized these UI corrections. Reviewed the active old list/detail/support/confirmation/packaging routes/views against current code and Claude's subsequently completed packaging/urgent/print work. That completed work supersedes the earlier comparison gaps below; do not reimplement urgent, packager selection, stage capabilities, bulk print or print tracking. The user-approved omission of a separate Packed step remains authoritative.

Implemented UI corrections:

- Removed the duplicated Email header and response cell in all six lists. Shipping Details retains its existing labelled email. Headers and data both have 12 cells; Order Info uses a shared wider column style. Excel's existing header-name mapping remains valid after the shift.
- All Orders groups bulk actions separately from status shortcuts, with distinct semantic colors and an active shortcut indicator. Large-screen filters use six fields per row. No actions, filter values or permissions from Claude's work were removed.
- On suitable desktop viewports, the result card fits the available height and its rows scroll independently under sticky table headings, leaving the filter card visible. Search/page-size controls and pagination/count stay outside the row scroller. Small or short viewports retain normal document flow and horizontal table overflow.
- Height/alignment follow-up: filter spacing is compact and Apply/Reset shares the filter grid instead of a separate full row. Search aligns left and Show/select/Results stays on one line at right; reduced toolbar/padding overhead gives the rows more height. Desktop layout verified in browser.

Remaining view comparison gaps (not implementation approval):

| Area | Old/reference vs current | Next correction / scope |
| --- | --- | --- |
| Detail summary | Old shows created/confirmed dates and the estimate near the invoice identity. Current has estimated date, totals and history but no concise created/confirmed/completed summary or customer note on detail | Add a compact, readable summary and show customer/internal notes distinctly |
| Detail quick actions | Old provides invoice/payment-history/shipping/discount controls in one view. Current invoice, Transactions and Shipping Edit work from list actions; discount/manual shipping work in the POS editor | Reuse those routes from detail as permission-aware shortcuts; do not build duplicate payment or price writers |
| List work summary | Old lists Paid/Due and Our Note; current amount cell shows totals/components, with notes/history mainly on detail | Consider paid/due and a short latest internal-note preview without making the table wider again |
| Ownership history | Current audits assignments but displays old/new staff IDs in the change details | Resolve names in the controller for readable history, retaining IDs/historical fallback |
| Outstanding queues / counts | Old confirmed view has Regular/Pre-order/Urgent counters. Current supports urgency/pre-order/status filtering but no matching counters. Current list date fallback is last 30 days; reset clears the input while the backend still defaults to that window, and search skips the date condition | Review explicit All-time/reset/search behavior and list/invoice parity before relying on queues for older outstanding work; counters are presentation work, not missing statuses |
| User-provided table text | Current row HTML directly concatenates shipping/customer/product text in several cells; new support history already escapes it | Escape those fields consistently in a scoped follow-up, and align visible edit/delete/status controls with configured permissions |
| Manual gifts / customer flags / feedback | Old detail offers Make Gift and old support views expose spam/fraud and feedback controls. Current automatic gift/spam services exist, while the equivalent manual operational controls are not established | Compare these flows separately; do not describe all gift/spam behavior as absent or copy old stock/payment side effects |
| Deferred operations | Courier tracking/integrations, weight/salary, additional reports and feedback/returns are separate from this UI correction | Follow existing deferred decisions; do not restore the abandoned Packed step |

Evidence: old orders/index, call-confirm, details_view, support_index_new, packaging_index, callconfirm_bulk; their registered OrderController methods; current six order list views, detail/support partials, OrderController and shared DataTable/export script. No reference edits or retained business-data changes.

### Packaging, urgent, print and stage permissions implemented - 2026-12-26

Implemented by Claude Code after the user's assignment, following the decisions in TRSP_MODULE_DECISIONS.md. Migration `2026_12_26_120000` (plus `database/sql/2026_12_26_trsp_order_packaging_urgent_print.sql`) is applied to the local `royal` DB only.

- **Permissions (catalogue only, no automatic grants):** Urgent Flag (`backend/orders/urgent`), Packaging Actions (`backend/orders/assign-packager`, `backend/orders/stage/packaging`), Mark Completed (`backend/orders/stage/completed`). The two `stage/*` slugs are capabilities, not routes. Super admin (role 1) keeps full access as before.
- **Stage rule (behavior change):** moving orders to Packaging or On The Way now needs Order Update **and** Packaging Actions; Completed needs Order Update **and** Mark Completed. Rule lives in `OrderService::canMoveToStatus()`; the status dialog lists only statuses the signed-in user may set, and the server returns 403 otherwise. Other statuses are unchanged. Courier sync and bKash status writes are system actions and are not gated.
- **Urgent:** `orders.is_urgent` (indexed). Mark/Clear from the All Orders toolbar (checked rows) and the order detail page; repeats are no-ops; each change is audited in `order_logs`. Red "Urgent" badge in the six order lists; Urgency filter (All / Urgent / Regular) on All Orders, also used by bulk invoice. Lists are not re-sorted.
- **Packager:** existing `orders.packager_id`, now indexed with FK to users (restrict). Assign/clear from the All Orders toolbar and the detail page; eligible packagers are active admin users with Packaging Actions (or super admin); audited. Packager and Packager Assignment filters on All Orders and bulk invoice. Legacy `packaged_status/at/by` columns remain unused.
- **Print tracking:** `first_printed_at/by`, `last_printed_at/by`, `print_count`. Single invoice records after the invoice renders; bulk invoice records every printed order. Updates are direct, so printing does not change `updated_by` and adds no history row. Lists show "Printed Nx, last ... by ..." or "Not printed"; the detail page shows first/last print and count.
- **Bulk print:** the toolbar entry on All Orders is restored. It prints checked rows, or every order matching the current filters (status incl. Pre-Order, urgency, packager, support, representative, source, method, date, search) with the existing 600-order cap; mixed pre-order orders print whole. Selected IDs are now validated.
- **Shortcuts:** Packaging added to the All Orders stage shortcuts. Moves to Packaging/On The Way use the existing Order Status bulk dialog, not a separate button.
- **Tests:** `OrderPackagingUrgentPrintTest` (7 tests / 65 assertions); the Representative test fixture now runs the new migration.
- **Remaining:** choose which roles/users get the three new permissions (staff who move orders to Packaging/On The Way/Completed today need them); browser and non-super staff QA; run the migration on live after a backup. Deferred: packer weight/salary, packaging reports, urgent-first sorting.

### Packaging, priority, print and stage capabilities comparison - 2026-12-26

Comparison only, assigned by the user to Claude Code. Active reference methods were identified with the PHP tokenizer (commented copies excluded) and matched to registered routes, views and the reference database `royalsp_ecom` (read-only counts). Current code and the local `royal` database were read only. No application, schema, data or permission changes; no tests run for this comparison. Refines O-01 (stage capabilities), O-04 (packaging), O-07 (urgent) and O-08 (print).

**How the old system was actually used** (reference `orders`, 135,942 rows, latest 2026-07-18):

| Feature | Usage evidence | Reading |
| --- | --- | --- |
| Urgent flag | 9,955 orders; 1,763 of 12,591 orders in 2026 (about 14%) | Actively used |
| Print tracking (printed / reprinted by and at) | 66,675 printed, 9,166 reprinted; latest print 2026-04-02 | Used |
| Packager assignment (`packager_id`) | 7,831 orders; latest 2025-07-07 | Used until mid-2025 |
| Packaging sub-state (`packaged_status` 2 = Packaged) | 5,507 orders; latest 2022-11-21. Value 1 (Waiting) is set automatically on Confirmed/Packaging, so its 57,020 rows are not operator actions | Packed flag abandoned after 2022 |
| Packaging history (`packaging_supports`) | 981 rows; latest 2022-11-22 | Abandoned |
| Packer scan + weight (`packer_id`, `order_weight`) and packer salary report | 1 order (2025-05-26) | Practically unused |

**Old behavior vs current coverage:**

| Area | Old TRSP (active code) | Current project | Gap / note |
| --- | --- | --- | --- |
| Packaging worklist | `processing` list shows status 2 (Packaging). The separate `orders_for_packaging` page is broken: its AJAX method calls `exit;` right after counting, so it returns no rows. `packaging_orders_filter_search` lists by `packaged_status` and date | Status 2 Packaging exists in the aligned status list. All Orders can filter by status; the 2026-12-26 shortcuts cover Pending/Call Not Picked/Hold/Confirmed only | No Packaging shortcut/worklist. Do not copy the broken page |
| Move Packaging -> On The Way | `packaging_to_ontheway` (GET, no permission check, no selection) moves **every** status-2 order to 3; its message wrongly says "updated to packaging" | Status changes go through OrderService (POST, locks, audit, stock rules, reasons) for selected orders | Use selected-order bulk status change; never an "all orders" button |
| Packaging sub-state | `updatePackagingData` (permission `package_management`): 0 Pending / 1 Waiting / 2 Packaged; Packaged sets `packaged_by/at` and moves the order to On The Way (3); writes `packageRecord` + `supportRecord` text history | Columns `packaged_status` (varchar), `packaged_at`, `packaged_by` (varchar), `packager_id` exist but no code writes them (all 35 local orders NULL) | Decide whether a Packed step separate from On The Way is wanted (old data says it was dropped) |
| Packager assignment | `update_order_packager(_new)` sets `packager_id` by order number (no permission check, no lock, no history); selectors list users of hardcoded role 14 | `packager_id` column only; no selector/action/filter | Reuse the column; choose eligible staff by permission, not role ID; audit in `order_logs` |
| Packer weight + salary | Packer scan page saves `packer_id` + `order_weight` (looks orders up by id although the field is called order number); report pays `book qty x 1 + weight x 1` with rates hardcoded to 1 | Nothing equivalent | Defer with reports/incentives |
| Urgent | `urgentOrder` (GET, no permission check) sets `urgent = 1`; cannot be unset. Lists show a "Mark as Urgent" button or "Urgent" badge; Confirmed list filter and dashboard count of urgent Confirmed orders | No urgent field or flag | Add set **and** clear with permission and audit, badge, filter and print selection |
| Single invoice | Invoice link calls `printcheck`: first print records `printed_by/at`, later prints record `reprinted_by/at` (only the latest reprint is kept); list colours the icon | Row "Print Invoice" button renders `invoice_new` by AJAX; no print tracking | Add print tracking if wanted |
| Bulk print | Confirmed list: print all (100 per page), urgent, regular, pre-order variants; Packaging list: print all status-2 orders (no limit). Bulk prints do **not** record print tracking. Pre-order variant prints only pre-order items; urgent/regular variants exclude any order containing a pre-order item, so the regular items of mixed orders are never printed by these variants. A separate `bulk-invoice/call-confirm` route zips one PDF per Confirmed order | `bulkInvoice` already supports selected IDs and the list filters (status, pre-order, payment, method, type, source, representative, support owner, date, search) with a 600-order cap, but the toolbar button is commented out in `include/buttons.blade.php` and `order/index.blade.php`, so staff have no entry point | Restore one bulk-print entry using selected rows or current filters; add an urgent filter; do not split mixed orders by item |
| Stage capabilities | Active `updateOrderStatus` limits roles 13 (Package Department) and 14 (Packager) to Confirmed -> Packaging and Packaging -> On The Way; Completed needs `marked_as_delivered`; reference permissions include Invoice View, Package Management, marked as delivered, packer_pack | HasAccess gates URIs only. Order View/Update/Delete, Support Assignment and Support Notes exist; no packaging, urgent, print or completion capability. OrderService already blocks On The Way -> Pending/Confirmed/Call Not Picked | Map to permission capabilities (no role IDs); enforce allowed transitions in OrderService |
| History | `packageRecord` / `supportRecord` free text; Package Activity page | `order_logs` with actor, reason and before/after snapshots plus the order timeline (2026-12-26) | Reuse `order_logs`; no new history table |

**User decisions (2026-12-26):** urgent mark/clear and all stage moves are granted through permissions to any user (admin or general staff, mainly call-centre staff); no role IDs. Recommendations 1, 2, 4, 5 and 7 below were accepted. Open points were implemented with their defaults: badge + filter without urgent-first sorting, and a separate Mark Completed permission. Recorded in TRSP_MODULE_DECISIONS.md.

**Decisions needed before implementation (original list):**

1. Packaging steps: (a) Confirmed -> Packaging -> On The Way only (matches how the old system was used after 2022), or (b) also a Packed sub-state with packed by/at before On The Way.
2. Packager assignment: keep (recommended, used until 2025), and who may assign.
3. Urgent: who may mark and clear it; whether urgent orders sort first in Confirmed/Packaging lists.
4. Print tracking: record on single and bulk prints (recommended; the old system tracked single prints only), keep first print plus print count and latest print instead of the old single reprint slot.
5. Bulk print: one entry with filters (status, urgent, pre-order) and selected rows (recommended), or the old four fixed variants. Mixed pre-order orders: print whole (recommended) or split by item.
6. Stage capabilities: which permission allows Confirmed -> Packaging and Packaging -> On The Way, and whether Completed needs its own permission.
7. Packer weight/salary: defer with reports (recommended).

**Proposed implementation slice (historical; implemented 2026-12-26, see the section above):**

1. All Orders: Packaging shortcut; selected-order bulk "Move to Packaging" and "Move to On The Way" through OrderService (existing locks, audit, reasons and stock rules).
2. Packager selector on order detail and list bulk action, stored in `packager_id`, eligible staff by permission, audited; packager filter.
3. Urgent flag set/clear with permission and audit; badge in the six lists; urgent filter carried to bulk invoice.
4. Restore the bulk-print toolbar entry; record print tracking for single and bulk prints; show "Printed by / at" on the invoice icon.
5. New permission catalogue entries (for example Packaging Actions, Urgent Flag, Mark Completed) without automatic grants; transition rules in OrderService.
6. Schema (only when implementing): urgent flag and print tracking columns on `orders`; keep existing packaging columns (decide whether `packaged_by` becomes a user id).

Deferred: packer weight/salary and packaging reports, courier/Pathao package lists, PDF zip batches, SMS side effects.

Evidence: reference [routes](../../../refarence/trsp/core/routes/admin.php) (packed, packer-details, invoice_bulk_print*, update_packaging_data_update, packaging_to_ontheway, orders_for_packaging, update_order_packager(_new), urgent-order, printcheck) and [OrderController](../../../refarence/trsp/core/app/Http/Controllers/OrderController.php) methods for_packaging, orders_for_packaging_by_ajax, packaging_orders_filter_search, updatePackagingData, packaging_to_ontheway, update_order_packager(_new), urgentOrder, invoice_bulk_print*, packagerPacked/Details/DetailsAjax/PackedStore, updateOrderStatus; CommonController::printcheck; InvoiceController::createBatch; views orders/index, callconfirm_bulk, details_view. Current: [OrderController::bulkInvoice](../../../core/app/Http/Controllers/backend/OrderController.php), [buttons partial](../../../core/resources/views/backend/include/buttons.blade.php), [Order](../../../core/app/Models/Order.php), [OrderService](../../../core/app/Services/OrderService.php).

### Role inheritance and first Order support slice implemented - 2026-12-26

- User approved common role permissions plus additive user extras. HasAccess and can_view now resolve the same live role + extra permission IDs. A role change applies on subsequent staff requests; explicit extras remain across role changes, including an explicitly saved extra that also belongs to the role. Super-admin behavior stays unchanged. User permission modal labels inherited grants and edits extras separately; user profile edits preserve extras.
- Applied scoped migration `2026_12_26_100000` locally. users.extra_permissions separates extras once from legacy copies using stored IDs minus the current role template. Original user_permission snapshots remain intact at migration; they are compatibility snapshots, not the authorization source after separation. Historical intent for a manual grant overlapping a role grant cannot be reconstructed; administrators can now save such extras explicitly. No role definitions were rewritten.
- orders.support_user_id is nullable, indexed and linked to users with restricted physical deletion. Active admin users with configured order-list/status access are eligible; no copied old role IDs. Existing inactive/deleted assignees remain visible historically. Assignment/reassignment/clear locks the selected orders and audits changes, with repeated assignments as no-ops. Status actors never replace the assignee.
- All Orders adds Pending/Call Not Picked/Hold/Confirmed shortcuts, staff and assigned/unassigned filters, and bulk assignment. Six worklists display the owner; order detail provides assignment, confirmation/status and internal-note controls plus paginated actor/time/reason/history. Filtered bulk invoices carry the staff filters. Route authorization remains the visibility boundary; no own-only restriction was introduced.
- All six status dialogs share one script; row badges target their own order while the toolbar targets selected orders. Admin Cancel/Hold transitions require a nonblank reason. On The Way cannot regress to Pending/Confirmed/Call Not Picked. Confirmation optionally records an estimated date 1-10 days from today; a repeated confirmation does not keep advancing it. Existing OrderService stock/payment calculations remain in use.
- Per-event reasons/notes use nullable order_logs.reason and existing snapshots; old admin/customer notes and historical log JSON are preserved. Timeline output escapes text and only interprets status labels using the recorded scheme. Support Assignment and Support Notes are separate URI permission catalogue entries; no automatic grants for these new actions. Existing status-update permissions govern confirmation.
- Verification evidence is in WORK_LOG. Remaining: real concurrent browser sessions, chosen non-super staff rollout and full POS/provider regression. Next functional comparison is packaging/priority and its print/stage capabilities, followed by separately agreed returns/feedback work. New retry scheduling, feedback calling, provider side effects and automatic payment marking are outside this slice.

### Call Confirmation and Staff Assignment comparison — 2026-12-24

Comparison only, assigned before implementation. Active methods were identified with PHP tokenization (excluding comments), then matched to registered reference routes, forms, relations/helpers and read-only local MySQL schema/permission inspection. Unrouted _OLD/BK copies are not the baseline. No application/schema/data/grant changes or new runtime tests; 109 tests / 775 assertions remains prior implementation evidence.

**Keep three concepts separate:** initial order confirmation, support staff ownership and later customer feedback calls. Representative attribution is independent of all three.

**2026-12-26 user clarification and live verification:** staff access follows the permissions configured by the administrator in the existing role/permission system. Do not request another own/all visibility policy or introduce an own-only restriction without a reference requirement or later user instruction. Support ownership identifies responsibility; it does not itself grant access. Inspected the supplied running old dashboard, Role Management / All Roles and Customer Care edit form without saving. Read-only queries against the reference `.env` database `royalsp_ecom` verified role 9 Customer Care, 12 Customer Support Elite, 13 Package Department and 14 Packager. Roles 9/12 have order-management/update/status/support capabilities; role 13 also has package_management. Role 14 has none of those relevant grants in this local snapshot, so a hardcoded stage branch alone must not be interpreted as effective access.

**Permission mechanism gap:** old IsAllowed/NavAllowed resolves the user's current role.permissions JSON IDs to named capabilities on each check, with a super-user bypass. Current HasAccess/can_view reads the user's stored user_permission IDs and checks URI groups; CoreController copies the role template during user create/update and offers direct user permissions. Its update_role action saves only the role, so editing a role does not itself synchronize existing users. Preserve current custom grants and do not silently synchronize or copy old numeric IDs. Before implementing order capabilities, account for this existing role-template versus effective-user-permission behavior and test actual non-super access. This verification changed no application, schema, business data or grants.

| Area | Verified old TRSP behavior | Current coverage / correction needed |
| --- | --- | --- |
| Confirmation | Pending 0, Confirmed Via Call 1, Call Not Picked 6, Hold 7; confirmed/not-picked and bulk queues. Confirmation sets confirm_at, optionally estimate_date using UI choices 1–10 days | Same stages and confirm_at already work. Pending/generic filters exist; dedicated confirmation controls and estimate workflow do not. Missing pages are not missing status values |
| Support owner | assign_to links to User; selector uses old roles 9/12. Assignment logs an event. Every ordinary status update also replaces assign_to with the acting operator | No support-owner field/relation/action/filter. ordered_by/updated_by are actors, not assignees. Keep owner separate from the operator rather than copying this overwrite |
| Notes/reasons | Cancelled/Hold requires our_note; supportRecord records reason/status text. Separate note/our-note controls also exist | admin_note exists and is populated by spam conversion; customer_note is separate customer text. No generic reason form/requirement or support-note timeline. Preserve existing internal notes and record individual event reasons |
| History | CustomerSupport records order_id/user_id/details/timestamps; support history renders actor/text/time | order_logs already has actor/action/genuine before-after snapshots and status scheme. Reuse/extend it and expose a timeline; no current customer_supports table or support-history UI |
| Access/stages | Capability checks plus old roles 13/14 limited to 1->2 or 2->3. On The Way cannot revert to Pending/Confirmed/Call Not Picked in the inspected action. Completion needs marked_as_delivered | HasAccess gates URIs; OrderService validates/locks but has no per-action stage/edit or ownership policy. Existing Order View/Update permissions overlap courier writes. Current role IDs/names differ; map capabilities instead of copying IDs |
| Feedback calls | Separate Call Confirm Feedback screen uses confirmed status 1 and feedback_assign_to; delivery-feedback screen uses Completed 4. Outcomes: received/no_response/not_picked/switched_off/busy/wrong_number. Updates retain latest call_status, feedback actor/time and replace feedback owner with actor | No feedback fields/actions. This is separate scope from initial confirmation and from Book Reviews; do not add every feedback feature to the first confirmation slice |
| Retry/own-work rules | No structured attempt counter/next-call scheduler or own-assignee restriction was found in the inspected routed support/confirmation queries. Repeated text history is not a structured attempt ledger | Automated retries and own-only visibility require explicit policy; do not describe them as proven old behavior |

Reference quirks to adapt: status writes overwrite ownership; opening lists marks many orders read; the newer support list hardcodes category 26 in its no-search branch and differs from search filtering. Old Call Not Picked sends SMS; completion marks payment state and calls points/POS/SMS integrations. Current recorded-payment/stocks-ledger rules remain authoritative; provider work stays deferred.

**Proposed first slice, not implementation approval:**

1. Reuse current list/DataTable with Pending/Call Not Picked/Hold/Confirmed, assigned/unassigned filters. Use the same access scope for list/detail/actions/print; category/source/type restrictions must be explicit.
2. Add nullable ownership linked to eligible active admin/staff users; assign/reassign/unassign under transaction with history. Status changes retain the owner and separately audit the operator. Current Customer Support role can use configured capabilities; Representative/customer identities stay separate.
3. Add confirmation and reason/internal-note controls using OrderService and order_logs. Adopt mandatory Cancel/Hold reasons if agreed; retain spam/internal notes and expose readable history instead of another generic history table.
4. Use administrator-configured permissions for assignment and order actions, following the user's 2026-12-26 clarification. Map reference capabilities to current permission groups without hardcoded role IDs or an invented own-only rule. Stage-transition safeguards remain business validation, distinct from staff grants. Finalize the optional estimate and exact schema/permission definitions within the assigned implementation; this comparison authorizes no migration or grant changes.
5. Keep feedback calling, new retry scheduling, packaging/priority and provider actions separately scoped. Implementation must test forbidden actions/ownership, repeat/concurrent writes, audit and unchanged stock/payment behavior.

Local read-only evidence: roles include Super Admin, Basic Admin, Customer Support and Only Sales. orders has confirm_at, admin_note/customer_note, creator/updater and packaging fields. assign_to/feedback_assign_to/call_status/estimate_date/our_note/feedback actor/time/next_call_at are absent. order_logs exists; customer_supports, packaging_supports, order_call_attempts and order_assignments are absent. No staff grants changed.

Evidence: [reference routes](../../../refarence/trsp/core/routes/admin.php); [reference OrderController](../../../refarence/trsp/core/app/Http/Controllers/OrderController.php), methods pending/call_confirm/call_not_picked/for_callConfirm/for_feedback/updateAssignTo/updateAssignTo_new/updateOrderStatus/updateOrderStatus_new/update_feedback_call_status; [supportRecord](../../../refarence/trsp/core/app/Http/Helpers.php); CommonController::get_support_histories_by_order and orders/support_history. Current: [OrderService](../../../core/app/Services/OrderService.php), [Order](../../../core/app/Models/Order.php), [HasAccess](../../../core/app/Http/Middleware/HasAccess.php), order list/status views. This refines O-03/O-05/O-06/O-07 in the existing plan.

### Admin Order correctness foundation implemented — 2026-12-24

- OrderService now owns admin status changes, stock release/reactivation, single/bulk soft deletion, courier assignment, payment-status synchronization, manual transaction batches and manual payment deletion. Bulk status/delete operations lock selected orders in ID order and commit or roll back as a batch; unknown/missing IDs reject the entire operation.
- Repeating the same status leaves milestone timestamps, stock and audit counts unchanged. Only active sale movements are restored/soft-deleted on Hold/Cancel/delete; opening/adjustment movements remain. Product stock writes lock their products. Missing sold products fail the transaction for ledger review. POS edit now locks its order; its existing edit rules remain.
- Order::logAction captures raw attributes before the first save and final attributes after all saves, excluding loaded relations. New records use the reference status scheme; historical JSON remains untouched. Nullable actors support existing guest callback callers.
- Existing soft-delete behavior is preserved: items, sale rows and payments become inactive with the order, while physical rows/history remain. Repeated deletion restores no extra stock. This is not a refund and does not settle the paid-order archive/delete policy.
- Manual Transactions batches use an order/operator-bound UUID and a nullable unique order_logs.request_key. Payments, recalculated payment status and keyed audit commit together; retries do not duplicate or resurrect a deleted payment. Drafts clear after successful commit and remain after a failure. No new batch/history table was added.
- Transaction-page drafts carry an order/token context through shared payment add/remove endpoints. Expired/wrong-screen drafts reject writes. Existing saved POS payment rows are not accepted as new manual payments. Server-side due/amount/method checks run under the order lock; explicit confirmed overpayment is retained.
- Manual payment removal locks the order/payment, recalculates and audits atomically, and is repeat-safe. Gateway payment_id rows cannot be removed as manual payments; the UI shows a gateway label instead. Existing providers are not called. Transaction-page payment/method/user relations are eager-loaded.
- Payment-status and courier actions now use POST on the same URI/permission; all six list callers and error messages are updated. Existing row/bulk delete routes retain the project's global delete-handler pattern. Reload already-open order/transaction screens.
- Migration 2026_12_24_130000 is applied locally; all seven existing business-table fingerprints stayed unchanged. Both PHP versions passed 98 tests / 709 assertions; 14 new correctness tests contribute 86 assertions. Local MySQL rollback covered stock, payments/retries/removal, audit and soft deletion without retained rows. Seven pages rendered and 35 inline scripts passed Node syntax checks.
- Remaining: agree staff capabilities/allowed transitions and edit stages, operational/payment Hold distinction, Return/refund and paid-order archive policies. Call/packaging/support workflows and visible history are later scope. Full POS edit payment-list reconciliation, POS create request replay and concurrent browser/provider callback scenarios are not covered by the manual Transactions replay key and still need dedicated review/QA. Provider integrations remain deferred. Representative was subsequently implemented in section 9.

### Status alignment implemented — 2026-12-24

User-authorized canonical IDs now match old TRSP: **0 Pending, 1 Confirmed Via Call, 2 Packaging, 3 On The Way, 4 Completed, 5 Cancelled, 6 Call Not Picked, 7 Hold**. Existing Return remains an extension at **8**.

- Scoped migration `2026_12_24_120000` is applied locally. A single transactional CASE remapped all 34 orders, including deleted rows, by meaning: legacy 1->0, 2->1, 3->2, 4->3, 5->5, 6->8, 7->4, 8->7. A private pre-alignment JSON snapshot retains original status rows/order references. No stock/payment/total rewrite is part of the migration.
- Active order intake, cancellation/reactivation, existing gateway/courier callbacks, SMS/spam queries, dashboards/reports, badges and both tracking screens use shared OrderStatus constants. Provider calls were not exercised. Report inclusion policies were retained; this is not final report reconciliation.
- Pending zero survives scalar/array order filters and bulk-invoice filtering. MySQL canonical inserts temporarily use NO_AUTO_VALUE_ON_ZERO and restore the session mode. Unknown master/order references fail closed; aligned reruns do not remap again. Seeding refuses to remap an existing legacy database.
- Admin status writes use the same protected URI via POST with CSRF and a status-scheme marker; old GET pages cannot submit stale numeric meanings. Reload already-open order lists. Status ID/name/active state is a fixed read-only master; legacy mutation endpoints reject changes.
- Generic status updates lock each order, set confirmation/completion timestamps, and release stock on Cancelled/Hold. Reactivation deducts once through saved items. Call Not Picked keeps the existing active-order stock policy; no automatic refund/Return processing was added.
- Existing order-log JSON stays unchanged with status_scheme=legacy_current_v1; new logAction records trsp_reference_v1. The pre-existing incorrect before/after snapshot capture is still O-06 work.
- Both PHP 8.3.28 and 8.4.15 passed 84 tests / 623 assertions; 9 alignment tests cover 79 assertions. Local MySQL rollback, snapshot comparison and SQL-alternative temporary-table checks passed. Browser/staff-role/populated order QA remains open.
- At the status-alignment milestone O-01/O-02/O-03 were partially addressed: stage IDs, Call Not Picked value, POST/locking, completion/confirmation timestamp paths and generic Hold release. The subsequent admin correctness checkpoint above covers batch delete/audit/manual payment foundations. Remaining transition/role/call policies stay open; Representative implementation is recorded in section 9.

### Old/current workflow comparison — 2026-12-24

**Historical pre-implementation baseline:** the table and gap findings below describe the state before the authorized alignment above. Numeric current IDs in this historical comparison are not the active mapping.

Comparison only, requested by the user before implementation. Inspected active routes/methods, intake/status/stock/payment/return paths, models, schemas and operational views. PHP tokenization distinguished active reference methods from commented legacy copies. A read-only local MySQL inspection confirmed current status labels, order/shipping columns and available history tables. No application code, business data, schema or integration was changed; no new test run is claimed. The last full suite remains the 2026-12-23 result: 75 tests / 544 assertions.

**Status mapping — match meaning, never copy numeric IDs**

| Workflow meaning | Old TRSP orders.status | Current order_status_id | Assessment |
| --- | --- | --- | --- |
| Pending | 0 | 1 | Existing equivalent |
| Confirmed via call | 1 | 2 — Confirmed | Base status/confirm_at exists; call operations incomplete |
| Packaging | 2 | 3 — Packing | Base status and packaging columns exist; operational actions incomplete |
| On the way | 3 | 4 | Existing equivalent; courier automation remains deferred |
| Completed | 4 | 7 | Existing equivalent; generic status update does not set completed_at |
| Cancelled | 5 | 5 | Same number by coincidence; retain ledger/payment rules |
| Call Not Picked | 6 | No dedicated equivalent | Missing call outcome/queue; current 6 must not be reused |
| Hold | 7 | 8 | Existing label also serves unpaid gateway orders; distinguish payment hold from operational hold |
| Return | No equivalent in the reference primary 0–7 status map | 6 | Current extra; keep it and define its relationship with returns/refunds |

Reference operational order: temporary checkout -> submitted Pending -> Call Confirmed -> Packaging -> On the way -> Completed, with Call Not Picked/Hold/Cancelled branches. Current labels represent most of this chain but the generic action does not enforce an allowed transition graph. Normal website/direct/manual intake starts Pending; current bKash intake starts Hold until payment progression. A separate cancelled/returned financial flow must remain explicit.

**Already present — reuse these**

- Registered/guest website checkout, inline direct orders and manual/POS creation use shared order services; customer/shipping snapshots, saved items, bundle/preorder handling, discounts/coupons and server shipping already exist.
- Website/POS source assignment and the source master/list filter exist. App/other channel integration is not implied by master rows.
- COD spam quarantine/conversion already exists separately from normal orders. Reference is_temp checkout/payment records are not equivalent to spam.
- Transactions, payment-status recalculation, shipping edits, generic status changes, single/bulk invoice endpoints/templates, order logs and a separate sales-return/refund module exist.
- All Orders can filter by core status; Pending/Paid/Unpaid/Hold/Pre-order lists exist. Absence of a separate Confirmed/Packing page does not mean those status values are absent.

**Gap register**

| ID / priority | Reference behavior or current correctness finding | Current coverage / gap | Proposed direction, subject to implementation approval |
| --- | --- | --- | --- |
| O-01 / P1 | Valid stage changes, operational role restrictions and completion milestones | Current status action accepts status_id/encoded IDs without a validated status enum/transition policy, runs as GET and has no row lock or reason requirement. confirm_at is set on 2; completed_at is not set on 7 in that action. Courier assignment separately promotes Pending to Confirmed without this confirmation timestamp path. General edit uses the POS editor without a visible completed/shipped-stage edit policy | Define transitions, allowed edit stages, role capabilities and reason/timestamp rules using current IDs; centralize all local status writers and use a protected write request |
| O-02 / P1 | Stock must follow each accepted transition exactly once | Active -> Hold (8) has no stock-release branch, despite service policy that Hold holds no stock. Cancel/reactivate logic exists; status 6 does not invoke return processing. Single/bulk deletion does not wrap stock adjustment plus order/items/payment soft deletion in one enclosing transaction; bulk is per-item | Resolve operational Hold vs payment Hold policy first; reuse stocks ledger in one transactional, locked transition/delete flow with repeat/concurrency tests |
| O-03 / P2 | Call-confirm queue, unanswered calls, retry/outcome and notes | Confirmed status and confirm_at exist; no current Call Not Picked state/outcome, call-attempt history, retry scheduling or dedicated call-processing workflow was found | Prefer call outcomes/attempts alongside the current lifecycle, or approve a new nonconflicting status ID; do not map old 6 onto current Return |
| O-04 / P2 | Packager assignment, waiting/packed states, packed_by/at, packaging history and selected batch handoff | Live orders already has packager_id, packaged_status, packaged_by, packaged_at; no working current assignment/packed action/history path was found. Packing label/packing_charge is not the reference packaging workflow | Build the actions/queue around existing fields; decide packed vs dispatched semantics. Actual parcel weight/packer details need scope confirmation; courier API stays later |
| O-05 / P2 | Assigned support/confirmation staff and role-specific queues | ordered_by and updated_by record actors, not work ownership. Live orders lacks assign_to and feedback_assign_to; HasAccess gates routes but not per-role stage transitions | Agree responsibilities/capabilities and own-work queues; map capabilities instead of copying old role IDs |
| O-06 / P1–P2 | Customer/internal notes, cancellation/Hold reason and readable operational history | customer_note is captured at intake and admin_note column exists; reviewed order detail/editor has no equivalent internal note/support timeline flow. Order::logAction writes both previous_attributes and updated_attributes from the same current snapshot | Correct audit snapshots first, then reuse/extend order_logs for operator/action/reason history and expose notes; avoid creating another history store before evaluating reuse |
| O-07 / P2 | Urgent orders, estimated dispatch/delivery, delayed/Hold follow-up and stage worklists | Pre-order support exists; urgent/estimate_date/follow-up fields/actions are absent in the inspected current schema/app. Basic status filters exist; default 30-day list windows and search/date behavior need operational review for old outstanding work | Add only approved priority/ETA/follow-up rules and filtered queues, not copies of every legacy list page |
| O-08 / P2 | Staff batch printing and stage/urgent/preorder print selections | Single/bulk invoice code exists. Bulk toolbar entries in the reviewed order/global header are commented; shared bulk-invoice parameters and controller do not propagate/apply order_source_id. Reference stage-specific print variants have no matching workflow | Confirm print entry points; use one shared selection/filter definition for the order list and invoice output, including source. Add operational packing print fields only if needed |
| O-09 / P1 | Payment records remain authoritative and batch saves must be consistent | Current manual Paid/Unpaid/Partial action correctly checks recorded payments. transactionsStore saves a session batch then refreshes status without an enclosing transaction/row lock or replay key. Order soft deletion also soft-deletes payment rows | Preserve existing validation/overpayment rules; make batch save/recalculation atomic and repeat-safe. Decide paid-order archive/delete vs refund explicitly; deletion is not a refund. No gateway replacement/testing in this phase |
| O-10 / P1 decision + later implementation | Reference return intake requires original order_number, reason/date/note; returned goods and refunds must refer to the same items | Generic Return (6) changes status only. Separate ReturnProduct/ReturnController stores its own items, stock and refunds without the reviewed create path linking an original order number; no bridge from the order status action was found | Decide return requested vs physically received, original order/item linkage, partial returns and refund status. Prevent double stock restoration; do not assume a status change is a completed return/refund |
| O-11 / Later decision | Reference support/fraud flags, post-delivery calls, feedback owner/outcome/review | No matching order-level feedback/support assignment/action flow was found. Existing product Book Reviews and COD spam screening cover different purposes | Confirm which post-sale support features to carry over after the core processing flow; SMS provider and courier-dependent behavior stay deferred |
| O-12 / Decision | Reference temporary checkout/payment orders | Current gateway Hold and COD spam queue exist, but no is_temp stage. The reference temporary stage is payment/checkout progression, not a spam label | Decide abandoned/incomplete-payment visibility and cleanup policy; preserve the separate spam workflow and avoid adding is_temp just to copy old naming |
| O-13 / Decision | Reference customer_type/exam_year order intake and a separate gift checkout | These order snapshots and gift checkout were found in reference intake; no matching current order-level fields/gift checkout path was found. Current customer type, product exam_year, recipient shipping and promotional free gifts are not identical features | Confirm business need before adding fields/forms. Existing intake and promotional gifts remain; gift checkout and academic/customer snapshots are optional carryover scope |
| O-14 / P2 | Reference Representative master and representative-linked orders | No current Representative table/model/CRUD or order linkage; omitted from the first comparison | Compare and implement basic name/phone/address master plus controlled order selector/link/filter when assigned; reporting remains deferred (section 9) |

**Implementation order proposed for discussion**

1. Approve the semantic status/call/Hold/Return policy and staff capabilities. Retain current IDs and confirmed manual stock/payment rules.
2. Correct O-01/O-02/O-06 audit foundation/O-09 first, with transition, stock, deletion and payment regression tests. Preserve earlier populated-order fixes rather than replacing OrderService.
3. Add the call/assignment/packaging/priority flows (O-03/O-04/O-05/O-07), then operational history/print/filter parity (remaining O-06/O-08).
4. Implement order-linked returns/refunds only after O-10 policy is agreed. Decide O-11/O-12/O-13 separately. The user chooses each implementation task and worker.

**Schema and integration boundaries**

- Read-only local inspection verified the eight current status IDs above and existing package/note/timestamp/source/shipping columns. order_logs exists; customer_supports/customer_support/package_logs/order_call_attempts were absent.
- Reuse existing columns first. Call outcomes/assignment/priority/ETA/history additions are schema candidates, not approved migrations; inspect the target database again at implementation time.
- Do not copy old completion marking payment paid without a payment record, its RoyalPosOrderCreate side effect, all-orders packaging_to_ontheway batch action, numeric payment/role IDs or commented legacy actions. External POS synchronization is outside confirmed scope.
- Courier-delivered -> Paid without a transaction remains the previously recorded deferred integration issue. Gateway/courier provider work, additional reports/incentives, frontend redesign and the mobile API are not approved by this comparison.

**Evidence anchors**

- Current: [status action and stock adjustment](../../../core/app/Http/Controllers/backend/OrderController.php), methods updateOrderStatus/adjustStockForCancelledOrder/destroy/destroyAll; [saved-order stock policy and edit](../../../core/app/Services/OrderService.php), saveStockForOrder/saveStockInfo/orderUpdate.
- Current: [audit model](../../../core/app/Models/Order.php), logAction/logs; [status labels](../../../core/app/Helpers/helper.php), generateOrderStatusBadge; OrderStatusesTableSeeder agrees with read-only live labels.
- Current: [order controller](../../../core/app/Http/Controllers/backend/OrderController.php), transactionsStore/bulkInvoice; backend/include/scripts.blade.php bulk-invoice handler and backend/modules/order/show_details.blade.php.
- Reference, local only: OrderController::updateOrderStatus (active implementation around line 12359), updatePackagingData, updateAssignTo/updateFeedbackAssignTo, packagerPackedStore, urgentOrder and feedback actions; CheckoutController::store/gift_store; ReturnOrder controller family. Read the active methods, not commented alternate copies.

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

Status: Implemented — 2026-12-24; browser/staff-role QA pending

Verified reference: Representative(name, phone, address) CRUD; optional manual order selection in POS shipping_section, create assignment in PosController and edit assignment in OrderController. Customer/shipping identity remains separate. Representative-vs-online report classification is based on representative_id being non-null/null, independent of the normal order lifecycle.

Current implementation:

- Current-style DataTable CRUD, create/edit form, active toggle, search/pagination/export counts, escaped output, audit actors and soft deletion. Phone is indexed but not unique; the reference establishes no unique-phone rule.
- Optional searchable Select2 field on manual order create/edit. Minimal active options are preloaded through existing order controllers, so order staff do not need a separate master-search route. Existing inactive selection remains visible/preservable; new inactive/deleted assignments fail validation. Omitted edit fields preserve attribution, an explicitly empty field clears it, and the ordinary order audit records the change.
- Manual create/edit layout: Representative (Optional) and Sale Date share the first form row in equal desktop columns and stack on mobile. The selector uses the Select Representative placeholder; each control appears once inside the original form, with saved edit dates retained.
- orders.representative_id is nullable/indexed with a restrictive FK. Migration 2026_12_24_140000 is applied locally. All 34 historical orders remain unassigned; no old reference data/orders were imported. No duplicate shipping representative_id was added because current orders is the canonical attribution owner.
- Representative is separate from customer accounts, support/confirmation/packager staff and order source/type. Attribution changes no shipping address, stock/payment policy or invoice amounts. Public checkout/direct intake ignores client-supplied attribution.
- All six order worklists display the assigned name without adding a mismatched table column; the detail page shows name/phone. All Orders has specific Representative and With/Without Representative filters, initial shortcut preload and reset. Representative-list Orders shortcuts reuse that list and its normal date filters. Assignment is not labelled “Online” because unassigned manual orders are also possible.
- Shared filter scope keeps invoice output consistent with attribution/source filters. Explicitly selected order IDs retain priority over filters. Existing unrelated invoice/source policy is preserved apart from carrying the already-selected source filter.
- Any linked order, including a soft-deleted order, blocks Representative deletion. Bulk deletion rejects the entire selection if any selected record is used/missing. Assignment/deletion lock the master row; FK additionally protects physical references. Deactivate a used Representative rather than deleting it.
- Nine routes are under existing auth/admin/HasAccess. Four View/Create/Edit/Delete permission catalogue options are available under Representatives in the existing user-permission screen. No existing grants were changed. Super admin works immediately; staff master access is assigned explicitly through that screen. Editing attribution uses existing manual-order permissions.
- PHP 8.3.28/8.4.15 each passed 109 tests / 775 assertions. Representative suite: 11 tests / 66 assertions, including CRUD, history/delete guards, manual create/edit with unchanged stock/payment, inactive preservation/clear, filter/invoice/source parity, public intake rejection, migration rerun and permission boundaries. Local MySQL rollback and seven page/35 inline-script checks passed.

Remaining: browser/staff-role QA for CRUD, selectors, Orders shortcut/reset and invoice selection; actual concurrent assignment/delete QA. Representative and item-wise reports remain deferred to the reporting phase. Area/commission/targets, login accounts and relationships to Specimen/information collection are not assumed.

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

Status: In Progress (implementation and automated/MySQL verification complete; browser/permission QA pending)

Confirmed implemented requirements - 2026-12-23:

- Product-linked customer rating/comment submissions start pending. Admins can publish, hide, edit and soft-delete them.
- Published, nondeleted records determine public review lists/counts/ratings and homepage/API visibility.
- Existing general testimonials remain supported with optional product/rating. Legacy publication and long comments are preserved.
- Customer ratings are 1–5; products must be active and only one active submission per customer/product is allowed.
- Existing admin routes are repaired and legacy API mutation/edit routes require Sanctum/admin/HasAccess.
- See [schema, checks and remaining QA](TRSP_MODULE_REQUIREMENTS.md#book-management).

Open decisions:

- Blog/content/portfolio review scope remains unconfirmed and is not added by this correction.
