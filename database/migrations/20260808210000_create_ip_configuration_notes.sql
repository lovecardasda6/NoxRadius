-- Migration: 20260808210000_create_ip_configuration_notes
-- Purpose: Add ordered, per-record notes to ip_configurations. Each note carries its
--          own CIDR notation, IP range from/to, and notes text, and can be re-ordered
--          via sort_order. Used by the Main > Internal > IP Configuration view page.
-- Safe: YES
-- Destructive: NO

CREATE TABLE ip_configuration_notes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_configuration_id INT UNSIGNED NOT NULL,
    cidr VARCHAR(64) NOT NULL,
    ip_range_from VARCHAR(45) NULL,
    ip_range_to VARCHAR(45) NULL,
    notes TEXT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_ipcfg_note_parent (ip_configuration_id, sort_order),
    KEY idx_ipcfg_note_deleted (deleted_at),
    CONSTRAINT fk_ipcfg_note_parent
        FOREIGN KEY (ip_configuration_id) REFERENCES ip_configurations(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
