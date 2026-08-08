-- Migration: 20260808234000_create_db_backups
-- Purpose: Registry of database backup snapshots produced from the System >
--          Database Backup menu. Each row tracks the on-disk dump file, its
--          size, the number of tables captured, the source database driver
--          (mysql / sqlite), and the run status. Soft-delete + audit columns.
-- Safe: YES
-- Destructive: NO

CREATE TABLE db_backups (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT UNSIGNED NOT NULL DEFAULT 0,
    table_count INT UNSIGNED NOT NULL DEFAULT 0,
    format VARCHAR(12) NOT NULL DEFAULT 'mysql',
    status ENUM('success', 'failed') NOT NULL DEFAULT 'success',
    notes VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_db_backups_created (created_at),
    KEY idx_db_backups_status (status),
    KEY idx_db_backups_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
