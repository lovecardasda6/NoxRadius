-- Migration: 20260808235900_create_sms_blasts_table
-- Purpose: Record bulk SMS blasts sent to LOS-affected zones from the
--          LOS Subscribers page, so operators can see whether a zone was
--          already notified and whether each subscriber's number already
--          received the SMS after the last blast.
-- Safe: YES
-- Destructive: NO

CREATE TABLE sms_blasts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    zone_id INT UNSIGNED NULL,
    zone_code VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
    sent_count INT UNSIGNED NOT NULL DEFAULT 0,
    failed_count INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('sent', 'partial', 'failed') NOT NULL DEFAULT 'sent',
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_by INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_sms_blasts_zone (zone_code),
    KEY idx_sms_blasts_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
