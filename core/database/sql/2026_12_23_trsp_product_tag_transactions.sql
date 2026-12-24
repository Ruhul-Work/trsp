-- Ensure tag transactions and foreign keys, 2026-12-23.
-- Use after the product tag schema SQL OR run the matching Laravel migration.
-- Handles a server whose default table engine is MyISAM. Existing rows are preserved.
ALTER TABLE tags ENGINE=InnoDB;
ALTER TABLE product_tag ENGINE=InnoDB;

SET @trsp_product_fk_sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE product_tag ADD CONSTRAINT product_tag_product_id_foreign FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT',
        'SELECT 1')
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_tag'
        AND COLUMN_NAME = 'product_id' AND REFERENCED_TABLE_NAME IS NOT NULL
);
PREPARE trsp_product_fk_statement FROM @trsp_product_fk_sql;
EXECUTE trsp_product_fk_statement;
DEALLOCATE PREPARE trsp_product_fk_statement;

SET @trsp_tag_fk_sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE product_tag ADD CONSTRAINT product_tag_tag_id_foreign FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE RESTRICT',
        'SELECT 1')
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_tag'
        AND COLUMN_NAME = 'tag_id' AND REFERENCED_TABLE_NAME IS NOT NULL
);
PREPARE trsp_tag_fk_statement FROM @trsp_tag_fk_sql;
EXECUTE trsp_tag_fk_statement;
DEALLOCATE PREPARE trsp_tag_fk_statement;
