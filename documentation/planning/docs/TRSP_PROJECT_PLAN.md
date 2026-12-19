# TRSP Ecommerce Project Plan

Project: TRSP - The Royal Scientific Publication  
Purpose: Adapt the existing legacy Laravel ecommerce/admin panel into a publication-focused ecommerce system.

Runtime baseline (2026-12-17): Laravel 13, PHP >= 8.3. The installed dependency set is verified on PHP 8.3.28 and 8.4.15. See [upgrade verification](TRSP_LARAVEL_13_UPGRADE.md) for scope and remaining business QA.

This document is the living project plan. It is not final. Update it whenever module decisions, feature requirements, or business rules change.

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
| `documentation/planning/TRSP_WORK_LOG.md` | History of decisions and completed documentation/planning/development steps |

## Current Project Direction

TRSP will be an ecommerce platform for scientific publications. The system should support publication-focused product management, multiple order sources, product landing pages with direct ordering, linked book editions, reports, blog/content, POS, courier handling, representative/specimen flows, dynamic student information collection, quiz and quiz categories, portfolio management, review management, career management, legal content pages, cover-answer QR flow, and website settings.

The project is not starting from zero. Some ecommerce/admin modules already exist in the panel and should be tracked as reusable or modifiable assets before broad rebuilding starts.

## Initial Module List

| No. | Module | Initial Status | Codebase Signal | Notes |
| --- | --- | --- | --- |
| 1 | Product Management | Draft | Exists partially | Category, subcategory, child category, class, subject, author, publisher, publication fields |
| 2 | Order Management | Draft | Exists partially | Orders can come from website, POS, Knowledge Drive website, Knowledge Drive app, and Kids |
| 3 | Product Landing Page | Draft | Not confirmed | Full details with direct order form on the same page |
| 4 | Book Edition System | Draft | Not confirmed | Editions like 2026 and older editions should be linked |
| 5 | Report Module | Draft | Exists partially | All required business reports |
| 6 | Blog Management | Draft | Exists partially | Content/news/article management |
| 7 | Order Spam Management | Draft | Not confirmed | Spam orders should not enter main order list |
| 8 | POS System | Draft | Exists | POS inside the application |
| 9 | Representative Module | Draft | Not confirmed | Representative workflow to be defined |
| 10 | Specimen Module | Draft | Not confirmed | Specimen workflow to be defined |
| 11 | Daily Quiz Module | Draft | Not confirmed | Daily quiz feature with quiz categories |
| 12 | Information Collection / Data Bank Module | Draft | Not confirmed | Dynamic student information form with show/hide fields |
| 13 | Portfolio Management | Draft | Not confirmed | Portfolio content/module to be defined |
| 14 | Courier Management | Draft | Exists | Courier setup and order delivery relationship |
| 15 | Cover Answer System | Draft | Not confirmed | Cover question and QR to answer page |
| 16 | Website Setting | Draft | Exists | Website identity, contact, social, order, email, core settings |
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

## Key Business Decisions Needed

| Area | Decision Needed | Status |
| --- | --- | --- |
| Product taxonomy | How category, subcategory, child category, class, and subject relate to each other | Pending |
| Book editions | Whether editions are separate products or linked variants | Pending |
| Order sources | Exact list of source names and how each source is stored | Pending |
| Landing page order | Whether direct order form creates regular order, lead, or special landing order | Pending |
| Spam order | Spam detection rules and review workflow | Pending |
| POS | Whether POS shares stock/order flow with website orders | Pending |
| Representative | Roles, commission, area, order/information collection responsibility | Pending |
| Specimen | Who requests specimen, approval process, delivery/order relation | Pending |
| Dynamic forms | Field types, validation rules, export/report needs | Pending |
| Reports | Required report list and filters | Pending |
| Courier | Courier setup, delivery charge logic, and report impact | Pending |
| Cover answer system | QR generation, answer page routing, and content ownership | Pending |
| Legal content | Whether terms/privacy use static pages or admin-managed content | Pending |
| Career | Application form fields, admin review flow, and storage | Pending |
| Reviews | Moderation rules, visibility, and relation to products/users | Pending |

## First Release Scope

This section will be updated after module decisions are finalized.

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
