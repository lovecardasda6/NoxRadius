-- Migration: 20260806150000_technician_ticket_process
-- Purpose: Introduce two ticket permission capabilities — tickets.create (admin) and
--          tickets.process (technician). The seeded "staff" role is treated as the
--          technician role: it may PROCESS tickets (change status/priority/assignment)
--          but may NO LONGER CREATE or MANAGE them. Conditional / idempotent; safe to
--          re-run and never fails if the staff role is absent.
-- Safe: YES
-- Destructive: NO

SET @staffId = (SELECT id FROM roles WHERE name = 'staff' AND deleted_at IS NULL LIMIT 1);

-- Technicians may no longer create / manage (full edit + delete) tickets.
DELETE FROM role_permissions
WHERE permission = 'tickets.manage'
  AND role_id = @staffId;

-- Grant technicians the process capability (idempotent: PK = role_id + permission).
INSERT INTO role_permissions (role_id, permission)
SELECT @staffId, 'tickets.process'
WHERE @staffId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions
      WHERE role_id = @staffId AND permission = 'tickets.process'
  );

