# Change — Authorization, Branches, Employees & Audit Log

- **Date:** 2026-08-01
- **Change ID:** NXR-20260801-093649
- **Type:** New feature (authorization, branch/employee management, audit trail)

## Summary

Implemented role-based authorization (admin/staff/viewer), branch management, employee management with branch assignment, and an append-only audit log recording every change (action add/update/delete, description, prev/new record, actor, timestamp).

## Files

- **New:** 3 migrations, `helpers/audit.php`, sidebar/topbar partials, `pages/branches`, `pages/employees`, `pages/audit`, 4 AJAX endpoints, `assets/js/crud.js`, test, docs
- **Modified:** `helpers/auth.php`, `dashboard.php`, `seeder.php`, `assets/css/dashboard.css`, guidelines (Sections 15 & 16), `structure.md`

## Database

- New tables: `branches`, `employees`, `audit_logs` (applied via migration.php)
- Seeder now adds `staff` / `staff123` and `viewer` / `viewer123`

## Verification

- `php -l` clean on all touched PHP files
- `tests/test_auth_audit_20260801_093649.php` — 57 assertions passing
