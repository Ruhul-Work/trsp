-- TRSP order source foundation and transition setup.
-- This script creates the master table if needed, adds `orders.order_source_id`
-- if it is missing, and preserves the legacy `orders.source` text for current
-- POS/website compatibility.

CREATE TABLE IF NOT EXISTS `order_sources` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `code` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_system` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_sources_name_unique` (`name`),
  UNIQUE KEY `order_sources_slug_unique` (`slug`),
  UNIQUE KEY `order_sources_code_unique` (`code`),
  KEY `order_sources_status_index` (`status`),
  KEY `order_sources_sort_order_index` (`sort_order`),
  KEY `order_sources_is_system_index` (`is_system`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add the normalized source reference only when it does not already exist.
SET @schema_name = DATABASE();
SET @order_source_column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @schema_name
    AND TABLE_NAME = 'orders'
    AND COLUMN_NAME = 'order_source_id'
);
SET @order_source_column_sql = IF(
  @order_source_column_exists = 0,
  'ALTER TABLE `orders` ADD COLUMN `order_source_id` BIGINT UNSIGNED NULL AFTER `source`',
  'SELECT ''orders.order_source_id already exists'''
);
PREPARE order_source_column_statement FROM @order_source_column_sql;
EXECUTE order_source_column_statement;
DEALLOCATE PREPARE order_source_column_statement;

-- Add the lookup index only when it does not already exist.
SET @order_source_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @schema_name
    AND TABLE_NAME = 'orders'
    AND INDEX_NAME = 'orders_order_source_id_index'
);
SET @order_source_index_sql = IF(
  @order_source_index_exists = 0,
  'ALTER TABLE `orders` ADD KEY `orders_order_source_id_index` (`order_source_id`)',
  'SELECT ''orders_order_source_id_index already exists'''
);
PREPARE order_source_index_statement FROM @order_source_index_sql;
EXECUTE order_source_index_statement;
DEALLOCATE PREPARE order_source_index_statement;

