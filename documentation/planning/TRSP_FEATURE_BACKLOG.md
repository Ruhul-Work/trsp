# TRSP Feature Backlog

Use this file to capture feature ideas before implementation. When a feature is approved, move it into the active section and define the expected behavior clearly.

This file is for feature-level work. Use `documentation/planning/TRSP_MODULE_DECISIONS.md` for keep/modify/remove/later module decisions, and use this file for the smaller tasks inside those modules.

## Status Labels

- `Idea`: Mentioned, not decided
- `Approved`: Ready for implementation planning
- `In Progress`: Being built
- `Done`: Implemented and verified
- `Blocked`: Waiting for decision, asset, access, or data

Last reconciled: 2026-12-19. `In Progress` includes implemented features with outstanding integration QA. `Done` applies only to the verified scope named in the row, not the whole business module. Historical checks are not re-run by this documentation update.

## Usage Rule

- Add a feature here when the user mentions a new idea or change.
- Move features to `Approved` only after behavior is clear enough to implement.
- Before implementation, check whether the feature affects modules listed in `documentation/planning/docs/TRSP_DEPENDENCY_MAP.md`.
- If a feature changes a module's scope, update `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md` too.

## Active Features

| Feature | Status | Priority | Owner/Decision | Notes |
| --- | --- | --- | --- | --- |
| Stock Report/manual refresh ledger consistency | In Progress | High | Implemented 2026-12-23 | Shared opening/adjustment-aware ledger calculation, entry-date movements and all-time current stock; protected POST refresh. Automated/MySQL checks passed; browser/order/permission QA remains. |
| Book Reviews route/controller and moderation | In Progress | High | Implemented 2026-12-23 | Protected CRUD, pending/publish/hide/soft-delete, published-only public lists/ratings and scoped migration implemented. Automated/MySQL checks passed; browser/permission QA remains. |
| Child Books alignment with Edition Linking | In Progress | High | Implemented 2026-12-23 | Reused independent edition products and added older/main navigation alongside newer cards. Group CRUD/navigation/stock preservation tests passed; browser QA remains. See docs/TRSP_MODULE_REQUIREMENTS.md#book-management. |
| Category/Subcategory reference corrections | In Progress | High | Implemented 2026-12-23 | Parent/deletion/image/list corrections and Category/Subcategory Books shortcuts verified. Both PHP runtimes: 67 tests / 438 assertions; MySQL rollback/render checks passed. Browser/role/navigation QA remains. See docs/TRSP_MODULE_REQUIREMENTS.md#taxonomy. |
| Book Management reference admin views | In Progress | Medium | Updated 2026-12-23 | Edition/Subject and Category/Subcategory book-list shortcuts are implemented. Dedicated best-seller/low-stock views remain deferred with reporting expansion. |
| Tag master CRUD and multiple product tags | In Progress | High | User approved 2026-12-23 | CRUD, AJAX Select2, inline creation modal, relation sync, deletion protection and local migrations implemented. Both PHP runtimes passed 37 tests / 196 assertions. Browser and non-super-admin permission setup remain pending. |
| Manual product stock through stock ledger | In Progress | High | Implemented 2026-12-22 | Opening/manual entries and recalculation fixed. Automated and local rolled-back MySQL checks passed. Browser and populated-order regression QA pending. |
| Purchase hidden / outside active scope | Implemented 2026-12-22 | High | User confirmed 2026-12-21 | Sidebar menu hidden. Legacy routes, code and data preserved. Browser appearance pending. |
| Laravel 13 / PHP 8.4 compatibility | Done (compatibility scope) | High | User authorized | 2026-12-17: 18 tests / 42 assertions on both PHP versions; user confirmed login/warning resolution. Full business QA is tracked separately. See `docs/TRSP_LARAVEL_13_UPGRADE.md`. |
| Post-upgrade business-flow QA | In Progress | High | Current checkpoint | User testing is ongoing; populated checkout/direct/POS orders, totals, sources, invoices, stock, spam, purchase/return and integration results remain to be recorded. |
| TRSP branding cleanup | Idea | High | Pending | Logo, colors, names, emails, footer/header text |
| Admin menu cleanup | Idea | High | Pending | Hide/remove unused legacy modules |
| Publication product fields | In Progress | High | Implemented 2026-12-22 | Reference metadata and classifications added while retaining existing extras. Local schema applied. Browser QA pending. |
| Checkout review | In Progress | High | Existing flow retained | Shared shipping and source/spam integration implemented; complete populated-order/payment/stock QA after the upgrade. |
| Initial TRSP module planning | Done | High | User provided | Captured in `documentation/planning/docs/` |
| Existing panel module inventory | Done | High | User confirmed | Captured in `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md` |
| Expanded TRSP planning scope | Done | High | User confirmed | Added requested modules and step-by-step planning guidance |

