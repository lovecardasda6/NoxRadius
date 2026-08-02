-- Migration: 20260802071610_create_sms_gateway_tables
-- Purpose: Create SMS Gateway configuration and message log tables for the
--          Traccar SMS Gateway integration (System > SMS Gateway module).
-- Safe: YES
-- Destructive: NO

CREATE TABLE sms_gateway_config (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    gateway_name VARCHAR(100) NOT NULL DEFAULT 'Traccar SMS Gateway',
    gateway_url VARCHAR(500) NOT NULL DEFAULT '',
    auth_token VARCHAR(255) NOT NULL DEFAULT '',
    username VARCHAR(150) NOT NULL DEFAULT '',
    password VARCHAR(255) NOT NULL DEFAULT '',
    sms_template TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sms_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('sent', 'failed') NOT NULL DEFAULT 'sent',
    response TEXT NULL,
    error_message TEXT NULL,
    sent_by INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_sms_logs_recipient (recipient),
    KEY idx_sms_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
