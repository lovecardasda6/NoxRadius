-- Migration: 20260805150000_create_onu_config_tables
-- Purpose: Store per-ONU configuration for the ONU information / push-configuration page
--          (Networks > ONU Information). Holds the main ONU config snapshot, speed-profile /
--          service-port rows, ethernet port setups and WiFi SSID setups that can be pushed to
--          the target device. Device-facing values are persisted here and applied when a real
--          Telnet/SSH driver is available; the push endpoint records the last push time.
-- Safe: YES
-- Destructive: NO

CREATE TABLE onu_config (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    olt_id INT UNSIGNED NOT NULL,
    pon_port INT UNSIGNED NOT NULL,
    onu_index INT UNSIGNED NOT NULL,
    onu_type VARCHAR(50) NULL,
    config_preset VARCHAR(100) NULL,
    rx_signal DECIMAL(6,2) NULL,
    olt_rx_signal DECIMAL(6,2) NULL,
    distance INT UNSIGNED NULL,
    attached_vlan INT UNSIGNED NULL,
    onu_mode VARCHAR(50) NULL,
    tr069_profile VARCHAR(50) NULL,
    mgmt_ip VARCHAR(45) NULL,
    note TEXT NULL,
    last_pushed_at DATETIME NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_onu_cfg_key (olt_id, pon_port, onu_index),
    CONSTRAINT fk_onu_cfg_olt FOREIGN KEY (olt_id) REFERENCES olt_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE onu_service_ports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    olt_id INT UNSIGNED NOT NULL,
    pon_port INT UNSIGNED NOT NULL,
    onu_index INT UNSIGNED NOT NULL,
    service_port_id VARCHAR(20) NULL,
    cvlan INT UNSIGNED NULL,
    user_vlan INT UNSIGNED NULL,
    download VARCHAR(20) NULL,
    upload VARCHAR(20) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL,
    PRIMARY KEY (id),
    KEY idx_svc_key (olt_id, pon_port, onu_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE onu_ethernet_ports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    olt_id INT UNSIGNED NOT NULL,
    pon_port INT UNSIGNED NOT NULL,
    onu_index INT UNSIGNED NOT NULL,
    port_name VARCHAR(20) NULL,
    admin_state VARCHAR(10) NOT NULL DEFAULT 'Enabled',
    port_mode VARCHAR(20) NULL,
    dhcp VARCHAR(20) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL,
    PRIMARY KEY (id),
    KEY idx_eth_key (olt_id, pon_port, onu_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE onu_wifi_ssids (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    olt_id INT UNSIGNED NOT NULL,
    pon_port INT UNSIGNED NOT NULL,
    onu_index INT UNSIGNED NOT NULL,
    band VARCHAR(10) NULL,
    port_name VARCHAR(20) NULL,
    admin_state VARCHAR(10) NOT NULL DEFAULT 'Enabled',
    port_mode VARCHAR(20) NULL,
    ssid VARCHAR(64) NULL,
    dhcp VARCHAR(20) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL,
    PRIMARY KEY (id),
    KEY idx_wifi_key (olt_id, pon_port, onu_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;