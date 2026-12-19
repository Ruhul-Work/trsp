# TRSP Feature Backlog

Use this file to capture feature ideas before implementation. When a feature is approved, move it into the active section and define the expected behavior clearly.

This file is for feature-level work. Use `documentation/planning/TRSP_MODULE_DECISIONS.md` for keep/modify/remove/later module decisions, and use this file for the smaller tasks inside those modules.

## Status Labels

- `Idea`: Mentioned, not decided
- `Approved`: Ready for implementation planning
- `In Progress`: Being built
- `Done`: Implemented and verified
- `Blocked`: Waiting for decision, asset, access, or data

## Usage Rule

- Add a feature here when the user mentions a new idea or change.
- Move features to `Approved` only after behavior is clear enough to implement.
- Before implementation, check whether the feature affects modules listed in `documentation/planning/docs/TRSP_DEPENDENCY_MAP.md`.
- If a feature changes a module's scope, update `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md` too.

## Active Features

| Feature | Status | Priority | Owner/Decision | Notes |
| --- | --- | --- | --- | --- |
| Laravel 13 / PHP 8.4 compatibility | Done (full business QA pending) | High | User authorized | Dependencies upgraded; isolated tests pass on PHP 8.3 and 8.4. See `docs/TRSP_LARAVEL_13_UPGRADE.md` for checks and remaining QA. |
| TRSP branding cleanup | Idea | High | Pending | Logo, colors, names, emails, footer/header text |
| Admin menu cleanup | Idea | High | Pending | Hide/remove unused legacy modules |
| Publication product fields | Idea | High | Pending | ISBN, author, publisher, subject, edition, pages |
| Checkout review | Idea | High | Pending | Confirm payment, delivery, order status flow |
| Initial TRSP module planning | Done | High | User provided | Captured in `documentation/planning/docs/` |
| Existing panel module inventory | Done | High | User confirmed | Captured in `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md` |
| Expanded TRSP planning scope | Done | High | User confirmed | Added requested modules and step-by-step planning guidance |

## Frontend Ideas

| Feature | Status | Priority | Notes |
| --- | --- | --- | --- |
| Home page for scientific publications | Idea | High | Featured books, subjects, authors, publishers |
| Advanced book search | Idea | High | Search by title, author, publisher, subject, ISBN |
| Product landing page order form | In Progress | High | Existing book detail shows an inline, cart-isolated single-product form using the shared order and payment flow |
| Book edition switching | In Progress | High | Edition CRUD is active and backend linking module is being wired |
| Author listing and detail pages | Idea | Medium | Public browsing by author |
| Publisher listing and detail pages | Idea | Medium | Public browsing by publisher |
| Subject/category landing pages | Idea | High | Better academic browsing |
| Cover answer QR landing pages | Idea | Medium | QR scan opens the answer page for a cover question |
| Career listing and apply page | Idea | Medium | Public career page and application flow |
| Terms and privacy public pages | Idea | Medium | Footer-linked legal content pages |
| Recently viewed products | Idea | Low | Already appears to exist in codebase |

## Backend Ideas

| Feature | Status | Priority | Notes |
| --- | --- | --- | --- |
| Product form adapted for publications | Idea | High | Rename fields and add metadata |
| Product taxonomy setup | Idea | High | Category, subcategory, child category, class, subject |
| Order source tracking | In Progress | High | Seed master sources, backfill null source IDs, then wire Website and POS order creation |
| Order spam management | In Progress | High | Four-table quarantine flow with review score, item/shipping snapshots, logs, and controlled conversion to a normal order |
| Weight-based shipping | Completed (POS edit pending) | High | Website checkout, direct order, and POS Add Sale use the shared calculation; existing POS order edit remains a separate legacy review |
| Representative module | Idea | Medium | Details pending |
| Specimen module | Idea | Medium | Details pending |
| Daily quiz module | Idea | Medium | Details pending |
| Quiz category management | Idea | Medium | Category-wise quiz organization |
| Dynamic information collection form | Idea | High | Student info form with field show/hide |
| Portfolio management | Idea | Medium | Details pending |
| Courier management review | Idea | High | Existing courier module vs TRSP delivery rules |
| Website settings cleanup | Idea | High | Reuse existing setting screens where possible |
| Legal content editor | Idea | Medium | Admin-managed terms/privacy text |
| Career management | Idea | Medium | Jobs and applications |
| Review moderation flow | Idea | Medium | Review listing, moderation, publish control |
| Bulk product import | Idea | Medium | Useful if many books/publications are uploaded |
| Stock and purchase review | Idea | Medium | Decide if inventory must be precise |
| Sales and order reports | Idea | Medium | Keep high-signal reports only |
| Role-based admin access | Idea | High | Admin, order manager, content manager |

## Integration Ideas

| Integration | Status | Priority | Notes |
| --- | --- | --- | --- |
| bKash | Idea | High | Decide sandbox/live setup |
| Nagad | Idea | Medium | Decide if needed |
| Rocket | Idea | Medium | Decide if needed |
| Courier API | Idea | Later | Decide courier provider first |
| SMS OTP | Idea | Medium | Existing SMS service should be reviewed |
| Email notifications | Idea | Medium | Order confirmation, OTP, admin alerts |

## Feature Request Template

Copy this block when adding a new feature request.

```md
### Feature Name

- Status:
- Priority:
- User type:
- Goal:
- Expected behavior:
- Admin requirement:
- Frontend requirement:
- Data/database requirement:
- Payment/shipping impact:
- Verification:
```
