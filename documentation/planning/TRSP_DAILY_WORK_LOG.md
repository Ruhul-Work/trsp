# TRSP Daily Work Log

Short daily summary for reporting. Newest date first.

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
