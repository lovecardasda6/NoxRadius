-- Migration: 20260808160000_add_cron_jobs_module
-- Purpose: Create the cron_job_runs log table and grant cron_jobs.view / cron_jobs.manage
--          permissions to the seeded staff and viewer roles for the System > CRON Job module.
-- Safe: YES
-- Destructive: NO

CREATE TABLE cron_job_runs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    script_key VARCHAR(50) NOT NULL,
    script_name VARCHAR(100) NOT NULL,
    status ENUM('success', 'failed') NOT NULL DEFAULT 'success',
    output TEXT NULL,
    error_message VARCHAR(500) NULL,
    duration_ms INT UNSIGNED NULL,
    ran_by INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_cron_job_runs_script (script_key),
    KEY idx_cron_job_runs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @staffId = (SELECT id FROM roles WHERE name = 'staff' AND deleted_at IS NULL LIMIT 1);
SET @viewerId = (SELECT id FROM roles WHERE name = 'viewer' AND deleted_at IS NULL LIMIT 1);

INSERT INTO role_permissions (role_id, permission)
SELECT @staffId, p.permission
FROM (SELECT 'cron_jobs.view' AS permission UNION ALL SELECT 'cron_jobs.manage') AS p
WHERE @staffId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = @staffId AND rp.permission = p.permission
  );

INSERT INTO role_permissions (role_id, permission)
SELECT @viewerId, 'cron_jobs.view'
WHERE @viewerId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = @viewerId AND rp.permission = 'cron_jobs.view'
  );
