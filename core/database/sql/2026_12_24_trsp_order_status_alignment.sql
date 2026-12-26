-- TRSP order-status alignment (2026-12-24).
-- Prefer: php artisan migrate --path=database/migrations/2026_12_24_120000_align_order_statuses_with_trsp.php --force
-- SQL alternative: select the application database, back it up, stop all web/queue/cron
-- writers, then run this entire file using a MySQL client supporting DELIMITER.
-- Requires routine privileges and InnoDB. Do not run individual UPDATE statements.
-- Existing orders (including deleted orders) are remapped by meaning, not by label alone.
-- Existing audit JSON stays untouched and is tagged legacy_current_v1.
-- Return remains available at ID 8. Re-running an aligned database does not remap it.
-- This alternative does not register a Laravel migration; the later migration is idempotent.

DELIMITER $$
CREATE PROCEDURE trsp_align_order_statuses_20261224()
BEGIN
    DECLARE old_mode TEXT;
    DECLARE master_count INT DEFAULT 0;
    DECLARE legacy_count INT DEFAULT 0;
    DECLARE aligned_count INT DEFAULT 0;
    DECLARE invalid_count INT DEFAULT 0;
    DECLARE order_count BIGINT DEFAULT 0;
    DECLARE has_logs INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        IF old_mode IS NOT NULL THEN
            SET SESSION sql_mode = old_mode;
        END IF;
        DROP TEMPORARY TABLE IF EXISTS trsp_status_map_20261224;
        DROP TEMPORARY TABLE IF EXISTS trsp_status_orders_20261224;
        RESIGNAL;
    END;

    SET old_mode = @@SESSION.sql_mode;
    SELECT COUNT(*) INTO invalid_count FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('orders', 'order_statuses') AND ENGINE = 'InnoDB';
    IF invalid_count <> 2 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Both orders and order_statuses must exist and use InnoDB';
    END IF;
    SELECT COUNT(*) INTO invalid_count FROM information_schema.KEY_COLUMN_USAGE
        WHERE REFERENCED_TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'order_statuses';
    IF invalid_count <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Review status foreign keys before alignment';
    END IF;
    SELECT COUNT(*) INTO invalid_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'order_status_id' AND TABLE_NAME <> 'orders';
    IF invalid_count <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Review additional status references before alignment';
    END IF;

    CREATE TEMPORARY TABLE trsp_status_map_20261224 (
        old_id INT PRIMARY KEY, old_name VARCHAR(100), new_id INT, new_name VARCHAR(100)
    ) ENGINE=InnoDB;
    INSERT INTO trsp_status_map_20261224 VALUES
        (1, 'Pending', 0, 'Pending'),
        (2, 'Confirmed', 1, 'Confirmed Via Call'),
        (3, 'Packing', 2, 'Packaging'),
        (4, 'On the way', 3, 'On The Way'),
        (5, 'Cancelled', 5, 'Cancelled'),
        (6, 'Return', 8, 'Return'),
        (7, 'Completed', 4, 'Completed'),
        (8, 'Hold', 7, 'Hold'),
        (9, NULL, 6, 'Call Not Picked');

    SELECT COUNT(*) INTO master_count FROM order_statuses;
    SELECT COUNT(*) INTO legacy_count FROM order_statuses s JOIN trsp_status_map_20261224 m
        ON s.id = m.old_id AND LOWER(TRIM(s.name)) = LOWER(m.old_name);
    SELECT COUNT(*) INTO aligned_count FROM order_statuses s JOIN trsp_status_map_20261224 m
        ON s.id = m.new_id AND LOWER(TRIM(s.name)) = LOWER(m.new_name);
    SELECT COUNT(*) INTO order_count FROM orders;
    IF NOT ((master_count = 8 AND legacy_count = 8) OR
            (master_count = 9 AND aligned_count = 9) OR
            (master_count = 0 AND order_count = 0)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unknown/custom mapping; no orders were remapped';
    END IF;
    IF legacy_count = 8 AND master_count = 8 THEN
        SELECT COUNT(*) INTO invalid_count FROM orders o LEFT JOIN trsp_status_map_20261224 m
            ON o.order_status_id = m.old_id AND m.old_name IS NOT NULL WHERE m.old_id IS NULL;
    ELSE
        SELECT COUNT(*) INTO invalid_count FROM orders o LEFT JOIN trsp_status_map_20261224 m
            ON o.order_status_id = m.new_id WHERE m.new_id IS NULL;
    END IF;
    IF invalid_count <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'An order references an unknown status';
    END IF;

    -- MySQL DDL commits implicitly; add the audit discriminator before the data transaction.
    SELECT COUNT(*) INTO has_logs FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_logs';
    SELECT COUNT(*) INTO invalid_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_logs' AND COLUMN_NAME = 'status_scheme';
    IF has_logs = 1 AND invalid_count = 0 THEN
        ALTER TABLE order_logs ADD COLUMN status_scheme VARCHAR(32) NOT NULL DEFAULT 'legacy_current_v1';
    END IF;

    SET SESSION sql_mode = CONCAT_WS(',', NULLIF(old_mode, ''), 'NO_AUTO_VALUE_ON_ZERO');
    START TRANSACTION;
    -- Run with all application writers stopped, as required above.
    CREATE TEMPORARY TABLE trsp_status_orders_20261224 ENGINE=InnoDB AS
        SELECT id, order_status_id FROM orders;
    IF legacy_count = 8 AND master_count = 8 THEN
        UPDATE orders SET order_status_id = CASE order_status_id
            WHEN 1 THEN 0 WHEN 2 THEN 1 WHEN 3 THEN 2 WHEN 4 THEN 3
            WHEN 5 THEN 5 WHEN 6 THEN 8 WHEN 7 THEN 4 WHEN 8 THEN 7 END;
        SELECT COUNT(*) INTO invalid_count FROM orders o
            JOIN trsp_status_orders_20261224 saved ON saved.id = o.id
            JOIN trsp_status_map_20261224 m ON m.old_id = saved.order_status_id
            WHERE o.order_status_id <> m.new_id;
        IF invalid_count <> 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order verification failed; rolled back';
        END IF;
    END IF;
    IF aligned_count <> 9 OR master_count <> 9 THEN
        DELETE FROM order_statuses;
        INSERT INTO order_statuses (id, name, status, created_by, created_at, updated_at)
            SELECT new_id, new_name, 1, NULL, NOW(), NOW() FROM trsp_status_map_20261224 ORDER BY new_id;
    END IF;
    SELECT COUNT(*) INTO aligned_count FROM order_statuses s JOIN trsp_status_map_20261224 m
        ON s.id = m.new_id AND s.name = m.new_name;
    IF aligned_count <> 9 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status insertion failed; rolled back';
    END IF;
    COMMIT;
    SET SESSION sql_mode = old_mode;
    DROP TEMPORARY TABLE trsp_status_map_20261224;
    DROP TEMPORARY TABLE trsp_status_orders_20261224;
END$$
CALL trsp_align_order_statuses_20261224()$$
DROP PROCEDURE trsp_align_order_statuses_20261224$$
DELIMITER ;
