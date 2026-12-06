-- 002: remaining tables from the master prompt (section 18).
-- Conventions: money = BIGINT minor units; soft delete via deleted_at where listed; InnoDB; utf8mb4.
-- Insert-only tables (ledger/audit/webhook logs) must have UPDATE/DELETE revoked for the app DB user.

CREATE TABLE IF NOT EXISTS roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    label VARCHAR(120) NOT NULL,
    UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    UNIQUE KEY uq_permissions_code (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_profiles (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    avatar_url VARCHAR(500) NULL,
    country VARCHAR(2) NULL DEFAULT 'IN',
    notify_email TINYINT(1) NOT NULL DEFAULT 1,
    notify_whatsapp TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_sessions (
    id CHAR(64) PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    ip VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    last_seen_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    INDEX idx_sessions_user (user_id),
    CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS task_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_task_cat_slug (slug)
) ENGINE=InnoDB;

-- Records the evidence check for each submission (manual, API, or partner callback).
CREATE TABLE IF NOT EXISTS task_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    submission_id INT UNSIGNED NOT NULL,
    method ENUM('admin_manual','unique_token','partner_callback','api','survey_callback') NOT NULL,
    result ENUM('pending','passed','failed','needs_evidence') NOT NULL DEFAULT 'pending',
    evidence JSON NULL,
    verified_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_verifications_submission (submission_id),
    CONSTRAINT fk_verif_submission FOREIGN KEY (submission_id) REFERENCES task_submissions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS video_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL,
    UNIQUE KEY uq_video_cat_slug (slug)
) ENGINE=InnoDB;

-- provider + provider_video_id identify the embed. Only official embed providers are allowed.
CREATE TABLE IF NOT EXISTS videos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    provider ENUM('youtube','vimeo','dailymotion','facebook','instagram','tiktok','self_hosted','authorized_external') NOT NULL,
    provider_video_id VARCHAR(255) NULL,
    embed_url VARCHAR(500) NULL,
    thumbnail_url VARCHAR(500) NULL,
    duration_seconds INT UNSIGNED NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('draft','scheduled','published','disabled') NOT NULL DEFAULT 'draft',
    publish_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    INDEX idx_videos_status (status, publish_at),
    CONSTRAINT fk_videos_category FOREIGN KEY (category_id) REFERENCES video_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS video_history (
    user_id INT UNSIGNED NOT NULL,
    video_id INT UNSIGNED NOT NULL,
    position_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    watched_at DATETIME NOT NULL,
    PRIMARY KEY (user_id, video_id),
    CONSTRAINT fk_vh_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_vh_video FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Balance per named account (available/pending mirror). wallets stays the source for balances.
CREATE TABLE IF NOT EXISTS wallet_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    account_key VARCHAR(60) NOT NULL,
    balance_minor BIGINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_wallet_accounts (user_id, account_key),
    CONSTRAINT fk_wa_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deposits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(40) NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    amount_minor BIGINT UNSIGNED NOT NULL,
    provider VARCHAR(40) NOT NULL,
    provider_order_id VARCHAR(120) NULL,
    status ENUM('created','paid','failed','refunded') NOT NULL DEFAULT 'created',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_deposits_reference (reference),
    CONSTRAINT fk_deposits_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS referral_codes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    code VARCHAR(32) NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_referral_code (code),
    UNIQUE KEY uq_referral_user (user_id),
    CONSTRAINT fk_refcode_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS referrals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referrer_id INT UNSIGNED NOT NULL,
    referred_user_id INT UNSIGNED NOT NULL,
    status ENUM('pending','qualified','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_referred_once (referred_user_id),
    CONSTRAINT fk_ref_referrer FOREIGN KEY (referrer_id) REFERENCES users(id),
    CONSTRAINT fk_ref_referred FOREIGN KEY (referred_user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS referral_commissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referral_id INT UNSIGNED NOT NULL,
    reference VARCHAR(120) NOT NULL,
    amount_minor BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_commission_reference (reference),
    CONSTRAINT fk_commission_referral FOREIGN KEY (referral_id) REFERENCES referrals(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL,
    UNIQUE KEY uq_product_cat_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price_minor BIGINT UNSIGNED NOT NULL,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ad_networks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    provider ENUM('adsense','ad_manager','third_party','direct') NOT NULL,
    publisher_id VARCHAR(120) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ad_placements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slot_key VARCHAR(60) NOT NULL,
    label VARCHAR(120) NOT NULL,
    device ENUM('all','mobile','desktop') NOT NULL DEFAULT 'all',
    is_enabled TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_placement_slot (slot_key)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ad_campaigns (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    network_id INT UNSIGNED NULL,
    placement_id INT UNSIGNED NULL,
    creative_html TEXT NULL,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    status ENUM('draft','active','paused','ended') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_campaign_network FOREIGN KEY (network_id) REFERENCES ad_networks(id) ON DELETE SET NULL,
    CONSTRAINT fk_campaign_placement FOREIGN KEY (placement_id) REFERENCES ad_placements(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(60) NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_notifications_user (user_id, read_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subject VARCHAR(200) NOT NULL,
    status ENUM('open','pending','closed') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_ticket_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT UNSIGNED NOT NULL,
    author_id INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_msg_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS automation_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    trigger_key VARCHAR(60) NOT NULL,
    schedule_cron VARCHAR(60) NULL,
    action_key VARCHAR(60) NOT NULL,
    config JSON NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 0,
    max_retries TINYINT UNSIGNED NOT NULL DEFAULT 3,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS automation_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rule_id INT UNSIGNED NOT NULL,
    status ENUM('success','failed','skipped') NOT NULL,
    attempt TINYINT UNSIGNED NOT NULL DEFAULT 1,
    message TEXT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_autolog_rule FOREIGN KEY (rule_id) REFERENCES automation_rules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ai_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider VARCHAR(60) NOT NULL,
    model VARCHAR(120) NULL,
    api_key_encrypted VARBINARY(512) NULL,
    monthly_token_limit BIGINT UNSIGNED NOT NULL DEFAULT 0,
    is_enabled TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ai_usage_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ai_setting_id INT UNSIGNED NULL,
    actor_id INT UNSIGNED NULL,
    feature VARCHAR(60) NOT NULL,
    tokens_used INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_ai_usage_setting FOREIGN KEY (ai_setting_id) REFERENCES ai_settings(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fraud_alerts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    rule_key VARCHAR(80) NOT NULL,
    severity ENUM('low','medium','high') NOT NULL,
    details JSON NULL,
    status ENUM('open','reviewed','dismissed') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL,
    INDEX idx_fraud_status (status, severity),
    CONSTRAINT fk_fraud_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS website_settings (
    setting_key VARCHAR(120) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    level VARCHAR(20) NOT NULL,
    message VARCHAR(500) NOT NULL,
    context JSON NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_system_logs_level (level, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS backup_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    file_path VARCHAR(500) NOT NULL,
    size_bytes BIGINT UNSIGNED NULL,
    status ENUM('success','failed') NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;
