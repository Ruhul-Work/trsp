-- TRSP edition foundation
-- Date: 2026-08-29
-- Note:
-- 1. Run these statements in order.
-- 2. Existing parent tables such as `products` and `users` must already exist.
-- 3. Parent tables should use InnoDB before foreign keys are applied.
-- 4. Keep the current `products.edition` text field for backward compatibility; `edition_id` will be the normalized edition reference.

CREATE TABLE `editions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `updated_by` BIGINT UNSIGNED DEFAULT NULL,
  `deleted_by` BIGINT UNSIGNED DEFAULT NULL,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `editions_name_unique` (`name`),
  UNIQUE KEY `editions_slug_unique` (`slug`),
  KEY `editions_status_index` (`status`),
  KEY `editions_sort_order_index` (`sort_order`),
  KEY `editions_created_by_foreign` (`created_by`),
  KEY `editions_updated_by_foreign` (`updated_by`),
  KEY `editions_deleted_by_foreign` (`deleted_by`),
  CONSTRAINT `editions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `editions_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `editions_deleted_by_foreign` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `products`
  ADD COLUMN `edition_id` BIGINT UNSIGNED NULL AFTER `published_year`,
  ADD KEY `products_edition_id_index` (`edition_id`),
  ADD CONSTRAINT `products_edition_id_foreign` FOREIGN KEY (`edition_id`) REFERENCES `editions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

CREATE TABLE `product_edition_groups` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(191) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `main_product_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `updated_by` BIGINT UNSIGNED DEFAULT NULL,
  `deleted_by` BIGINT UNSIGNED DEFAULT NULL,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_edition_groups_main_product_unique` (`main_product_id`),
  KEY `product_edition_groups_status_index` (`status`),
  KEY `product_edition_groups_created_by_foreign` (`created_by`),
  KEY `product_edition_groups_updated_by_foreign` (`updated_by`),
  KEY `product_edition_groups_deleted_by_foreign` (`deleted_by`),
  CONSTRAINT `product_edition_groups_main_product_id_foreign` FOREIGN KEY (`main_product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `product_edition_groups_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `product_edition_groups_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `product_edition_groups_deleted_by_foreign` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_edition_group_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_edition_group_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pegp_group_product_unique` (`product_edition_group_id`, `product_id`),
  UNIQUE KEY `pegp_group_sort_order_unique` (`product_edition_group_id`, `sort_order`),
  UNIQUE KEY `pegp_product_unique` (`product_id`),
  KEY `product_edition_group_products_group_id_foreign` (`product_edition_group_id`),
  KEY `product_edition_group_products_product_id_foreign` (`product_id`),
  KEY `product_edition_group_products_sort_order_index` (`sort_order`),
  CONSTRAINT `product_edition_group_products_group_id_foreign` FOREIGN KEY (`product_edition_group_id`) REFERENCES `product_edition_groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `product_edition_group_products_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
