-- Migration 004: resellers, cart, deposits and payment webhook log.
-- Run after 001, 002 and 003.

USE gsm_service_hub;

CREATE TABLE IF NOT EXISTS reseller_profiles (
    user_id        BIGINT UNSIGNED PRIMARY KEY,
    business_name  VARCHAR(150) NOT NULL,
    status         ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
    applied_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at     DATETIME NULL,
    decided_by     BIGINT UNSIGNED NULL,
    INDEX idx_reseller_status (status, applied_at),
    CONSTRAINT fk_reseller_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reseller_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS carts (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     BIGINT UNSIGNED NOT NULL,
    updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_carts_user (user_id),
    CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id     BIGINT UNSIGNED NOT NULL,
    product_id  BIGINT UNSIGNED NOT NULL,
    quantity    INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_cart_product (cart_id, product_id),
    CONSTRAINT fk_ci_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    CONSTRAINT fk_ci_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT chk_ci_qty CHECK (quantity BETWEEN 1 AND 10)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deposits (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           BIGINT UNSIGNED NOT NULL,
    amount            DECIMAL(12,2) NOT NULL,
    method            ENUM('manual','gateway') NOT NULL,
    status            ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reference         VARCHAR(40) NOT NULL,
    utr               VARCHAR(40) NULL,
    rejection_reason  VARCHAR(255) NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at        DATETIME NULL,
    decided_by        BIGINT UNSIGNED NULL,
    UNIQUE KEY uq_deposits_reference (reference),
    INDEX idx_deposits_status (status, created_at),
    CONSTRAINT fk_deposits_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_deposits_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT chk_deposits_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- Every webhook delivery is stored once. The unique key makes redeliveries harmless.
CREATE TABLE IF NOT EXISTS payment_webhooks (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider     VARCHAR(20) NOT NULL,
    event_id     VARCHAR(120) NOT NULL,
    event_type   VARCHAR(80) NOT NULL,
    payload      MEDIUMTEXT NOT NULL,
    processed    TINYINT(1) NOT NULL DEFAULT 0,
    received_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_webhook_event (provider, event_id)
) ENGINE=InnoDB;
