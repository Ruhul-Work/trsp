-- TRSP Representative CRUD/order attribution, 2026-12-24.
-- Preferred: php artisan migrate --path=database/migrations/2026_12_24_140000_add_representative_order_attribution.php --force
-- Alternative: back up/select the application database, stop writers, execute this entire
-- file in a MySQL client supporting DELIMITER. No historical attribution is backfilled.
-- Four permission catalogue entries are added; existing users' grants are not changed.
-- Assign staff access through the existing user permission screen; super admin already has access.
DELIMITER $$
CREATE PROCEDURE trsp_representative_foundation_20261224()
BEGIN
    DECLARE found_count INT DEFAULT 0;
    SELECT COUNT(*) INTO found_count FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND ENGINE='InnoDB';
    IF found_count <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Representative linkage requires InnoDB orders';
    END IF;
    CREATE TABLE IF NOT EXISTS representatives (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        address TEXT NOT NULL,
        status TINYINT(1) NOT NULL DEFAULT 1,
        created_by BIGINT UNSIGNED NULL,
        updated_by BIGINT UNSIGNED NULL,
        deleted_by BIGINT UNSIGNED NULL,
        created_at TIMESTAMP NULL,
        updated_at TIMESTAMP NULL,
        deleted_at TIMESTAMP NULL,
        KEY representatives_name_index (name),
        KEY representatives_phone_index (phone),
        KEY representatives_status_index (status)
    ) ENGINE=InnoDB;
    SELECT COUNT(*) INTO found_count FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='representatives' AND ENGINE='InnoDB';
    IF found_count <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Review existing Representatives engine first';
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='representatives'
        AND COLUMN_NAME IN ('id','name','phone','address','status','created_by','updated_by','deleted_by','created_at','updated_at','deleted_at');
    IF found_count <> 11 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Review existing Representatives schema first';
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='representative_id';
    IF found_count = 0 THEN
        ALTER TABLE orders ADD COLUMN representative_id BIGINT UNSIGNED NULL;
    END IF;
    SELECT COUNT(*) INTO found_count FROM orders o LEFT JOIN representatives r ON r.id=o.representative_id
        WHERE o.representative_id IS NOT NULL AND r.id IS NULL;
    IF found_count <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Invalid existing Representative references; no backfill performed';
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND INDEX_NAME='orders_representative_id_index';
    IF found_count = 0 THEN
        ALTER TABLE orders ADD INDEX orders_representative_id_index (representative_id);
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='representative_id'
        AND REFERENCED_TABLE_NAME='representatives';
    IF found_count = 0 THEN
        ALTER TABLE orders ADD CONSTRAINT orders_representative_id_foreign
            FOREIGN KEY (representative_id) REFERENCES representatives(id) ON DELETE RESTRICT;
    END IF;
    INSERT INTO permissions (module, name, slug, created_at, updated_at)
        SELECT 'Representatives', 'View', 'backend/representatives,backend/representatives/ajax', NOW(), NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Representatives' AND name='View' AND deleted_at IS NULL);
    INSERT INTO permissions (module, name, slug, created_at, updated_at)
        SELECT 'Representatives', 'Create', 'backend/representatives/create,backend/representatives/store', NOW(), NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Representatives' AND name='Create' AND deleted_at IS NULL);
    INSERT INTO permissions (module, name, slug, created_at, updated_at)
        SELECT 'Representatives', 'Edit', 'backend/representatives/edit/{id},backend/representatives/update/{id},backend/representatives/update-status', NOW(), NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Representatives' AND name='Edit' AND deleted_at IS NULL);
    INSERT INTO permissions (module, name, slug, created_at, updated_at)
        SELECT 'Representatives', 'Delete', 'backend/representatives/delete/{id},backend/representatives/all-delete', NOW(), NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Representatives' AND name='Delete' AND deleted_at IS NULL);
END$$
CALL trsp_representative_foundation_20261224()$$
DROP PROCEDURE trsp_representative_foundation_20261224$$
DELIMITER ;
