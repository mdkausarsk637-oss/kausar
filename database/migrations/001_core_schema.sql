-- SOCIAL REWARD PRO core schema (MySQL 8, utf8mb4). Money is stored in minor units (paise) as integers.
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(20) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','moderator','support','admin','super_admin') NOT NULL DEFAULT 'user',
    status ENUM('active','suspended') NOT NULL DEFAULT 'active',
    upi_id VARCHAR(256) NULL,
    email_verified_at DATETIME NULL,
    email_verify_hash CHAR(64) NULL,
    password_reset_hash CHAR(64) NULL,
    password_reset_expires_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    UNIQUE KEY uq_users_email (email),
    INDEX idx_users_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NULL,
    success TINYINT(1) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_login_email_time (email, created_at),
    CONSTRAINT fk_login_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    available_minor BIGINT NOT NULL DEFAULT 0,
    pending_minor BIGINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_wallets_user (user_id),
    CONSTRAINT chk_wallet_available CHECK (available_minor >= 0),
    CONSTRAINT chk_wallet_pending CHECK (pending_minor >= 0),
    CONSTRAINT fk_wallet_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Insert-only. Never UPDATE or DELETE rows here.
CREATE TABLE IF NOT EXISTS wallet_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(120) NOT NULL,
    wallet_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    type ENUM('task_reward','referral_reward','deposit','withdrawal','refund','admin_adjustment','reversal') NOT NULL,
    meta JSON NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_wallet_tx_reference (reference),
    INDEX idx_wallet_tx_user (user_id, id),
    CONSTRAINT fk_wallet_tx_wallet FOREIGN KEY (wallet_id) REFERENCES wallets(id),
    CONSTRAINT fk_wallet_tx_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Insert-only double-entry legs. Each reference's debits equal its credits.
CREATE TABLE IF NOT EXISTS ledger_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(120) NOT NULL,
    account VARCHAR(120) NOT NULL,
    debit_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
    credit_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    INDEX idx_ledger_reference (reference),
    INDEX idx_ledger_account (account)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    instructions TEXT NULL,
    reward_minor BIGINT UNSIGNED NOT NULL,
    budget_minor BIGINT UNSIGNED NULL,
    spent_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
    max_participants INT UNSIGNED NOT NULL DEFAULT 100,
    current_participants INT UNSIGNED NOT NULL DEFAULT 0,
    starts_at DATETIME NULL,
    expires_at DATETIME NULL,
    status ENUM('draft','published','paused','archived') NOT NULL DEFAULT 'draft',
    verification_method ENUM('admin_manual') NOT NULL DEFAULT 'admin_manual',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    INDEX idx_tasks_status (status, expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS task_submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    proof TEXT NOT NULL,
    status ENUM('submitted','approved','rejected') NOT NULL DEFAULT 'submitted',
    review_note VARCHAR(500) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_submission_once (task_id, user_id),
    INDEX idx_submissions_user_time (user_id, created_at),
    INDEX idx_submissions_status (status),
    CONSTRAINT fk_sub_task FOREIGN KEY (task_id) REFERENCES tasks(id),
    CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS withdrawal_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(40) NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    amount_minor BIGINT UNSIGNED NOT NULL,
    fee_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
    upi_id VARCHAR(256) NOT NULL,
    status ENUM('pending','under_review','approved','processing','completed','rejected','failed','reversed') NOT NULL,
    provider_reference VARCHAR(120) NULL,
    reason VARCHAR(500) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_withdrawal_reference (reference),
    INDEX idx_withdrawal_user_status (user_id, status),
    CONSTRAINT fk_withdrawal_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_webhooks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider VARCHAR(40) NOT NULL,
    event_id VARCHAR(120) NOT NULL,
    reference VARCHAR(120) NULL,
    signature_valid TINYINT(1) NOT NULL,
    payload JSON NOT NULL,
    created_at DATETIME NOT NULL,
    processed_at DATETIME NULL,
    UNIQUE KEY uq_webhook_event (provider, event_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT NULL,
    image_url VARCHAR(500) NULL,
    price_minor BIGINT UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(40) NOT NULL,
    user_id INT UNSIGNED NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_notes VARCHAR(500) NULL,
    total_minor BIGINT UNSIGNED NOT NULL,
    status ENUM('new','confirmed','fulfilled','cancelled') NOT NULL DEFAULT 'new',
    whatsapp_number VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_order_reference (reference),
    CONSTRAINT fk_order_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS whatsapp_routes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(20) NOT NULL,
    product_id INT UNSIGNED NULL,
    category_id INT UNSIGNED NULL,
    region VARCHAR(60) NULL,
    priority INT NOT NULL DEFAULT 100,
    hours_start TIME NULL,
    hours_end TIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(60) NOT NULL,
    target_id VARCHAR(60) NOT NULL,
    details JSON NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_audit_target (target_type, target_id),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB;
