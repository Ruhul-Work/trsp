# TRSP Team Tasks

The user decides which work goes to Codex or Claude Code, whether to divide tasks, and whether one worker handles the whole sequence. This file keeps work ready and records status; it does not assign future work automatically.

## Current checkpoint

2026-12-26 comparison by Codex completed; claim released. Latest Order logic is reconciled against active old routes/methods and current user decisions in MODULE_REQUIREMENTS. Only TEAM_TASKS, MODULE_REQUIREMENTS, PROJECT_PLAN, ROADMAP and WORK_LOG changed. No browser, application/data/grant edits or new test run. Suggested next: scoped usability/filter/output corrections, then lifecycle/POS review, linked returns/refunds and separate feedback. No implementation or worker automatically assigned.

2026-12-26 Codex follow-up completed; claim released: increased All Orders table space by compacting filter spacing and moving Apply/Reset beside the last filters; reduced table toolbar/padding overhead and aligned Search left with Show/Results right on one line. Files: order/index.blade.php and partials/list-style.blade.php; existing docs updated. Blade compilation and desktop browser verification passed. No controller/data/permission changes or new tests.

2026-12-26 UI correction by Codex completed; claim released: removed duplicate Email columns from six lists, widened Order Info and added All Orders semantic action/status colors plus desktop fixed filters and independent table scrolling. Files: OrderController (email cells only), six list views and shared list-style partial; existing TEAM_TASKS/MODULE_REQUIREMENTS/WORK_LOG updated. Preserved Claude's completed packaging/urgent/print work. Six header/data/email checks, page/script checks, Blade/PHP lint and PHP 8.4 suite (127 tests / 904 assertions) passed; browser scrolling/layout verified. No reference/schema/retained-data/grant changes. Remaining view parity is documented; no next worker assigned.

2026-12-26 implementation by Codex completed: role inheritance plus additive user extras and the first Order support/confirmation slice. Affected files: User/Order/OrderLog models, HasAccess/helper, CoreController, OrderController/OrderService, user permission modal, order list/detail/status partials, admin routes, scoped migration/SQL, OrderSupportPermissionsTest and the existing stock/status regression fixture, plus main planning docs. Migration applied locally; no new action grants were assigned. Existing unrelated changes preserved. Verification is recorded in WORK_LOG; no next worker is assigned.

Earlier read-only checkpoint, before the implementation above: Codex verified the supplied old dashboard/role screens and configured database. The user confirmed administrator-configured permissions determine staff access; no new own-only rule is required. The observed role-copy gap led to the subsequently approved live inheritance/user-extra correction.

Historical comparison checkpoint: active reference routes/methods/views and local schema/roles/permissions were matched before the first slice above. Initial confirmation, support ownership and later feedback calls remain distinct. Gaps and separately scoped later work are recorded in MODULE_REQUIREMENTS.

Files released for explicit handoff: Representative model/service/controller/views, dated foundation migration/SQL and RepresentativeManagementTest; Order/OrderService, backend OrderController/PosController, create/edit selector partials, six-worklist display, All Orders filters, shared bulk-invoice script, sidebar/admin routes and main docs. Existing unrelated changes are preserved. Staff grants and reference integrations were not changed.

## Ready work, in suggested order

| Order | Task | Status / boundary |
| --- | --- | --- |
| 1 | Representative browser/staff QA | CRUD, active/inactive/link/delete guards, manual selectors, Orders filters/reset and invoice parity implemented; choose staff grants and verify in browser. |
| 2 | Staff/support rollout QA | First support slice implemented; choose common/extra grants for Support Assignment and Support Notes, verify non-super screens and real concurrent actions. No own-only restriction. |
| 3 | Packaging / urgent / print / stage permissions rollout QA | Implemented by Claude Code (2026-12-26); claim released. Choose which roles/users get Urgent Flag, Packaging Actions and Mark Completed (staff who move orders to Packaging/On The Way/Completed need them now), then browser/non-super staff QA. Live migration after backup. Then agreed order-linked returns and separate feedback work. |
| Parallel-ready | Browser/staff-role checks for completed catalog modules | Product/tag/preview forms, stock report, review moderation, edition navigation, taxonomy, Author/Publisher and Books shortcuts. No automatic assignment. |
| Later | Reference presentation/SEO flags and uniform taxonomy soft deletion | Scope decision pending; preserve current homepage configuration/schema. |
| Later | Best Selling/additional reports, gateway/courier, frontend redesign and mobile API | Deferred according to existing user decisions. |

## Completed implementation

| Work | Status |
| --- | --- |
| Packaging / urgent / print / stage permissions | Implemented/applied locally by Claude Code: urgent set/clear, packager assignment, print tracking, restored bulk print, stage permissions and three unassigned catalogue permissions. Files: OrderService, OrderController, Order model, admin routes, order index/detail/support/status-script views, shared bulk-invoice script, migration 2026_12_26_120000 + SQL, OrderPackagingUrgentPrintTest, one RepresentativeManagementTest fixture line. Grants and browser QA remain. |
| Live role inheritance / user extras | Implemented; common changes apply on staff requests, explicit extras survive role changes; legacy snapshots preserved. |
| First Order support / confirmation slice | Implemented/applied locally: ownership, call-stage shortcuts, staff filters, reason/estimate controls, notes/history and two unassigned action permissions. |
| Stock Report / manual refresh | Implemented; browser/order regression remains |
| Book Reviews / moderation and layout | Implemented; browser/role QA remains |
| Child Books through Edition Linking | Implemented; browser navigation QA remains |
| Tags / catalog fields and manual stock | Implemented; remaining form/order QA is recorded in requirements |
| Edition/Subject Books shortcuts | Implemented by Claude Code; existing tests retained |
| Category/Subcategory/Child Category corrections and Books shortcuts | Implemented; existing product mappings preserved |
| Author/Publisher comparison and corrections | Implemented by Codex; relations, safe images, protected deletion and Books shortcuts verified |
| Dashboard refresh | Implementation recorded by Claude Code; browser QA remains |
| Representative CRUD/order attribution | Implemented/applied locally; 11 tests / 66 assertions, local MySQL rollback and render/script checks passed. Browser/role/concurrency QA and reports remain. |
| Admin Order correctness foundation | Implemented: batch transactions/locks, stock/delete repeat safety, before/after audit, manual payment replay/draft guards. 14 new tests / 86 assertions; wider policies/QA remain. |
| Old/current Order workflow comparison | Initial O-01–O-13 plus omitted Representative O-14 recorded; historical evidence retained |
| Order status alignment | Implemented/applied: reference 0–7, Return 8, 34 orders verified, zero filters/consumers/stock release/audit scheme; further order policy/QA remains |
| Call Confirmation / Staff Assignment comparison | Initial comparison complete; the first support/confirmation slice is implemented above. Separate feedback calls and remaining policies are still open. |

## Working rules

- Notify the user before starting browser automation, as requested on 2026-12-26. This is a notification preference, not a new approval requirement. The current reconciliation uses files only.
- After the user's assignment, record the active worker and exact files before editing. Avoid simultaneous edits to shared routes/controllers, tests or planning files.
- Inspect the current diff and preserve other workers' changes. Prefer task-specific tests.
- Run PHP suites, Blade compilation and cache-changing commands serially in this shared Windows checkout.
- Record verification/remaining work when finishing. Implementation status does not imply visual/full business QA passed.
- This list is a coordination record, not a live worker monitor or automatic file lock.
- Keep detailed evidence in WORK_LOG and behavior/gaps in MODULE_REQUIREMENTS.
