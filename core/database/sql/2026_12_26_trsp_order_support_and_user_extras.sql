-- TRSP role inheritance/user extras and Order support, 2026-12-26.
-- Preferred: php artisan migrate --path=database/migrations/2026_12_26_100000_add_order_support_and_user_extras.php --force
-- SQL alternative: back up/select the current application DB, stop writers, run this
-- entire file in a MySQL client supporting DELIMITER. Do not run against reference.
-- Legacy user_permission snapshots remain intact. Only extras outside the role are
-- inferred initially; overlapping historical grant intent cannot be recovered.
DELIMITER $$
CREATE PROCEDURE trsp_order_support_20261226()
BEGIN
    DECLARE found_count INT DEFAULT 0;
    DECLARE finished INT DEFAULT 0;
    DECLARE member_id BIGINT UNSIGNED;
    DECLARE stored_ids LONGTEXT;
    DECLARE common_ids LONGTEXT;
    DECLARE extra_ids LONGTEXT;
    DECLARE single_id VARCHAR(30);
    DECLARE separator_at INT;
    DECLARE members CURSOR FOR
        SELECT u.id, COALESCE(u.user_permission, ''), COALESCE(r.permissions, '')
        FROM users u LEFT JOIN role r ON r.id=u.user_role AND r.deleted_at IS NULL
        WHERE u.extra_permissions IS NULL ORDER BY u.id;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET finished=1;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT COUNT(*) INTO found_count FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('orders', 'users', 'order_logs') AND ENGINE='InnoDB';
    IF found_count <> 3 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Order support requires InnoDB users, orders and logs';
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='extra_permissions';
    IF found_count=0 THEN
        ALTER TABLE users ADD COLUMN extra_permissions JSON NULL;
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='support_user_id';
    IF found_count=0 THEN
        ALTER TABLE orders ADD COLUMN support_user_id BIGINT UNSIGNED NULL,
            ADD INDEX orders_support_user_id_index (support_user_id),
            ADD CONSTRAINT orders_support_user_id_foreign FOREIGN KEY (support_user_id) REFERENCES users(id) ON DELETE RESTRICT;
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='estimate_date';
    IF found_count=0 THEN
        ALTER TABLE orders ADD COLUMN estimate_date DATE NULL;
    END IF;
    SELECT COUNT(*) INTO found_count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='order_logs' AND COLUMN_NAME='reason';
    IF found_count=0 THEN
        ALTER TABLE order_logs ADD COLUMN reason TEXT NULL;
    END IF;

    START TRANSACTION;
    OPEN members;
    member_loop: LOOP
        FETCH members INTO member_id, stored_ids, common_ids;
        IF finished=1 THEN LEAVE member_loop; END IF;
        SET extra_ids=JSON_ARRAY();
        SET common_ids=REPLACE(common_ids, ' ', '');
        WHILE stored_ids<>'' DO
            SET separator_at=LOCATE(',', stored_ids);
            IF separator_at=0 THEN
                SET single_id=TRIM(stored_ids);
                SET stored_ids='';
            ELSE
                SET single_id=TRIM(SUBSTRING(stored_ids, 1, separator_at-1));
                SET stored_ids=SUBSTRING(stored_ids, separator_at+1);
            END IF;
            IF single_id REGEXP '^[0-9]+$' AND CAST(single_id AS UNSIGNED)>0
                AND FIND_IN_SET(single_id, common_ids)=0
                AND JSON_CONTAINS(extra_ids, single_id, '$')=0 THEN
                SET extra_ids=JSON_ARRAY_APPEND(extra_ids, '$', CAST(single_id AS UNSIGNED));
            END IF;
        END WHILE;
        UPDATE users SET extra_permissions=extra_ids WHERE id=member_id;
    END LOOP;
    CLOSE members;
    INSERT INTO permissions (module,name,slug,created_at,updated_at)
        SELECT 'Order','Support Assignment','backend/orders/assign-support',NOW(),NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Order' AND name='Support Assignment' AND deleted_at IS NULL);
    INSERT INTO permissions (module,name,slug,created_at,updated_at)
        SELECT 'Order','Support Notes','backend/orders/support-note',NOW(),NOW()
        WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE module='Order' AND name='Support Notes' AND deleted_at IS NULL);
    COMMIT;
END$$
CALL trsp_order_support_20261226()$$
DROP PROCEDURE trsp_order_support_20261226$$
DELIMITER ;
