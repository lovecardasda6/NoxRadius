-- Migration: 20260802075000_create_sms_templates_table
-- Purpose: Create reusable SMS message templates for the SMS Gateway module.
--          Templates provide predefined message bodies (max 160 chars) that can
--          be selected from the Compose Message form or managed from the
--          System > SMS Gateway page.
-- Safe: YES
-- Destructive: NO

CREATE TABLE sms_templates (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    template_name VARCHAR(100) NOT NULL,
    body VARCHAR(160) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_sms_templates_active (is_active),
    KEY idx_sms_templates_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
