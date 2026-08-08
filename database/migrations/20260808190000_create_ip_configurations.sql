-- Migration: 20260808190000_create_ip_configurations
-- Purpose: Create the ip_configurations table for the Main > Internal > IP Configuration
--          tab and grant internal.view / internal.manage permissions to the seeded
--          staff and viewer roles.
-- Safe: YES
-- Destructive: NO

CREATE TABLE ip_configurations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cidr VARCHAR(64) NOT NULL,
    notes TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_ip_config_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @staffId = (SELECT id FROM roles WHERE name = 'staff' AND deleted_at IS NULL LIMIT 1);
SET @viewerId = (SELECT id FROM roles WHERE name = 'viewer' AND deleted_at IS NULL LIMIT 1);

INSERT INTO role_permissions (role_id, permission)
SELECT @staffId, p.permission
FROM (SELECT 'internal.view' AS permission UNION ALL SELECT 'internal.manage') AS p
WHERE @staffId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = @staffId AND rp.permission = p.permission
  );

INSERT INTO role_permissions (role_id, permission)
SELECT @viewerId, 'internal.view'
WHERE @viewerId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = @viewerId AND rp.permission = 'internal.view'
  );
