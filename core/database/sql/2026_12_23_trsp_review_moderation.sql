-- Book review moderation, approved 2026-12-23.
-- Run once OR run the matching Laravel migration. Existing reviews remain published.
ALTER TABLE reviews
    ADD status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    ADD created_by BIGINT UNSIGNED NULL,
    ADD updated_by BIGINT UNSIGNED NULL,
    ADD deleted_by BIGINT UNSIGNED NULL,
    ADD deleted_at TIMESTAMP NULL,
    ADD INDEX reviews_status_index (status);
