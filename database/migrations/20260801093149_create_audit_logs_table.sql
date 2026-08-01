-- Migration: 20260801093149_create_audit_logs_table
-- Purpose: Create audit_logs table to record all employee/branch changes
-- Safe: YES
-- Destructive: NO

CREATE TABLE audit_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    username VARCHAR(50) NOT NULL DEFAULT '',
    module VARCHAR(50) NOT NULL DEFAULT 'employees',
    action ENUM('add', 'update', 'delete') NOT NULL,
    description VARCHAR(500) NOT NULL DEFAULT '',
    prev_record TEXT NULL,
    new_record TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_user (user_id),
    KEY idx_audit_module (module),
    KEY idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
