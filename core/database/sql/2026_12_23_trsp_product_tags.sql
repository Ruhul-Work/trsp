-- Product tag management, approved 2026-12-23.
-- Run once OR use the matching Laravel migration, never both.
-- Existing tags, blog_tag links and legacy products.product_tags text are preserved.
ALTER TABLE tags
    ADD created_by BIGINT UNSIGNED NULL,
    ADD updated_by BIGINT UNSIGNED NULL,
    ADD deleted_by BIGINT UNSIGNED NULL,
    ADD deleted_at TIMESTAMP NULL;

CREATE TABLE product_tag (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    tag_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY product_tag_product_id_tag_id_unique (product_id, tag_id),
    KEY product_tag_tag_id_index (tag_id),
    CONSTRAINT product_tag_product_id_foreign FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    CONSTRAINT product_tag_tag_id_foreign FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
