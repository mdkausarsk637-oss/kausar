-- 003: completes the schema. Run after 001 and 002.
-- payout_records was in the spec (table 21) but missing from 001/002.

CREATE TABLE IF NOT EXISTS payout_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    withdrawal_id INT UNSIGNED NOT NULL,
    provider VARCHAR(40) NOT NULL,
    provider_payout_id VARCHAR(120) NULL,
    status ENUM('queued','processing','processed','failed','reversed') NOT NULL DEFAULT 'queued',
    amount_minor BIGINT UNSIGNED NOT NULL,
    raw_response JSON NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_payout_provider_id (provider, provider_payout_id),
    INDEX idx_payout_withdrawal (withdrawal_id),
    CONSTRAINT fk_payout_withdrawal FOREIGN KEY (withdrawal_id) REFERENCES withdrawal_requests(id)
) ENGINE=InnoDB;

-- Task columns the admin form needs. Categories table comes from 002.
ALTER TABLE tasks
    ADD COLUMN category_id INT UNSIGNED NULL AFTER id,
    ADD COLUMN campaign_owner VARCHAR(160) NULL,
    ADD COLUMN terms TEXT NULL,
    ADD CONSTRAINT fk_tasks_category FOREIGN KEY (category_id) REFERENCES task_categories(id) ON DELETE SET NULL;

ALTER TABLE products
    ADD CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL;
