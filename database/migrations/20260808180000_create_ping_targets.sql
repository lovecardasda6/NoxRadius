-- Migration: 20260808180000_create_ping_targets
-- Purpose: Create the ping_targets table for the Ping Monitor feature inside
--          System > CRON Job. Each row is a device to ping on an interval; when the
--          device state changes, the configured timeout/success command is executed.
-- Safe: YES
-- Destructive: NO

CREATE TABLE ping_targets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    target VARCHAR(255) NOT NULL,
    packet_count INT UNSIGNED NOT NULL DEFAULT 4,
    interval_seconds INT UNSIGNED NOT NULL DEFAULT 30,
    timeout_action TEXT NULL,
    success_action TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_status ENUM('unknown', 'online', 'offline') NOT NULL DEFAULT 'unknown',
    last_checked_at DATETIME NULL,
    last_change_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_ping_targets_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
