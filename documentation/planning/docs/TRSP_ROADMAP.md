# TRSP Roadmap

This roadmap defines a practical order for planning and implementation. It can change as the project direction becomes clearer.

## Current Checkpoint - 2026-12-21

- Order flow QA with the user (2026-12-19 to 2026-12-21), all on the local database: Website COD stock reduce/cancel/return, rounding, POS division chain, POS payments (multiple methods, Transactions page save/delete, validation, overpayment warning, status rules) and POS order edit (saved/auto/manual shipping, division, discount/coupon/post code kept) were fixed and checked. All local tables are InnoDB. Details are in the work log.
- Checked on 2026-12-20/21: Buy Now order (#49465), spam-to-order conversion stock (#49466), POS create manual shipping 0 and nonzero (#49467, #49468; Auto confirmed earlier), bKash credentials moved to `.env`, guest customers matched by phone only.
- bKash sandbox: token, payment create, failure callback (order cancelled) and status query work. The success path (execute, payment save, Hold -> Pending, stock, paid) is not tested yet because the bKash sandbox OTP step fails on bKash's side ("A system error occurred" / "Wrong verification code"). Retry later.
- Not yet tested: cart kept after Buy Now (user to confirm), invoices and sales/payment reports, purchase and return stock.
- Still to do on the live database / server: InnoDB conversion with backup (`core/database/sql/2026_12_20_trsp_convert_myisam_to_innodb.sql`); the five `BKASH_*` keys in the live `.env`.
- Open decisions from QA: out-of-stock rule (stock below zero), abandoned bKash orders left on Hold, courier delivered/cancelled behavior.

## Previous Checkpoint - 2026-12-19

- Latest implementation: Laravel 13.48.0 / PHP 8.3-8.4 compatibility, recorded on 2026-12-17. The user subsequently confirmed login works and the visible warning is gone.
- Recorded automated verification: 18 tests / 42 assertions on both PHP versions. Full MySQL business-flow QA is still pending; no new test run is implied by this documentation update.
- Before the upgrade, Website/direct-order shipping was integrated and POS Add Sale automatic shipping was user-confirmed. Manual POS overrides and existing POS order edits remain unfinished verification/work.
- Resume with the ordered QA checklist below; do not rebuild already implemented taxonomy, editions, source tracking or spam Phase 1.

## Phase 0: Planning Foundation

Status: In Progress

- Create project planning documents
- Capture initial module list
- Capture existing panel inventory so we know what is already built
- Mark all unconfirmed modules as draft
- Decide first release scope

## Phase 1: Existing Module Audit, Cleanup And Branding

Status: In Progress

Existing-module inventory and Keep/Modify decisions are recorded; Laravel compatibility work is implemented. Branding cleanup, final menu/access review and post-upgrade QA remain pending.

- Review active routes, controllers, models, sidebar links, and views for modules already present
- Mark reusable modules as keep/modify before broad feature work
- Replace legacy branding with TRSP branding
- Review admin sidebar/topbar/footer
- Hide unused legacy modules only after decisions are confirmed
- Confirm user roles and permission structure

## Phase 2: Product And Publication Foundation

Status: In Progress

Taxonomy/class-subject wiring, edition CRUD/linking and newer-edition cards are implemented; the user confirmed edition cards. Remaining work includes broader product QA, filters and any additional publication-field decisions.

- Finalize product taxonomy: category, subcategory, child category, class, subject
- Finalize publication fields
- Finalize author and publisher behavior
- Finalize book edition model
- Decide how cover-answer pages connect with products or editions
- Update product create/edit/detail flows

## Phase 3: Order Flow

Status: In Progress - current focus

Website/POS source IDs and source filtering, direct-order intake, spam Phase 1 and shared weight-based shipping are implemented. Full order/payment/stock/invoice regression QA and courier integration review remain pending.

- Review website checkout
- Add/confirm order source tracking
- Plan POS order flow
- Plan landing page direct order flow
- Plan spam order handling
- Plan courier integration/workflow

## Phase 4: Content, Reviews And Landing Pages

Status: In Progress (direct-order surface only; other TRSP content scope remains Draft)

- Product detail inline direct ordering is implemented; complete end-to-end QA before closing this item
- Blog management
- Review management
- Terms and privacy content management
- Cover answer public pages
- Portfolio management
- Public author/publisher/subject pages if confirmed

## Phase 5: Operational Modules

Status: In Progress (existing POS); new operational workflows remain Draft

- Existing POS Add Sale shipping is integrated; manual override QA and legacy edit review remain pending
- Courier management
- Representative module
- Specimen module
- Information collection module
- Daily quiz module
- Career management

## Phase 6: Settings, Reports And Polish

Status: In Progress (shipping settings and compatibility checks); broader reporting/polish remains pending

- Website settings cleanup
- Sales reports
- Order source reports
- Product/stock reports
- Courier reports
- Representative reports
- Specimen reports
- Information collection exports
- Final QA and launch checks

## Resume Order

1. On a separate MySQL database copy, verify populated Website checkout and direct orders: cart isolation, customer/location data, automatic shipping, totals, source IDs, invoices and stock.
2. Verify POS Add Sale automatic shipping, manual `0`, manual nonzero and Auto reset through order persistence; check payments/transactions, invoices and stock.
3. Recheck spam quarantine/conversion, source filters, edition navigation, purchase/return and financial-report totals. Use sandbox credentials for payment/courier integration tests.
4. Record actual QA results and fix failures before marking modules Done. The user's ongoing tests are not yet recorded as a complete pass.
5. POS order-edit shipping was updated on 2026-12-20 (saved charge kept until products or quantities change, settings-based recalculation, manual override, paid orders keep shipping). The user browser-tested it on #49464 and #49459 on 2026-12-20.

Progress on 2026-12-20: item 1 is done for Website COD but not for direct orders; item 2 is done for automatic shipping and payments but not for manual shipping, Auto reset or invoices; item 3 has not started.

## Decisions Still Open

- Final first-release versus later-phase scope and any approved module hiding.
- External source intake/API contracts and source-wise reporting details.
- Courier booking/provider integrations and any exceptions to the confirmed weight-based shipping rule.
- Additional publication metadata/filters, wider branding/settings cleanup and remaining content/report requirements.
- Representative, specimen, quiz, information collection, career, portfolio and cover-answer workflows.

Taxonomy structure, separate-product editions, the six source names, inline direct orders and the base shipping formula are already decided; reopen them only for an explicit change request.
