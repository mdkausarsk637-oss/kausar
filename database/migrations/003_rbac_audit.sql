-- Migration 003: roles, permissions, audit log and seed data.
-- Run after 001 and 002.

USE gsm_service_hub;

CREATE TABLE IF NOT EXISTS audit_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id    BIGINT UNSIGNED NULL,
    action      VARCHAR(80) NOT NULL,
    entity      VARCHAR(60) NOT NULL,
    entity_id   BIGINT UNSIGNED NULL,
    details     VARCHAR(500) NULL,
    ip_address  VARCHAR(45) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_entity (entity, entity_id),
    INDEX idx_audit_actor (actor_id, created_at),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (name) VALUES
    ('Super Admin'), ('Administrator'), ('Order Manager'),
    ('Product Manager'), ('Finance Manager'), ('Support Manager'), ('Staff Member');

INSERT IGNORE INTO permissions (name) VALUES
    ('view_dashboard'), ('manage_products'), ('manage_orders'), ('manage_customers'),
    ('manage_wallets'), ('manage_payments'), ('manage_resellers'), ('manage_suppliers'),
    ('manage_content'), ('manage_settings'), ('view_reports'), ('manage_staff');

-- Super Admin gets every permission.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.name = 'Super Admin';

-- Order Manager: dashboard, orders, customers, reports.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
 WHERE r.name = 'Order Manager'
   AND p.name IN ('view_dashboard','manage_orders','manage_customers','view_reports');

-- Finance Manager: dashboard, wallets, payments, reports.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
 WHERE r.name = 'Finance Manager'
   AND p.name IN ('view_dashboard','manage_wallets','manage_payments','view_reports');
