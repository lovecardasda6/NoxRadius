-- Migration: 20260803155452_create_olt_devices
-- Purpose: OLT management config for GPON OLTs (e.g. VSOL V1600GS-F), linked to a topology node.
-- Safe: YES
-- Destructive: NO

CREATE TABLE olt_devices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    node_id INT UNSIGNED NULL,
    model VARCHAR(100) NOT NULL DEFAULT '',
    management_ip VARCHAR(45) NOT NULL DEFAULT '',
    management_port INT UNSIGNED NULL,
    snmp_version VARCHAR(10) NOT NULL DEFAULT '2c',
    snmp_community VARCHAR(100) NULL,
    ssh_username VARCHAR(100) NULL,
    ssh_password VARCHAR(255) NULL,
    pon_port_count INT UNSIGNED NOT NULL DEFAULT 1,
    onu_max INT UNSIGNED NOT NULL DEFAULT 64,
    poller_enabled TINYINT(1) NOT NULL DEFAULT 0,
    last_polled_at DATETIME NULL,
    last_poll_error VARCHAR(500) NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NULL,
    updated_by INT NULL,
    deleted_at DATETIME NULL,
    deleted_by INT NULL,
    PRIMARY KEY (id),
    KEY idx_olt_node (node_id),
    KEY idx_olt_deleted (deleted_at),
    CONSTRAINT fk_olt_node FOREIGN KEY (node_id) REFERENCES nodes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
