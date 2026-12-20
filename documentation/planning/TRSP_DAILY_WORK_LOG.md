# TRSP Daily Work Log

Short daily summary for reporting. Newest date first.

## Date: 2026-12-20

**ID:** BFT4

project: TRSP E-commerce

1. Checked a new POS order: division, stock and totals were saved correctly. -15 min
2. Placed the POS Address field beside Post Code on the same row, and restyled the Shipping Information heading and the Create Customer button. -25 min
3. Fixed a risk where saved payments could be stored twice from the order Transactions page, and a payment status typo. -25 min
4. Reviewed the payment flow (POS, website COD, bKash, courier) and listed the gaps. -20 min
5. Added checks to the payment form: a payment method is required and the amount must be above 0. Removing a payment can no longer delete the wrong one. -25 min
6. Wrote the team coding rules document (existing patterns, DataTables, helpers, MVC, readable code) and linked it from AGENTS.md. -40 min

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
