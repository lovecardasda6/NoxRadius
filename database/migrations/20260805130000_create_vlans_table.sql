-- Migration: 20260805130000_create_vlans_table
-- Purpose: Dedicated VLAN table to manage the VLAN-ID inventory used across the network (e.g. management, customer/user VLANs).
-- Safe: YES
-- Destructive: NO
-- Notes: Includes the record-audit/soft-delete columns per Section 17 of _appendable_guidelines.md.

CREATE TABLE vlans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    vlan_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL DEFAULT '',
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vlans_id (vlan_id),
    KEY idx_vlans_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
