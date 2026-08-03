-- Migration: 20260803155454_create_onu_link_status
-- Purpose: Latest per-ONU link state reported by OLT polling / traps (online, offline_po, offline_los, offline_unknown).
-- Safe: YES
-- Destructive: NO

CREATE TABLE onu_link_status (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    olt_id INT UNSIGNED NOT NULL,
    pon_port INT UNSIGNED NOT NULL DEFAULT 1,
    onu_index INT UNSIGNED NOT NULL,
    ont_serial VARCHAR(32) NULL,
    state VARCHAR(24) NOT NULL DEFAULT 'offline_unknown',
    raw_state VARCHAR(40) NULL,
    last_seen DATETIME NULL,
    last_change DATETIME NULL,
    source VARCHAR(30) NOT NULL DEFAULT 'poller',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_link (olt_id, pon_port, onu_index),
    KEY idx_link_state (state),
    CONSTRAINT fk_link_olt FOREIGN KEY (olt_id) REFERENCES olt_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
