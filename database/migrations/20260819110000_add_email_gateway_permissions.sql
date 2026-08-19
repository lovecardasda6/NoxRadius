-- Add email_gateway permissions to existing roles
INSERT IGNORE INTO role_permissions (role_id, permission)
SELECT r.id, p.permission
FROM roles r
CROSS JOIN (
    SELECT 'email_gateway.view' AS permission
    UNION ALL
    SELECT 'email_gateway.manage'
) p
WHERE r.name IN ('admin', 'super_admin')
  AND r.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission = p.permission
  );
