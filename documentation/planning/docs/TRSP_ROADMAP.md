# TRSP Roadmap

## Order reconciliation / ready work - 2026-12-26

Support, packaging/urgent/print and list layout are implemented; compare against the latest [coverage table](TRSP_MODULE_REQUIREMENTS.md#current-order-logic-reconciliation---2026-12-26), not historical gap rows. Suggested remaining order: Order date/reset/search and summary/action/output corrections; lifecycle/edit/Hold/paid-archive policy with POS regression; original-order-linked returns/refunds; separate feedback/customer-care; optional intake/gift carryover decisions. Staff/concurrency QA remains. No separate Packed step; providers/reports/frontend/API remain later. No task automatically assigned. Notify the user before any browser automation.

## Current implementation checkpoint - 2026-12-26

Role inheritance plus additive user extras and the first Order support/confirmation slice are implemented; migration is applied locally. All Orders has call-stage shortcuts, staff filters and bulk assignment; details have owner/status/reason/note/history controls. Existing stage/payment/ledger foundations are reused. Two new action permissions must be configured for the chosen staff through role common permissions or user extras; they were not automatically granted.

Both PHP runtimes passed 120 tests / 839 assertions. MySQL rollback, page/script and read-only browser controls/layout checks passed; see WORK_LOG for evidence and remaining QA.

2026-12-26: packaging/urgent/print/stage-permission slice implemented and applied locally (see MODULE_REQUIREMENTS, Order section); permission grants and browser QA remain. Next suggested work: returns/refunds and feedback calls remain separately scoped; providers/reports/frontend/API stay deferred. Non-super staff and real concurrency/full POS QA remain. No next worker is assigned. The dated checkpoints below are historical.

## Current Representative/Order checkpoint — 2026-12-24

The follow-up Call Confirmation/Staff Assignment comparison is complete (comparison only). Read [verified behavior/gaps](TRSP_MODULE_REQUIREMENTS.md#call-confirmation-and-staff-assignment-comparison--2026-12-24) before implementation. Proposed next slice: shared stage queues, support ownership and reason/history controls. On 2026-12-26 the user confirmed that existing administrator-configured permissions determine staff access; do not invent own-only restrictions. Live old screens and read-only DB inspection confirmed role capabilities. Account for current per-user permission copies versus old live role lookup when implementing capabilities. The feedback-call lane is separate; old status-driven assignee overwrite is not recommended. No runtime implementation or grant change is claimed.

Representative CRUD/order attribution is implemented and scoped migration 2026_12_24_140000 is applied locally. Current-style CRUD, optional manual selectors, historical/inactive guards, list/detail/filter/invoice propagation and four staff permission options are ready. Existing orders remain unassigned and user grants are unchanged. Both PHP versions passed 109 tests / 775 assertions; local MySQL rollback and seven page/35 inline-script checks passed. See [section 9](TRSP_MODULE_REQUIREMENTS.md#9-representative-module).

Ready next, with scope/worker chosen by the user:

1. Browser/staff-role QA: Representative list/create/edit/status/delete, assign/clear/preserve on manual create/edit, Orders shortcut/filter/reset and selected/filtered invoices. Grant master permissions through the existing user-permission screen when choosing staff access; order selection uses existing order permissions.
2. Verify full order/stock/payment regressions, real concurrent assignment/delete, POS payment-list reconciliation/replay and concurrent browser/provider cases. Earlier manual Transactions replay protection does not cover every caller.
3. Agree allowed transitions/edits, staff responsibilities, operational vs payment Hold, Return/refund and paid-order archive policy before implementing call/assignment/packaging/priority flows and visible history.
4. Discuss remaining module-by-module reference matching and order-linked returns after the agreed policy checkpoint.

Representative/item-wise and additional reports remain later. Provider integrations, frontend redesign and mobile API stay deferred; external POS stock sync is not confirmed scope.

## Earlier handoff after Author and Publisher

Implementation and automated/local MySQL verification are complete: both PHP runtimes passed 75 tests / 544 assertions. Current behavior/comparison details live in MODULE_REQUIREMENTS; dated evidence lives in WORK_LOG.

1. Ready QA: browser/staff-role checks for product/tag/preview forms, stock report/refresh, review moderation/layout, edition navigation, taxonomy and Author/Publisher images/delete guards/Books shortcuts.
2. Ready QA: public navigation, saved product/bundle metadata and populated order/cancel/return stock regression.
3. Next module comparison: the user chooses the module and worker after this checkpoint. TEAM_TASKS records available work; it does not automatically allocate it.
4. Later decisions: reference homepage/SEO flags and uniform taxonomy soft deletion. Best Selling/additional reports, gateway/courier, frontend redesign and the mobile API stay deferred.

Before deployment, verify the target schema and apply required migrations once, including review moderation where not yet applied. Existing staff permissions must cover list/search/actions and protected stock refresh; no grants were made automatically.

The dated checkpoints below are historical. This section controls the current next move.

## Earlier taxonomy checkpoint

Category/Subcategory/Child Category corrections and category/subcategory book-list shortcuts are implemented. PHP 8.3.28 and 8.4.15 each passed 67 tests / 438 assertions; rolled-back MySQL checks and shortcut page rendering passed. Complete the [taxonomy browser/role checklist](TRSP_MODULE_REQUIREMENTS.md#taxonomy), then compare Author followed by Publisher. Existing Edition/Subject shortcuts remain verified. Reports, gateway and courier remain deferred.

## Earlier Book Management implementation sequence - 2026-12-23

The first three items below are implemented and passed 45 tests / 294 assertions on PHP 8.3.28 and 8.4.15 plus rolled-back local MySQL verification. Browser checks, non-super-admin permissions and populated-order regression remain pending. Continue with the [resume checklist](TRSP_MODULE_REQUIREMENTS.md#book-management), then discuss next module priorities. Best Selling and additional reports remain deferred.

## Earlier approved sequence - 2026-12-23

1. Implemented: Stock Report aggregation and manual Update Stocks now agree with opening/manual movements and the ledger.
2. Implemented: Book Reviews route/controller wiring and product-specific moderation are repaired.
3. Implemented: old Child Books behavior is aligned through Edition Linking; remaining UI/menu parity is documented.
4. Hold the next module-priority discussion after the first three items are completed. Continue comparing old TRSP functionality with current coverage, including decisions to keep, adapt or omit features.

Best Selling and additional report work remain later items. Frontend correction is a later phase that brings across confirmed old functionality with a new design. Plan the future mobile-app API around shared services as the current modules are improved.

This roadmap defines a practical order for planning and implementation. It can change as the project direction becomes clearer.

## Latest Tag Checkpoint - 2026-12-23

Tag CRUD and searchable multiple selection on product/bundle create/edit are implemented. Local migrations, InnoDB/foreign-key verification and rolled-back save/load/clear checks passed. Both PHP runtimes passed 37 tests / 193 assertions. Resume with browser Tag CRUD/selection checks and configure Tag permissions for non-super-admin rollout, then continue populated order regression QA.

## Earlier Catalog Checkpoint - 2026-12-22

- Product metadata, reference classifications, publication text and manual stock ledger are implemented. Catalog Type is hidden, Specifications use repeatable items, Country Origin lists saved countries and Preview Pages supports multiple images.
- Local catalog migration and rolled-back MySQL ledger verification passed. PHP 8.3.28 and 8.4.15 each passed 32 tests / 144 assertions. PHP lint and Blade compilation passed.
- Purchase sidebar menu is hidden.
- Resume with browser normal/bundle create/edit checks and populated website/direct/POS order regressions. Chrome tool approval was unavailable during this verification. Reports, gateway and courier remain deferred.

## Earlier Scope And Resume Point - 2026-12-21

- User clarified this is an ecommerce panel, not a Purchase/procurement or standalone inventory system. Purchase stays hidden; preserve legacy records and code.
- Next development focus: compare Book Management fields in the local `refarence/trsp/` project, then design/implement manual opening stock on product creation with a `stocks` ledger record and consistent manual/ecommerce sale deductions.
- First reconcile existing product create/edit, stock events and queued recalculation: the current job ignores `initial`/`adjustment` entries. Avoid double counting, silent quantity resets and changes to historical stock without separate authorization.
- No external POS stock-sync integration is confirmed. Earlier Purchase QA as the next work item is superseded; only the stock movements required for ecommerce remain in scope.
- Reports are reviewed near project completion; payment gateway choice/testing and courier requirements are deferred by the user. Do not block the product/stock work on these deferred integrations.
- Older dated checkpoints below retain the history of what was implemented/tested; this section controls the next move.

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