## Frontend Ideas

| Feature | Status | Priority | Notes |
| --- | --- | --- | --- |
| Home page for scientific publications | Idea | High | Featured books, subjects, authors, publishers |
| Advanced book search | Idea | High | Search by title, author, publisher, subject, ISBN |
| Product landing page order form | In Progress | High | Inline direct-order intake, COD spam screening and shared shipping implemented; full saved-order and cart/coupon-isolation QA pending |
| Book edition switching | In Progress | High | Edition CRUD, linking and newer-edition cards implemented; cards user-confirmed on 2026-09-01; broader regression QA pending |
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
| Product form adapted for publications | In Progress | High | Implemented 2026-12-22 with automated verification. Repeatable specifications, existing-country selection, hidden catalog kind and multiple preview pages. Browser QA pending. |
| Product taxonomy setup | In Progress | High | Category/subcategory/child-category and class-subject product wiring implemented; real-data QA and remaining frontend filters pending |
| Order source tracking | In Progress | High | Source foundation verified 2026-09-02; Website/POS IDs and order-list filter implemented; saved-order/filter QA, reports and external intake remain |
| Order spam management | In Progress | High | Website COD Phase 1 user-reviewed 2026-09-13; repeat quarantine/conversion regression QA; POS/App intake and dynamic rules remain later scope |
| Weight-based shipping | In Progress | High | Website/direct/POS Add Sale implementation done; automatic POS shipping user-confirmed; manual 0/nonzero/Auto and saved-order QA pending |
| POS order-edit shipping review | Implemented 2026-12-20 | High | Saved shipping kept until products/quantities change, then settings-based; manual override; paid orders keep shipping. Browser QA pending |
| Representative module | Idea | Medium | Details pending |
| Specimen module | Idea | Medium | Details pending |
| Daily quiz module | Idea | Medium | Details pending |
| Quiz category management | Idea | Medium | Category-wise quiz organization |
| Dynamic information collection form | Idea | High | Student info form with field show/hide |
| Portfolio management | Idea | Medium | Details pending |
| Out-of-stock rule | Idea | High | Stock can go below zero (products 4 and 5 at -4 on 2026-12-20) while `stock_status` stays `in_stock` and website orders are accepted. Kept as is for now; decide block vs allow (pre-order) and correct later |
| Courier management review | Idea | High | Existing courier module vs TRSP delivery rules. Include: courier "delivered" sets paid without a payment record; courier "cancelled" sets Cancelled without returning stock (check against the Return module). Deferred by the user until requirements are clear (2026-12-20) |
| Website settings cleanup | In Progress | High | Four configurable shipping keys added to existing Order Settings; verify saved values; wider branding/email/core cleanup remains pending |
| Legal content editor | Idea | Medium | Admin-managed terms/privacy text |
| Career management | Idea | Medium | Jobs and applications |
| Review moderation flow | Approved | High | 2026-12-23 reference review found website submission/display and a generic admin page, but admin routes target missing controller methods. Repair product-specific listing, moderation, access and route wiring. |
| Bulk product import | Idea | Medium | Useful if many books/publications are uploaded |
| Stock and purchase review | Deferred (purchase scope) | Low | Superseded 2026-12-21: no procurement/inventory expansion. Ecommerce ledger consistency is tracked by the manual product stock item above. |
| Sales and order reports | Idea | Medium | Keep high-signal reports only |
| Role-based admin access | Idea | High | Admin, order manager, content manager |

## Integration Ideas

The existing payment/SMS/email/courier code is retained. The statuses below concern additional TRSP decisions and verification; they do not mean these services are absent from the legacy panel.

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
