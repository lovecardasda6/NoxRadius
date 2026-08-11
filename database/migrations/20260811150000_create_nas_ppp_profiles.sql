-- Migration: 20260811150000_create_nas_ppp_profiles
-- Purpose: Create a table for MikroTik PPP profiles tied to a NAS device.
--          Each profile holds the settings that map to /ppp profile in RouterOS
--          grouped as General, Protocol, Limits, Queue, Up, Down tabs. These are
--          stored here so the future direct-injection worker can push the PPP
--          secret with the matching profile into the device.
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS nas_ppp_profiles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nas_id INT UNSIGNED NOT NULL,
    name VARCHAR(64) NOT NULL,
    local_address VARCHAR(128) NULL,
    remote_address VARCHAR(128) NULL,
    dns_server VARCHAR(255) NULL,
    only_one VARCHAR(16) NULL,
    rate_limit VARCHAR(64) NULL,
    protocol VARCHAR(16) NULL,
    use_compression VARCHAR(16) NULL,
    use_encryption VARCHAR(16) NULL,
    use_mpls VARCHAR(16) NULL,
    use_vjcomp VARCHAR(16) NULL,
    use_upnp VARCHAR(16) NULL,
    bridge VARCHAR(64) NULL,
    session_timeout VARCHAR(32) NULL,
    idle_timeout VARCHAR(32) NULL,
    queue_type VARCHAR(64) NULL,
    insert_queue_before VARCHAR(64) NULL,
    on_up TEXT NULL,
    on_down TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_nas_ppp_profiles_nas (nas_id),
    KEY idx_nas_ppp_profiles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
