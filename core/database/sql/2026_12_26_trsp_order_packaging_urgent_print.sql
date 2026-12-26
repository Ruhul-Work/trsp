-- TRSP Order packaging, urgent flag and print tracking, 2026-12-26.
-- Preferred: php artisan migrate --path=database/migrations/2026_12_26_120000_add_order_packaging_urgent_print.php --force
-- SQL alternative: back up/select the current application DB, stop writers, run this
-- entire file in a MySQL client supporting DELIMITER. Do not run against reference.
-- Adds permission catalogue rows only; no role or user receives them automatically.
DELIMITER $$
CREATE PROCEDURE trsp_order_packaging_20261226()
BEGIN
    DECLARE found_count INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT COUNT(*) INTO found_count FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('orders', 'users') AND ENGINE='InnoDB';
    IF found_count <> 2 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Order packaging tracking requires InnoDB users and orders';
    END IF;

    SELECT COUNT(*) INTO found_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='is_urgent';
    IF found_count=0 THEN
        ALTER TABLE orders ADD COLUMN is_urgent TINYINT(1) NOT NULL DEFAULT 0,
            ADD INDEX orders_is_urgent_index (is_urgent);
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='first_printed_at';
    IF found_count=0 THEN
        ALTER TABLE orders ADD COLUMN first_printed_at TIMESTAMP NULL,
            ADD COLUMN first_printed_by BIGINT UNSIGNED NULL,
            ADD COLUMN last_printed_at TIMESTAMP NULL,
            ADD COLUMN last_printed_by BIGINT UNSIGNED NULL,
            ADD COLUMN print_count INT UNSIGNED NOT NULL DEFAULT 0;
    END IF;

    SELECT COUNT(*) INTO found_count FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND INDEX_NAME='orders_packager_id_index';
    IF found_count=0 THEN
        ALTER TABLE orders ADD INDEX orders_packager_id_index (packager_id);
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='packager_id'
          AND REFERENCED_TABLE_NAME='users';
    IF found_count=0 THEN
        SELECT COUNT(*) INTO found_count FROM orders o
            WHERE o.packager_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users u WHERE u.id=o.packager_id);
        IF found_count > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Some orders have a packager_id without a user; review them first';
        END IF;
        ALTER TABLE orders ADD CONSTRAINT orders_packager_id_foreign
            FOREIGN KEY (packager_id) REFERENCES users(id) ON DELETE RESTRICT;
    END IF;

    START TRANSACTION;
    INSERT INTO permissions (module,name,slug,created_at,updated_at)
        SELECT 'Order','Urgent Flag','backend/orders/urgent',NOW(),NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Order' AND name='Urgent Flag' AND deleted_at IS NULL);
    INSERT INTO permissions (module,name,slug,created_at,updated_at)
        SELECT 'Order','Packaging Actions','backend/orders/assign-packager,backend/orders/stage/packaging',NOW(),NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Order' AND name='Packaging Actions' AND deleted_at IS NULL);
    INSERT INTO permissions (module,name,slug,created_at,updated_at)
        SELECT 'Order','Mark Completed','backend/orders/stage/completed',NOW(),NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Order' AND name='Mark Completed' AND deleted_at IS NULL);
    COMMIT;
END$$
CALL trsp_order_packaging_20261226()$$
DROP PROCEDURE trsp_order_packaging_20261226$$
DELIMITER ;
