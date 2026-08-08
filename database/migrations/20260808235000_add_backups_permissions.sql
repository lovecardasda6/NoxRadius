-- Migration: 20260808235000_add_backups_permissions
-- Purpose: Grant backups.view / backups.manage to the seeded staff role and
--          backups.view to the seeded viewer role so the Database Backup module
--          (System menu) works with role-based access control. Conditional /
--          idempotent; safe to re-run.
-- Safe: YES
-- Destructive: NO

SET @staffId = (SELECT id FROM roles WHERE name = 'staff' AND deleted_at IS NULL LIMIT 1);
SET @viewerId = (SELECT id FROM roles WHERE name = 'viewer' AND deleted_at IS NULL LIMIT 1);

INSERT INTO role_permissions (role_id, permission)
SELECT @staffId, p.permission
FROM (SELECT 'backups.view' AS permission UNION ALL SELECT 'backups.manage') AS p
WHERE @staffId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = @staffId AND rp.permission = p.permission
  );

INSERT INTO role_permissions (role_id, permission)
SELECT @viewerId, 'backups.view'
WHERE @viewerId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = @viewerId AND rp.permission = 'backups.view'
  );
