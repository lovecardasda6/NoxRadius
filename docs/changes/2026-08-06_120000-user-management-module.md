# Change — User Management Module

- **Date:** 2026-08-06
- **Change ID:** NXR-20260806-120000
- **Type:** Feature (System / Users)
- **References:** NXR-20260806-120000 (walkthrough)

## Summary

Added a full User Management module: admin can create, edit, deactivate (status), soft-delete, and reset passwords for system accounts, with audit logging and protection against account lockouts. This is the first building block of the system's authorization/authentication focus.

## Files Created

- `database/migrations/20260806120000_add_audit_columns_to_users.sql`
- `pages/users/index.php`
- `ajax/users/save.php`
- `ajax/users/delete.php`
- `tests/test_users_20260806_120000.php`

## Files Modified

- `helpers/auth.php` — added `users.view`, `users.manage` permission map entries.
- `login.php` — login query now excludes soft-deleted users (`AND deleted_at IS NULL`).
- `assets/js/crud.js` — added `CRUD.initUsers`.
- `templates/partials/sidebar.php` — added System → Users link (gated by `users.view`).

## Migrations Added

- `20260806120000_add_audit_columns_to_users.sql` (safe, non-destructive, idempotent/conditional).

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. `users.view`/`users.manage` are additive; existing auth behavior is preserved (`login_id` not altered, only the login query tightened).

## Security Implications

- **Positive:** audit trail for account changes, least-privilege permission mapping (`staff`/`viewer` get view only), self-account protection, last-active-admin protection, password hashing with bcrypt default, CSRF + permission guards on every endpoint.
- **Caution:** this is the single point of control for system access; misuse of an admin account is now the primary exposure.

## Rollback Requirements

- Reverting requires: reverting the migration + code files (page, ajax, sidebar, crud.js, auth map, login filter) and MySQL connection if the earlier audit-column migration already supplied the columns. Soft-deleted users are restorable, but hard-delete is not done.

## Verification

- `php -l` clean.
- `tests/test_users_20260806_120000.php` — 46 passed, 0 failed.
- `tests/test_auth_audit_20260201_093649.php` — 59 passed, 0 failed (regression).

## Follow-ups

- Self password change; session timeout / lockout; database-driven permissions.