INSERT INTO `order_sources` (
  `name`, `slug`, `code`, `description`, `status`, `sort_order`, `is_system`, `created_at`, `updated_at`
) VALUES
  ('TRSP Website', 'website', 'TRSP_WEB', 'Orders placed from the TRSP website storefront.', 1, 1, 1, NOW(), NOW()),
  ('TRSP POS', 'pos', 'TRSP_POS', 'Orders created from the TRSP backend POS flow.', 1, 2, 1, NOW(), NOW()),
  ('TRSP App', 'app', 'TRSP_APP', 'Orders received through the TRSP mobile application API.', 1, 3, 1, NOW(), NOW()),
  ('Knowledge Drive Website', 'knowledge_drive_website', 'KDW', 'Orders received from the Knowledge Drive website integration.', 1, 4, 1, NOW(), NOW()),
  ('Knowledge Drive App', 'knowledge_drive_app', 'KDA', 'Orders received from the Knowledge Drive application integration.', 1, 5, 1, NOW(), NOW()),
  ('Kids', 'kids', 'KIDS', 'Orders received from the Kids platform.', 1, 6, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `code` = VALUES(`code`),
  `description` = VALUES(`description`),
  `status` = VALUES(`status`),
  `sort_order` = VALUES(`sort_order`),
  `is_system` = VALUES(`is_system`),
  `updated_at` = NOW();

-- Backfill only orders that do not already have a normalized source id.
UPDATE `orders` AS `o`
INNER JOIN `order_sources` AS `os` ON `os`.`slug` = 'website'
SET `o`.`order_source_id` = `os`.`id`
WHERE `o`.`order_source_id` IS NULL
  AND LOWER(TRIM(`o`.`source`)) IN ('website', 'web', 'trsp website', 'trsp_web');

UPDATE `orders` AS `o`
INNER JOIN `order_sources` AS `os` ON `os`.`slug` = 'pos'
SET `o`.`order_source_id` = `os`.`id`
WHERE `o`.`order_source_id` IS NULL
  AND LOWER(TRIM(`o`.`source`)) IN ('pos', 'trsp pos', 'trsp_pos');

UPDATE `orders` AS `o`
INNER JOIN `order_sources` AS `os` ON `os`.`slug` = 'app'
SET `o`.`order_source_id` = `os`.`id`
WHERE `o`.`order_source_id` IS NULL
  AND LOWER(TRIM(`o`.`source`)) IN ('app', 'trsp app', 'trsp_app');

UPDATE `orders` AS `o`
INNER JOIN `order_sources` AS `os` ON `os`.`slug` = 'knowledge_drive_website'
SET `o`.`order_source_id` = `os`.`id`
WHERE `o`.`order_source_id` IS NULL
  AND LOWER(TRIM(`o`.`source`)) IN ('knowledge drive website', 'knowledge_drive_website', 'kdw');

UPDATE `orders` AS `o`
INNER JOIN `order_sources` AS `os` ON `os`.`slug` = 'knowledge_drive_app'
SET `o`.`order_source_id` = `os`.`id`
WHERE `o`.`order_source_id` IS NULL
  AND LOWER(TRIM(`o`.`source`)) IN ('knowledge drive app', 'knowledge_drive_app', 'kda');

UPDATE `orders` AS `o`
INNER JOIN `order_sources` AS `os` ON `os`.`slug` = 'kids'
SET `o`.`order_source_id` = `os`.`id`
WHERE `o`.`order_source_id` IS NULL
  AND LOWER(TRIM(`o`.`source`)) = 'kids';

-- Add the source plus date reporting index only when it does not already exist.
SET @order_source_report_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @schema_name
    AND TABLE_NAME = 'orders'
    AND INDEX_NAME = 'orders_order_source_created_at_index'
);
SET @order_source_report_index_sql = IF(
  @order_source_report_index_exists = 0,
  'ALTER TABLE `orders` ADD KEY `orders_order_source_created_at_index` (`order_source_id`, `created_at`)',
  'SELECT ''orders_order_source_created_at_index already exists'''
);
PREPARE order_source_report_index_statement FROM @order_source_report_index_sql;
EXECUTE order_source_report_index_statement;
DEALLOCATE PREPARE order_source_report_index_statement;

-- Add the foreign key only when both tables use InnoDB. If `orders` is MyISAM,
-- the ID and indexes still work; convert/clean the legacy orders table in a later audited step.
SET @orders_engine = (
  SELECT ENGINE
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'orders'
);
SET @sources_engine = (
  SELECT ENGINE
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'order_sources'
);
SET @order_source_fk_exists = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @schema_name
    AND TABLE_NAME = 'orders'
    AND CONSTRAINT_NAME = 'orders_order_source_id_foreign'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @order_source_fk_sql = IF(
  @orders_engine = 'InnoDB' AND @sources_engine = 'InnoDB' AND @order_source_fk_exists = 0,
  'ALTER TABLE `orders` ADD CONSTRAINT `orders_order_source_id_foreign` FOREIGN KEY (`order_source_id`) REFERENCES `order_sources` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT ''Foreign key skipped or already exists; see table engine verification below'''
);
PREPARE order_source_fk_statement FROM @order_source_fk_sql;
EXECUTE order_source_fk_statement;
DEALLOCATE PREPARE order_source_fk_statement;

-- Verification queries
SELECT `id`, `name`, `slug`, `code`, `status`, `sort_order`
FROM `order_sources`
ORDER BY `sort_order`, `id`;

SELECT `TABLE_NAME`, `ENGINE`
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('orders', 'order_sources');

SELECT
  COALESCE(`os`.`name`, 'Unmapped legacy source') AS `source`,
  COUNT(*) AS `order_count`
FROM `orders` AS `o`
LEFT JOIN `order_sources` AS `os` ON `os`.`id` = `o`.`order_source_id`
GROUP BY `o`.`order_source_id`, `os`.`name`
ORDER BY `order_count` DESC;
