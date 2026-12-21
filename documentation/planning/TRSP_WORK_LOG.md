# TRSP Work Log

Use this file to keep a human-readable history of decisions and implementation steps.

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
