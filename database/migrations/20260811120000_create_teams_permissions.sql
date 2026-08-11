-- Migration: 20260811120000_create_teams_permissions
-- Purpose: Introduce the "teams" module permissions.
--          - teams.view  : see the team leader dashboard (team + members + workload map).
--          - teams.manage: manage team assignments (future administration UI).
--          Grants:
--            teams.view   -> staff, field_leader, technician  (admin is covered by its '*' wildcard)
--            teams.manage -> staff                             (admin is covered by its '*' wildcard)
--          Grants are idempotent (INSERT ... SELECT ... WHERE NOT EXISTS).
-- Safe: YES
-- Destructive: NO

INSERT INTO role_permissions (role_id, permission)
SELECT r.id, 'teams.view'
FROM roles r
WHERE r.name IN ('staff', 'field_leader', 'technician')
  AND r.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission = 'teams.view'
  );

INSERT INTO role_permissions (role_id, permission)
SELECT r.id, 'teams.manage'
FROM roles r
WHERE r.name = 'staff'
  AND r.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission = 'teams.manage'
  );
