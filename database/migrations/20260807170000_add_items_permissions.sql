-- Migration: 20260807170000_add_items_permissions
-- Purpose: Grant items.view / items.manage permissions to the seeded staff and
--          viewer roles so the Items & Services (masterfile) module can be used
--          with role-based access control. Conditional / idempotent; safe to re-run.
-- Safe: YES
-- Destructive: NO

SET @staffId = (SELECT id FROM roles WHERE name = 'staff' AND deleted_at IS NULL LIMIT 1);
SET @viewerId = (SELECT id FROM roles WHERE name = 'viewer' AND deleted_at IS NULL LIMIT 1);

INSERT INTO role_permissions (role_id, permission)
SELECT @staffId, p.permission
FROM (SELECT 'items.view' AS permission UNION ALL SELECT 'items.manage') AS p
WHERE @staffId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = @staffId AND rp.permission = p.permission
  );

INSERT INTO role_permissions (role_id, permission)
SELECT @viewerId, 'items.view'
WHERE @viewerId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = @viewerId AND rp.permission = 'items.view'
  );
