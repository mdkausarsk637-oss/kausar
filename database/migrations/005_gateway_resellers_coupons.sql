-- Migration 005: Razorpay order link, reseller price overrides, coupons.
-- Run once, after 001 through 004. The ALTER is not idempotent.

USE gsm_service_hub;

ALTER TABLE deposits
    ADD COLUMN gateway_order_id VARCHAR(40) NULL,
    ADD UNIQUE KEY uq_deposits_gateway_order (gateway_order_id);

CREATE TABLE IF NOT EXISTS reseller_prices (
    user_id     BIGINT UNSIGNED NOT NULL,
    product_id  BIGINT UNSIGNED NOT NULL,
    price       DECIMAL(12,2) NOT NULL,
    updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, product_id),
    CONSTRAINT fk_rp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT chk_rp_price CHECK (price >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS coupons (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(40) NOT NULL,
    type            ENUM('percent','fixed') NOT NULL,
    discount_value  DECIMAL(10,2) NOT NULL,
    min_order       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    product_id      BIGINT UNSIGNED NULL,
    max_uses        INT UNSIGNED NULL,
    used_count      INT UNSIGNED NOT NULL DEFAULT 0,
    starts_at       DATETIME NULL,
    ends_at         DATETIME NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_coupons_code (code),
    CONSTRAINT fk_coupons_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    CONSTRAINT chk_coupon_value CHECK (discount_value > 0 AND (type = 'fixed' OR discount_value <= 100)),
    CONSTRAINT chk_coupon_used CHECK (max_uses IS NULL OR used_count <= max_uses)
) ENGINE=InnoDB;

-- One redemption per customer per coupon, enforced by the primary key.
CREATE TABLE IF NOT EXISTS coupon_redemptions (
    coupon_id   BIGINT UNSIGNED NOT NULL,
    user_id     BIGINT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (coupon_id, user_id),
    CONSTRAINT fk_cr_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    CONSTRAINT fk_cr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
