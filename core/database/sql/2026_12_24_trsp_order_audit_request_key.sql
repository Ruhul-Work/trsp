-- TRSP order audit/payment replay protection; 2026-12-24.
-- Preferred: php artisan migrate --path=database/migrations/2026_12_24_130000_add_order_audit_request_key.php --force
-- Alternative: select the application MySQL database, back it up, stop application writers,
-- then execute this entire file in a client supporting DELIMITER. Requires routine privileges.
-- All affected tables must already be InnoDB. No payment/history backfill is performed.
DELIMITER $$
CREATE PROCEDURE trsp_order_audit_key_20261224()
BEGIN
    DECLARE table_count INT;
    DECLARE column_count INT;
    DECLARE index_count INT;
    SELECT COUNT(*) INTO table_count FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'InnoDB'
        AND TABLE_NAME IN ('orders','orders_items','stocks','products','order_transactions','order_logs','pending_stock_updates');
    IF table_count <> 7 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order correctness requires seven InnoDB tables; review engines first';
    END IF;
    SELECT COUNT(*) INTO column_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_logs' AND COLUMN_NAME = 'request_key';
    IF column_count = 0 THEN
        ALTER TABLE order_logs ADD COLUMN request_key CHAR(36) NULL;
    END IF;
    SELECT COUNT(*) INTO index_count FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_logs' AND INDEX_NAME = 'order_logs_request_key_unique';
    IF index_count = 0 THEN
        ALTER TABLE order_logs ADD UNIQUE INDEX order_logs_request_key_unique (request_key);
    END IF;
END$$
CALL trsp_order_audit_key_20261224()$$
DROP PROCEDURE trsp_order_audit_key_20261224$$
DELIMITER ;
