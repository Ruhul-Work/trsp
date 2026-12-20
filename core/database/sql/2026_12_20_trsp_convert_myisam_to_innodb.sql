-- TRSP: convert all MyISAM tables to InnoDB
-- Date: 2026-12-20
-- Purpose:
--   MyISAM ignores transactions, so DB::transaction() could not roll back payments,
--   order items, stock rows or logs. After this file every table uses InnoDB.
--   Only the storage engine changes; columns, data and indexes stay the same.
-- How to run:
--   1. Take a full database backup first.
--   2. Run the two check queries below and review the results.
--      - Check 1 lists the tables that are still MyISAM. If the live database has
--        MyISAM tables that are not listed in this file, add them before running it.
--      - Check 2 must return no rows under strict sql_mode; a zero date
--        ('0000-00-00') can stop ALTER TABLE. Fix such values before converting.
--   3. Run the ALTER TABLE statements at a quiet time. Each one copies its table and
--      locks it while it runs; large tables such as order_logs and stocks take longest.
--   4. Run check 1 again; it must return no rows.
-- Local `royal` database: converted on 2026-12-20.

-- Check 1: tables that still use MyISAM
SELECT TABLE_NAME, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND ENGINE = 'MyISAM'
ORDER BY TABLE_NAME;

-- Check 2: date/time columns in MyISAM tables that have a zero default
SELECT c.TABLE_NAME, c.COLUMN_NAME, c.COLUMN_DEFAULT
FROM information_schema.COLUMNS c
JOIN information_schema.TABLES t
  ON t.TABLE_SCHEMA = c.TABLE_SCHEMA
 AND t.TABLE_NAME = c.TABLE_NAME
WHERE c.TABLE_SCHEMA = DATABASE()
  AND t.ENGINE = 'MyISAM'
  AND c.DATA_TYPE IN ('date', 'datetime', 'timestamp')
  AND c.COLUMN_DEFAULT LIKE '0000%';

-- Conversion
ALTER TABLE `author_sections` ENGINE=InnoDB;
ALTER TABLE `blog_categories` ENGINE=InnoDB;
ALTER TABLE `blogs` ENGINE=InnoDB;
ALTER TABLE `bundle_products` ENGINE=InnoDB;
ALTER TABLE `campaigns` ENGINE=InnoDB;
ALTER TABLE `category_sections` ENGINE=InnoDB;
ALTER TABLE `child_menus` ENGINE=InnoDB;
ALTER TABLE `child_sub_menus` ENGINE=InnoDB;
ALTER TABLE `countries` ENGINE=InnoDB;
ALTER TABLE `coupon_products` ENGINE=InnoDB;
ALTER TABLE `coupons` ENGINE=InnoDB;
ALTER TABLE `couriers` ENGINE=InnoDB;
ALTER TABLE `failed_jobs` ENGINE=InnoDB;
ALTER TABLE `firewall` ENGINE=InnoDB;
ALTER TABLE `home_banner1s` ENGINE=InnoDB;
ALTER TABLE `home_banner2s` ENGINE=InnoDB;
ALTER TABLE `home_cart1s` ENGINE=InnoDB;
ALTER TABLE `home_categories` ENGINE=InnoDB;
ALTER TABLE `logs` ENGINE=InnoDB;
ALTER TABLE `migrations` ENGINE=InnoDB;
ALTER TABLE `options` ENGINE=InnoDB;
ALTER TABLE `order_logs` ENGINE=InnoDB;
ALTER TABLE `order_statuses` ENGINE=InnoDB;
ALTER TABLE `order_transactions` ENGINE=InnoDB;
ALTER TABLE `orders_items` ENGINE=InnoDB;
ALTER TABLE `pages` ENGINE=InnoDB;
ALTER TABLE `password_reset_tokens` ENGINE=InnoDB;
ALTER TABLE `permissions` ENGINE=InnoDB;
ALTER TABLE `personal_access_tokens` ENGINE=InnoDB;
ALTER TABLE `product_sections` ENGINE=InnoDB;
ALTER TABLE `product_subcategory` ENGINE=InnoDB;
ALTER TABLE `product_subject` ENGINE=InnoDB;
ALTER TABLE `product_variant` ENGINE=InnoDB;
ALTER TABLE `publisher_sections` ENGINE=InnoDB;
ALTER TABLE `purchase_items` ENGINE=InnoDB;
ALTER TABLE `purchase_transactions` ENGINE=InnoDB;
ALTER TABLE `purchases` ENGINE=InnoDB;
ALTER TABLE `return_items` ENGINE=InnoDB;
ALTER TABLE `return_products` ENGINE=InnoDB;
ALTER TABLE `return_transactions` ENGINE=InnoDB;
ALTER TABLE `review_sections` ENGINE=InnoDB;
ALTER TABLE `reviews` ENGINE=InnoDB;
ALTER TABLE `role` ENGINE=InnoDB;
ALTER TABLE `stocks` ENGINE=InnoDB;
ALTER TABLE `sub_menus` ENGINE=InnoDB;
ALTER TABLE `sub_sliders` ENGINE=InnoDB;
ALTER TABLE `suppliers` ENGINE=InnoDB;
ALTER TABLE `variants` ENGINE=InnoDB;
ALTER TABLE `wallets` ENGINE=InnoDB;
