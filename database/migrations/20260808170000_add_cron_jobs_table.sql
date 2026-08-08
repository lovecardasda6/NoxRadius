-- Migration: 20260808170000_add_cron_jobs_table
-- Purpose: Create the cron_jobs table for user-defined cron jobs (System > CRON Job).
--          Users with the manage permission can define their own CLI commands, schedule
--          hints and enable/disable toggles, and run them on demand alongside the
--          built-in cron scripts.
-- Safe: YES
-- Destructive: NO

CREATE TABLE cron_jobs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    job_name VARCHAR(100) NOT NULL,
    command TEXT NOT NULL,
    schedule VARCHAR(150) NOT NULL DEFAULT '',
    description VARCHAR(255) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_cron_jobs_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
