-- Migration: 20260808230000_create_onu_alerts_and_config
-- Purpose: OLT ONU alert log (in-app) and alert configuration for the automatic
--          OLT ONU status poller cron (every 5 minutes). When an ONU goes offline
--          caused by LOS (Onu Los deregist reason / offline_los state), the cron
--          raises a persistent open alert, fires the configured webhook (e.g.
--          Telegram) and optional SMS, and resolves the alert when the ONU comes
--          back online. Dedup: only one open alert per ONU at a time.
-- Safe: YES
-- Destructive: NO

CREATE TABLE onu_alerts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    olt_id INT UNSIGNED NOT NULL,
    pon_port INT UNSIGNED NOT NULL DEFAULT 1,
    onu_index INT UNSIGNED NOT NULL,
    ont_serial VARCHAR(32) NULL,
    subscriber_id INT UNSIGNED NULL,
    state VARCHAR(24) NOT NULL DEFAULT 'offline_los',
    raw_state VARCHAR(40) NULL,
    deregist_reason VARCHAR(255) NULL,
    message VARCHAR(500) NOT NULL DEFAULT '',
    status ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
    sent_at DATETIME NULL,
    resolved_at DATETIME NULL,
    resolved_by INT UNSIGNED NULL,
    resolve_reason VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_onu_alerts_status (status),
    KEY idx_onu_alerts_onu (olt_id, pon_port, onu_index),
    KEY idx_onu_alerts_created (created_at),
    CONSTRAINT fk_alert_olt FOREIGN KEY (olt_id) REFERENCES olt_devices(id) ON DELETE CASCADE,
    CONSTRAINT fk_alert_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE onu_alert_config (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    webhook_url VARCHAR(500) NOT NULL DEFAULT '',
    webhook_secret VARCHAR(255) NOT NULL DEFAULT '',
    webhook_enabled TINYINT(1) NOT NULL DEFAULT 0,
    sms_enabled TINYINT(1) NOT NULL DEFAULT 0,
    alert_recipients TEXT NULL,
    trigger_states VARCHAR(100) NOT NULL DEFAULT 'offline_los',
    poll_interval_minutes INT UNSIGNED NOT NULL DEFAULT 5,
    message_prefix VARCHAR(100) NOT NULL DEFAULT '',
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed the default alert configuration row.
INSERT INTO onu_alert_config (
    webhook_url, webhook_secret, webhook_enabled, sms_enabled,
    alert_recipients, trigger_states, poll_interval_minutes, message_prefix
) VALUES (
    '', '', 0, 0, NULL, 'offline_los', 5, ''
);
