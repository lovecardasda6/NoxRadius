-- Migration: 20261217113254_create_acs_tr069_tables
-- Purpose: Create the TR-069 (CWMP) Auto Configuration Server (ACS) tables:
--          1. acs_devices    : CPE/ONU devices that have sent an Inform to the ACS.
--          2. acs_parameters : last known parameter values reported by each device.
--          3. acs_tasks      : queue of CWMP RPCs to execute on the next session.
--          4. acs_events     : append-only log of Inform events and ACS actions.
-- Affected tables: acs_devices, acs_parameters, acs_tasks, acs_events
-- Rollback: DROP the four tables (only when explicitly approved; data history is append-only).
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS acs_devices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    oui VARCHAR(8) NOT NULL DEFAULT '000000',
    product_class VARCHAR(64) NOT NULL DEFAULT 'Unknown',
    serial_number VARCHAR(64) NOT NULL,
    manufacturer VARCHAR(128) NULL,
    model_name VARCHAR(128) NULL,
    software_version VARCHAR(128) NULL,
    hardware_version VARCHAR(128) NULL,
    connection_request_url VARCHAR(255) NULL,
    connection_request_username VARCHAR(128) NULL,
    connection_request_password VARCHAR(128) NULL,
    last_ip VARCHAR(45) NULL,
    last_inform_at DATETIME NULL,
    last_contact_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_acs_devices_identity (oui, product_class, serial_number),
    KEY idx_acs_devices_serial (serial_number),
    KEY idx_acs_devices_last_contact (last_contact_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acs_parameters (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id INT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    value TEXT NULL,
    data_type VARCHAR(50) NULL,
    writable TINYINT(1) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_acs_parameters_device_name (device_id, name),
    KEY idx_acs_parameters_name (name),
    CONSTRAINT fk_acs_parameters_device FOREIGN KEY (device_id) REFERENCES acs_devices (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acs_tasks (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id INT UNSIGNED NOT NULL,
    task_type VARCHAR(32) NOT NULL,
    payload TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    command_key VARCHAR(128) NULL,
    result TEXT NULL,
    last_error TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    sent_at DATETIME NULL,
    completed_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_acs_tasks_device_status (device_id, status, id),
    KEY idx_acs_tasks_status (status),
    CONSTRAINT fk_acs_tasks_device FOREIGN KEY (device_id) REFERENCES acs_devices (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acs_events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id INT UNSIGNED NOT NULL,
    event_code VARCHAR(16) NULL,
    event_name VARCHAR(64) NULL,
    command_key VARCHAR(128) NULL,
    message_type VARCHAR(64) NULL,
    payload TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_acs_events_device_time (device_id, created_at),
    CONSTRAINT fk_acs_events_device FOREIGN KEY (device_id) REFERENCES acs_devices (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
