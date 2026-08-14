-- Migration: 20260814160500_create_payments_permissions
-- Purpose: Introduce the "payments" module permissions for cash collection by
--          field technicians and its reconciliation by the office.
--          - payments.collect    : field_leader + technician (record payments
--                                  in the tech portal, see their own totals).
--          - payments.reconcile  : staff (see all technician payments, filter
--                                  by technician + date, acknowledge cash
--                                  hand-over "Payment Received").
--          Admin is covered by its '*' wildcard. Grants are idempotent.
-- Safe: YES
-- Destructive: NO

INSERT INTO role_permissions (role_id, permission)
SELECT r.id, 'payments.collect'
FROM roles r
WHERE r.name IN ('field_leader', 'technician')
  AND r.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission = 'payments.collect'
  );

INSERT INTO role_permissions (role_id, permission)
SELECT r.id, 'payments.reconcile'
FROM roles r
WHERE r.name = 'staff'
  AND r.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission = 'payments.reconcile'
  );
