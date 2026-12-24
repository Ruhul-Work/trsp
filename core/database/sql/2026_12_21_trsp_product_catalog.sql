-- Product catalog fields, approved 2026-12-21.
-- Run once against the intended database OR use the matching Laravel migration.
-- Do not run both. Existing publication values and stock records are preserved.
ALTER TABLE products
    MODIFY published_year VARCHAR(100) NULL,
    ADD classification VARCHAR(30) NOT NULL DEFAULT 'regular',
    ADD subtitle VARCHAR(255) NULL,
    ADD exam_year VARCHAR(100) NULL,
    ADD royal_id VARCHAR(100) NULL,
    ADD sku VARCHAR(100) NULL,
    ADD min_order_qty INT UNSIGNED NOT NULL DEFAULT 1,
    ADD max_order_qty INT UNSIGNED NULL,
    ADD specifications TEXT NULL,
    ADD return_policy TEXT NULL,
    ADD product_tags TEXT NULL,
    ADD meta_keywords TEXT NULL,
    ADD country_origin VARCHAR(150) NULL,
    ADD UNIQUE KEY products_sku_unique (sku);
