# TRSP Ecommerce Project Plan

Project: TRSP - The Royal Scientific Publication  
Purpose: Adapt the existing legacy Laravel ecommerce/admin panel into a publication-focused ecommerce system.

Runtime baseline (2026-12-17): Laravel 13, PHP >= 8.3. The installed dependency set is verified on PHP 8.3.28 and 8.4.15. See [upgrade verification](TRSP_LARAVEL_13_UPGRADE.md) for scope and remaining business QA.

This document is the living project plan. It is not final. Update it whenever module decisions, feature requirements, or business rules change.

## Current Checkpoint - 2026-12-19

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
| 9 | Representative Module | Draft | Not confirmed | Representative workflow to be defined |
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
