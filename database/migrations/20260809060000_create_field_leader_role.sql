-- Migration: 20260809060000_create_field_leader_role
-- Purpose: Create the "field_leader" role for field technician personnel. A field
--          leader CARRIES and EXECUTES assigned tickets/tasks; tickets are created
--          by the branch admin. So the role mirrors the technician (staff) role:
--          tickets.view + tickets.process (no tickets.create / tickets.manage).
-- Safe: YES
-- Destructive: NO

-- Insert the field_leader role if it doesn't exist.
SET @roleId = (SELECT id FROM roles WHERE name = 'field_leader' AND deleted_at IS NULL LIMIT 1);
SET @sql = IF(@roleId IS NULL, '
    INSERT INTO roles (name, description, is_system, is_active, created_at, updated_at)
    VALUES (''field_leader'', ''Field leader (technician) — executes assigned tickets'', 1, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Grant the same permissions the technician (staff) role currently holds.
SET @roleId = (SELECT id FROM roles WHERE name = 'field_leader' AND deleted_at IS NULL LIMIT 1);
SET @staffId = (SELECT id FROM roles WHERE name = 'staff' AND deleted_at IS NULL LIMIT 1);

INSERT INTO role_permissions (role_id, permission)
SELECT @roleId, rp.permission
FROM role_permissions rp
WHERE rp.role_id = @staffId
  AND @roleId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp2
      WHERE rp2.role_id = @roleId AND rp2.permission = rp.permission
  );
