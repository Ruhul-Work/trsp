# TRSP Daily Work Log

Short daily summary for reporting. Newest date first.

## Date: 2026-12-24

**ID:** BFT4

project: TRSP E-commerce

1. Compared the old TRSP order workflow with the current one (statuses, intake, payment, stock, packing, feedback) and listed the gaps. -45 min
2. Matched order status IDs with old TRSP across order lists, reports and tracking, and safely converted the existing local orders. -90 min
3. Made admin order actions safer: status, stock, delete and payment changes save together or not at all, and the same payment cannot be saved twice. -90 min
4. Added the Representative module (list, add, edit, delete, permissions) and an optional Representative selection on manual order create/edit, with an order list filter. -90 min
5. Placed the Representative field beside Sale Date on the manual order screens. -15 min
6. Compared the old Call Confirmation and staff assignment flow and listed the decisions needed. -40 min
7. Ran tests (109 passed on PHP 8.3 and 8.4), checked the local database with rollback and updated the planning documents. -30 min

## Date: 2026-12-23

**Updated:** 17:37 (Bangladesh time). Durations below are estimates; task time was not tracked separately.

1. Improved product Tags CRUD/modal, multiple Preview Pages with drag-and-drop, Specifications delete icon, and hid FAQ/YouTube fields. — ~60 min
2. Fixed Stock Report/refresh, Book Reviews moderation/layout and older/newer edition navigation. — ~90 min
3. Refreshed dashboard UI and added Edition/Subject/Category/Subcategory/Author/Publisher Books shortcuts. — ~60 min
4. Compared and corrected taxonomy, Author and Publisher validation, images, deletion guards and relations. — ~120 min
5. Passed 75 tests / 544 assertions on PHP 8.3 and 8.4; verified MySQL flows with rollback. Browser/staff-role QA remains. — ~45 min
6. Consolidated documentation, removed two redundant docs and organized the user-assigned team task list. — ~20 min

## Date: 2026-12-22

- Completed product catalog fields and manual stock ledger implementation.
- Added repeatable Specifications, existing-country dropdown and multiple Preview Pages, and hid Catalog Type and the Purchase sidebar menu.
- Applied the local catalog schema migration and verified stock writes in a rolled-back MySQL transaction.
- Passed 32 tests and 144 assertions on PHP 8.3.28 and 8.4.15. Browser visual checks remain pending due to Chrome tool access.

## Date: 2026-12-21

**ID:** BFT4

project: TRSP E-commerce

1. Tested POS orders with manual shipping (0 and a custom amount): totals, address, post code and bundle stock saved correctly. -30 min
2. Switched local bKash to sandbox mode in the .env file, keeping the live keys commented out. -20 min
3. Tested bKash sandbox payments -40 min
4. Reviewed the roadmap, updated the current checkpoint and listed the next steps. -20 min
5. correction product add system match royal old project system modify nassesary file - 2.5 hour

## Date: 2026-12-20

**ID:** BFT4

project: TRSP E-commerce

1. Checked new POS orders; moved the Address field beside Post Code and restyled the Shipping Information heading and Create Customer button. -40 min
2. Reviewed the payment flow and added payment form checks (method required, amount above 0, correct row removed). -45 min
3. Wrote the team coding rules document (existing patterns, DataTables, helpers, MVC, readable code). -40 min
4. Fixed the order Transactions page: added payments now save, deleting a payment updates the payment status, and the delete button works. -40 min
5. Converted all database tables to InnoDB so failed saves roll back fully, and removed leftover test rows. -30 min
6. Fixed POS order edit: saved shipping is kept unless products change, Division dropdown added, and discount, coupon and post code are no longer lost on save. -60 min
7. Payment status can only be set to what the recorded payments support, and adding more than the amount due shows a warning. Missing method now shows "No Payment". -40 min
8. Moved the bKash credentials from the code to the .env file, with a clear failure if they are missing. -25 min
9. Tested Buy Now and spam order conversion; guest customers are now matched by phone only. -35 min
10. Updated the planning documents and the work log. -15 min

## Date: 2026-12-19

**ID:** BFT4

project: TRSP E-commerce

1. Cleaned up the Git setup: ignored uploads, blog, backups, logs and archive files, then published the project to a fresh repository. -45 min
2. Tested the backend order flow with one Website COD order and one POS order, and checked the saved data in the database. -40 min
3. Rounded discounted prices to whole taka so the cart, order and stock amounts match. -20 min
4. Website, Buy Now and spam-converted orders now reduce stock when placed. Cancelled orders return stock, and reactivated orders deduct it again. -60 min
5. Fixed the crash after a successful bKash payment. Payment, status and stock now save together or not at all, and failed or cancelled bKash payments cancel the held order. -50 min
6. POS orders now save the division from the selected district, and 6 older orders without a division were filled in. -20 min
7. The POS order edit screen now lists existing payments so they can be edited or removed (keep or revert still to be decided). -30 min
8. Added Division -> District -> Upazila dropdowns to POS order creation, and a selected customer's address now fills in reliably. -45 min
9. Updated the planning documents and the work log. -15 min
