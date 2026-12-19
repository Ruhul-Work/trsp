-- TRSP Order Spam Management foundation
-- Run this script in the `royal` database before opening the new admin module.
-- Normal orders remain in orders/orders_items/order_shippings. Only quarantined
-- website/app orders are stored in the spam_* tables.
-- Legacy parent relations (users, products, locations, payment methods) are indexed
-- rather than foreign-keyed because some existing legacy tables may not be InnoDB.

CREATE TABLE IF NOT EXISTS `spam_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `spam_number` VARCHAR(40) NOT NULL,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `order_source_id` BIGINT UNSIGNED DEFAULT NULL,
  `payment_method_id` INT UNSIGNED DEFAULT NULL,
  `payment_method_name` VARCHAR(100) DEFAULT NULL,
  `payment_status` VARCHAR(30) NOT NULL DEFAULT 'unpaid',
  `order_type` VARCHAR(30) DEFAULT NULL,
  `adjust_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `coupon_id` BIGINT UNSIGNED DEFAULT NULL,
  `coupon_discount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `tax` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `shipping_charge` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `packing_charge` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 0,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `review_status` VARCHAR(30) NOT NULL DEFAULT 'pending_review',
  `spam_score` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `detection_source` VARCHAR(30) NOT NULL DEFAULT 'system',
  `spam_reason` TEXT DEFAULT NULL,
  `triggered_rules` LONGTEXT DEFAULT NULL,
  `customer_note` TEXT DEFAULT NULL,
  `admin_note` TEXT DEFAULT NULL,
  `reviewed_by` BIGINT UNSIGNED DEFAULT NULL,
  `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
  `converted_order_id` BIGINT UNSIGNED DEFAULT NULL,
  `converted_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `spam_orders_spam_number_unique` (`spam_number`),
  UNIQUE KEY `spam_orders_converted_order_id_unique` (`converted_order_id`),
  KEY `spam_orders_user_id_index` (`user_id`),
  KEY `spam_orders_order_source_id_index` (`order_source_id`),
  KEY `spam_orders_payment_method_id_index` (`payment_method_id`),
  KEY `spam_orders_payment_status_index` (`payment_status`),
  KEY `spam_orders_order_type_index` (`order_type`),
  KEY `spam_orders_review_status_index` (`review_status`),
  KEY `spam_orders_spam_score_index` (`spam_score`),
  KEY `spam_orders_detection_source_index` (`detection_source`),
  KEY `spam_orders_reviewed_by_index` (`reviewed_by`),
  KEY `spam_orders_reviewed_at_index` (`reviewed_at`),
  KEY `spam_orders_converted_at_index` (`converted_at`),
  KEY `spam_orders_source_created_at_index` (`order_source_id`, `created_at`),
  KEY `spam_orders_status_created_at_index` (`review_status`, `created_at`),
  CONSTRAINT `spam_orders_order_source_id_foreign`
    FOREIGN KEY (`order_source_id`) REFERENCES `order_sources` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `spam_orders_converted_order_id_foreign`
    FOREIGN KEY (`converted_order_id`) REFERENCES `orders` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spam_order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `spam_order_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(255) DEFAULT NULL,
  `product_code` VARCHAR(100) DEFAULT NULL,
  `edition_id` BIGINT UNSIGNED DEFAULT NULL,
  `edition_name` VARCHAR(150) DEFAULT NULL,
  `category_id` LONGTEXT DEFAULT NULL,
  `subcategory_id` LONGTEXT DEFAULT NULL,
  `child_category_id` LONGTEXT DEFAULT NULL,
  `author_id` LONGTEXT DEFAULT NULL,
  `publisher_id` BIGINT UNSIGNED DEFAULT NULL,
  `qty` INT UNSIGNED NOT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `total` DECIMAL(12,2) NOT NULL,
  `is_preorder` TINYINT(1) NOT NULL DEFAULT 0,
  `is_gift` TINYINT(1) NOT NULL DEFAULT 0,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `spam_order_items_spam_order_id_index` (`spam_order_id`),
  KEY `spam_order_items_product_id_index` (`product_id`),
  KEY `spam_order_items_product_code_index` (`product_code`),
  KEY `spam_order_items_edition_id_index` (`edition_id`),
  KEY `spam_order_items_publisher_id_index` (`publisher_id`),
  CONSTRAINT `spam_order_items_spam_order_id_foreign`
    FOREIGN KEY (`spam_order_id`) REFERENCES `spam_orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spam_order_shippings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `spam_order_id` BIGINT UNSIGNED NOT NULL,
  `location_type` TEXT DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `phone_normalized` VARCHAR(20) NOT NULL,
  `alternate_phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `country_id` INT UNSIGNED DEFAULT NULL,
  `division_id` INT UNSIGNED DEFAULT NULL,
  `city_id` INT UNSIGNED DEFAULT NULL,
  `upazila_id` INT UNSIGNED DEFAULT NULL,
  `union_id` INT UNSIGNED DEFAULT NULL,
  `address` TEXT NOT NULL,
  `zip_code` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `spam_order_shippings_spam_order_id_unique` (`spam_order_id`),
  KEY `spam_order_shippings_phone_normalized_index` (`phone_normalized`),
  KEY `spam_order_shippings_email_index` (`email`),
  KEY `spam_order_shippings_country_id_index` (`country_id`),
  KEY `spam_order_shippings_division_id_index` (`division_id`),
  KEY `spam_order_shippings_city_id_index` (`city_id`),
  KEY `spam_order_shippings_upazila_id_index` (`upazila_id`),
  KEY `spam_order_shippings_union_id_index` (`union_id`),
  CONSTRAINT `spam_order_shippings_spam_order_id_foreign`
    FOREIGN KEY (`spam_order_id`) REFERENCES `spam_orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spam_order_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `spam_order_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `from_status` VARCHAR(30) DEFAULT NULL,
  `to_status` VARCHAR(30) DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `metadata` LONGTEXT DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `spam_order_logs_spam_order_id_index` (`spam_order_id`),
  KEY `spam_order_logs_user_id_index` (`user_id`),
  CONSTRAINT `spam_order_logs_spam_order_id_foreign`
    FOREIGN KEY (`spam_order_id`) REFERENCES `spam_orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verification
SHOW TABLES LIKE 'spam_order%';
