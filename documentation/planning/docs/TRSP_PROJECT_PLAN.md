# TRSP Ecommerce Project Plan

## Current checkpoint

2026-12-26 reconciliation after UI/packaging work: see [current Order logic coverage and gaps](TRSP_MODULE_REQUIREMENTS.md#current-order-logic-reconciliation---2026-12-26). Status/support/role extras, packager/urgent/print and table corrections are implemented. Ready next: scoped date/filter/detail/data-output corrections, then lifecycle/paid-edit/Hold review, order-linked Return/refund and separate feedback work. Packed sub-state remains intentionally omitted. This checkpoint supersedes older "next packaging comparison" text below; no new implementation or worker is assigned. The user must be notified before browser automation; this comparison used files only.

Validation for the current support slice: PHP 8.3.28 and 8.4.15 each passed 120 tests / 839 assertions; local MySQL rollback, seven populated page renders, 35 script syntax checks and read-only browser controls/layout checks passed. Configure the new action permissions for the intended staff, then verify actual non-super and concurrent browser flows.

2026-12-26 implementation: role common permissions now inherit live with additive user extras. The first Order support slice is implemented: assign/reassign/clear, shared confirmation/reason controls, optional estimated date, staff filters and visible audit/notes. Scoped migration is applied locally; historical records and payment/stock values are preserved. See [implemented behavior](TRSP_MODULE_REQUIREMENTS.md#role-inheritance-and-first-order-support-slice-implemented---2026-12-26). Next comparison: packaging/priority, print/stage permissions, then separately scoped returns/feedback. The older comparison notes below are historical; no future worker is automatically assigned.

2026-12-26 clarification: staff access is controlled by administrator-configured role/permissions; no separate own-only policy is required. Live old role screens and its configured local database were inspected read-only. Current permissions are copied role templates plus per-user grants, unlike old live role lookup; role edits do not automatically synchronize existing staff. See the comparison below for this implementation consideration. No code, schema or grants changed.

2026-12-24 comparison checkpoint: Call Confirmation/Staff Assignment matching is complete; see [behavior and proposed slice](TRSP_MODULE_REQUIREMENTS.md#call-confirmation-and-staff-assignment-comparison--2026-12-24). Initial confirmation and support ownership differ from later feedback calls. Existing status/audit/stock/payment foundations are reusable; ownership, reasons, timeline and action/visibility policy need agreed adaptation. This comparison changed no application/schema/data/grants and ran no new tests. The user chooses implementation scope/worker.

2026-12-24: Representative CRUD and optional manual-order attribution are implemented after reference comparison. Active/inactive selection, safe history-preserving deletion, six worklist/detail display, All Orders attribution filters/shortcuts and invoice-filter propagation use current project patterns. The scoped migration adds the master/order FK and four permission catalogue options; all 34 previous orders and existing user grants remain unchanged. See [Representative requirements](TRSP_MODULE_REQUIREMENTS.md#9-representative-module).

PHP 8.3.28 and 8.4.15 each passed 109 tests / 775 assertions, including earlier catalog/status/Order correctness work. Local MySQL rollback checks, seven page renders and 35 inline-script checks passed. Browser/staff-role/full POS and actual concurrency/provider QA remain open. Staff Representative management access can now be assigned through the existing user-permission screen.

Next: review the Representative flow in the panel and agree the next Order operational policies/work sequence. No next task/worker is automatically assigned. Representative/item-wise reports, additional reports, provider work, frontend redesign and mobile API remain later; area/commission/targets are undecided.

## Main documentation

| Need | Main file |
| --- | --- |
| Overall scope and current status | This PROJECT_PLAN |
| Work order / QA checkpoint | [ROADMAP](TRSP_ROADMAP.md) |
| Confirmed behavior, reference comparisons and gaps | [MODULE_REQUIREMENTS](TRSP_MODULE_REQUIREMENTS.md) |
| Dated implementation and test evidence | [WORK_LOG](../TRSP_WORK_LOG.md) |
| Ready tasks and user-selected assignments | [TEAM_TASKS](../TRSP_TEAM_TASKS.md) |

Follow [CODING_RULES](../TRSP_CODING_RULES.md). Existing database/upgrade/reference planning documents remain supporting material, consulted when relevant. Keep routine corrections in these main files instead of adding standalone notes. Update the daily summary only at day end when requested.

## Confirmed delivery approach - 2026-12-23

Old TRSP functionality in refarence/trsp is the baseline for feature matching. Implement confirmed behavior with the current project's architecture and coding conventions, improving maintainability, query efficiency and application responsiveness as each module is reviewed. Record each module's existing functionality, current coverage, gaps and agreed exclusions.

The approved Book Management and catalog-master comparisons are implemented. Complete the remaining QA checklist, then the user will choose the next module and task assignment. Best Selling and additional reports remain later work.

Frontend functionality will be reconciled with old TRSP in a later phase using a new design. A future ecommerce API must support a mobile app through reusable business services. Keep the API and frontend implementation priorities available for the next planning checkpoint.

Project: TRSP - The Royal Scientific Publication  
Purpose: Adapt the existing legacy Laravel ecommerce/admin panel into a publication-focused ecommerce system.

Confirmed scope (2026-12-21): ecommerce administration, with manual stock entry recorded in `stocks` and stock deductions from manual/ecommerce sales. Purchase is to stay hidden; procurement and standalone warehouse inventory are outside the active scope. A separate POS stock-sync integration is not confirmed. `refarence/trsp/` is an ignored, local-only Book Management field/flow reference. The initial product stock/ledger implementation is completed with automated and local MySQL verification as of 2026-12-22. Browser and populated-order regression QA are the next catalog checks.

Runtime baseline (2026-12-17): Laravel 13, PHP >= 8.3. The installed dependency set is verified on PHP 8.3.28 and 8.4.15. See [upgrade verification](TRSP_LARAVEL_13_UPGRADE.md) for scope and remaining business QA.

This document is the living project plan. It is not final. Update it whenever module decisions, feature requirements, or business rules change.

## Historical Checkpoint - 2026-12-19

Laravel 13 compatibility is implemented and login/warning resolution is user-confirmed. Product taxonomy/class-subject wiring, edition CRUD/linking, Website/POS source IDs, inline direct orders, spam Phase 1 and shared weight-based shipping are implemented with different levels of verification. Full post-upgrade MySQL order-flow QA remains the current focus; POS order-edit shipping remains legacy behavior.

Use [requirements](TRSP_MODULE_REQUIREMENTS.md) for confirmed behavior, [roadmap](TRSP_ROADMAP.md) for the resume checklist and [work log](../TRSP_WORK_LOG.md) for dated evidence. Historical automated results are not a claim that today's manual QA is complete.

## Planning Principle

- Keep all project decisions inside `documentation/planning/`.
- Keep code implementation inside `core/` and related asset folders.
- Before building a broad feature, update the relevant planning document first.
- Treat every module as `Draft` until the user confirms its final behavior.
- Treat the plan as a living system. Module requirements can change during development.
- Because the existing panel is already being used, do not remove working modules until the user confirms the decision.
- If a module changes, review dependent modules and update related docs before implementation.

## Planning File Roles

| File | Purpose |
| --- | --- |
| `documentation/planning/docs/TRSP_PROJECT_PLAN.md` | Big-picture project direction and current module list |
| `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md` | Detailed requirement notes for each module |
| `documentation/planning/docs/TRSP_ROADMAP.md` | Practical implementation order |
| `documentation/planning/docs/TRSP_DEPENDENCY_MAP.md` | Which modules affect each other |
| `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md` | Snapshot of modules/features already present in the panel |
| `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md` | Master list of reusable, adjustable, and new database tables |
| `documentation/planning/TRSP_MODULE_DECISIONS.md` | Keep/modify/remove/later decision board for existing and planned modules |
| `documentation/planning/TRSP_FEATURE_BACKLOG.md` | Feature-level queue and priority list |
| `documentation/planning/TRSP_WORK_LOG.md` | History of decisions and completed planning/development steps |

## Current Project Direction

TRSP will be an ecommerce platform for scientific publications. The system should support publication-focused product management, multiple order sources, product landing pages with direct ordering, linked book editions, reports, blog/content, POS, courier handling, representative/specimen flows, dynamic student information collection, quiz and quiz categories, portfolio management, review management, career management, legal content pages, cover-answer QR flow, and website settings.

The project is not starting from zero. Some ecommerce/admin modules already exist in the panel and should be tracked as reusable or modifiable assets before broad rebuilding starts.

## Current Module Snapshot

| No. | Module | Current Status | Codebase Signal | Notes |
| --- | --- | --- | --- | --- |
| 1 | Product Management | In Progress | Taxonomy/class-subject wiring implemented | Real-data product QA, remaining filters and publication metadata decisions pending |
| 2 | Order Management | In Progress | Website/POS source IDs and source filtering implemented | Six source names confirmed; external intake and full order QA pending |
| 3 | Product Landing Page | In Progress | Inline direct ordering implemented | Reuses product detail and regular order flow without modifying the visitor's cart; full QA pending |
| 4 | Book Edition System | In Progress | CRUD, linking and newer-edition cards implemented | Cards user-confirmed; broader post-upgrade regression QA pending |
| 5 | Report Module | Draft | Exists partially | All required business reports |
| 6 | Blog Management | Draft | Exists partially | Content/news/article management |
| 7 | Order Spam Management | In Progress | Phase 1 user-reviewed | Website COD quarantine/review/conversion; post-upgrade QA and later enhancements remain |
| 8 | POS System | In Progress | Add Sale automatic shipping user-confirmed | Manual override/order-save QA pending; existing order-edit behavior remains legacy |
| 9 | Representative Module | Implemented; QA pending | CRUD, nullable manual-order attribution, list/detail/filter/invoice parity and permission catalogue | Browser/staff-role QA; reports/commission/area later |
| 10 | Specimen Module | Draft | Not confirmed | Specimen workflow to be defined |
| 11 | Daily Quiz Module | Draft | Not confirmed | Daily quiz feature with quiz categories |
| 12 | Information Collection / Data Bank Module | Draft | Not confirmed | Dynamic student information form with show/hide fields |
| 13 | Portfolio Management | Draft | Not confirmed | Portfolio content/module to be defined |
| 14 | Courier Management | Draft | Exists | Courier setup and order delivery relationship |
| 15 | Cover Answer System | Draft | Not confirmed | Cover question and QR to answer page |
| 16 | Website Setting | In Progress | Shared shipping settings implemented | Wider identity/contact/email/core-settings cleanup pending |
| 17 | Terms and Privacy Content Module | Draft | Partial | Footer legal content management |
| 18 | Career Management | Draft | Not confirmed | Career page and application management |
| 19 | Review List | Draft | Exists partially | Product/user reviews and moderation flow |

## Existing Panel Snapshot

Use `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md` before broad implementation work. As of 2026-08-25, the clearest already-existing areas are:

- User/customer management
- Roles and permissions
- Product, category, subcategory, subject
- Author and publisher management
- Orders and POS
- Courier, purchase, return, payment method, order status
- Review management
- Settings and menu management
- Home banners/home sections
- Frontend blog/legal page groundwork

These are not final `Keep` decisions by themselves. They are reusable signals so we can work module-by-module instead of rebuilding blindly.

## Database Planning Direction

Use `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md` before creating new TRSP tables. The current direction is:

- Keep and reuse working legacy tables where possible
- Update existing tables when the module requires it
- Add new tables early for confirmed TRSP scope so later module work moves faster
- Design new tables with cleaner relation, index, and foreign key discipline than the legacy baseline
- Treat some future-facing tables as provisional if business logic is still likely to move

## Business Decision Status

| Area | Decision Needed | Status |
| --- | --- | --- |
| Product taxonomy | Category -> Subcategory -> Child Category; class-subject and product mappings | Confirmed and implemented; broader filters/QA pending |
| Book editions | Separate products linked by group and forward sort order | Confirmed and implemented; cards user-verified |
| Order sources | Six master sources; normalized ID plus legacy source compatibility | Confirmed; Website/POS wiring implemented, external intake pending |
| Landing page order | Inline single-product order uses normal order flow and COD spam screening; visitor cart retained | Confirmed and implemented; full QA pending |
| Spam order | Website COD score >= 40 enters separate quarantine with review/conversion | Phase 1 user-reviewed; post-upgrade regression QA pending |
| POS | Shared order/stock storage; automatic Add Sale shipping with manual override | Implemented; manual override QA and paid-order edit review pending |
| Representative | Roles, commission, area, order/information collection responsibility | Pending |
| Specimen | Who requests specimen, approval process, delivery/order relation | Pending |
| Dynamic forms | Field types, validation rules, export/report needs | Pending |
| Reports | Required report list and filters | Pending |
| Courier | Shared weight-based delivery formula confirmed; booking/API/provider exceptions and reports remain open | Partly confirmed |
| Cover answer system | QR generation, answer page routing, and content ownership | Pending |
| Legal content | Whether terms/privacy use static pages or admin-managed content | Pending |
| Career | Application form fields, admin review flow, and storage | Pending |
| Reviews | Moderation rules, visibility, and relation to products/users | Pending |

## First Release Scope

The full launch scope is not yet confirmed. Implemented work and the resume checklist do not automatically approve every planned module for first release. Preserve the scope placeholders until a separate launch-scope decision is recorded.

- Must have:
- Should have:
- Later phase:
- Remove/hide:

## Agent Workflow

When Codex works on TRSP:

1. Read this project plan.
2. Check `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md` for module details.
3. Check `documentation/planning/docs/TRSP_ROADMAP.md` for order of implementation.
4. Check `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md` to see whether the module already exists in the panel.
5. Check `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md` for table reuse, updates, and new-table planning.
6. Check `documentation/planning/docs/TRSP_DEPENDENCY_MAP.md` for related modules.
7. Check `documentation/planning/TRSP_MODULE_DECISIONS.md` and `documentation/planning/TRSP_FEATURE_BACKLOG.md` for current decision/status.
8. If the request changes scope or affects dependent modules, update docs first and tell the user the impact.
9. Suggest the safer or cleaner path when a request may create future problems.
10. Implement the smallest confirmed scope.
11. Record important decisions in `documentation/planning/TRSP_WORK_LOG.md`.
