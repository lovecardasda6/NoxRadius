# Walkthrough — User Management Module

## Summary

Added the first system **User Management** module: an admin UI to create, edit, deactivate, and soft-delete user accounts, set roles, and reset passwords. This closes the gap where users could only be managed directly in the database.

## Purpose

The system previously had authentication (login) and hardcoded role-based authorization but **no way to administer user accounts** through the application. This module provides a governed, audited interface for managing who can access the system, matching the existing CRUD + audit + soft-delete conventions (Sections 15/17 of the appendable guidelines).

## Scope

- New module: Users (`pages/users`, `ajax/users`).
- Permission additions in the role map.
- Login hardening to ignore soft-deleted accounts.
- New (idempotent) schema migration ensuring audit columns on `users`.

## Technical Details

### Schema
- `database/migrations/20260806120000_add_audit_columns_to_users.sql` — conditionally adds `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks` to `users` (Section 17). Written as an idempotent conditional migration because those columns are already supplied by the earlier `20260801111752_add_record_audit_columns` migration; it never fails on repeat runs.

### Permissions
- Added `users.view` and `users.manage`. Admin inherits both via the `*` wildcard; **staff and viewer receive `users.view` only** (manage is admin-gated) — a deliberate least-privilege posture for a sensitive module.

### UI (`pages/users/index.php`)
- DataTable list (incrementing `#` column per Section 13) with Username, Full Name, Email, Role badge, Status badge, Last Login, and Actions.
- Add/Edit modal: username, full name, email, role (admin/staff/viewer), status (Active/Inactive), and optional password (required on add; blank keeps the current password on edit).
- Your own row is flagged `You`; its Edit and Delete buttons are disabled.

### Backend (`ajax/users/save.php`, `ajax/users/delete.php`)
- Both guarded by `auth_require_permission('users.manage')` + `csrf_require()`, and `trim_inputs()`.
- Passwords hashed with `password_hash(..., PASSWORD_DEFAULT)`; min 8 chars on add or when changed.
- Username uniqueness validated; email format validated when provided.
- **Audit logging** on add/update/delete with before/after records.
- **Safety guards:**
  - Cannot modify or delete your own account.
  - Cannot demote the last active administrator.
  - Cannot deactivate the last active administrator.
  - Cannot delete the last active administrator.
- Delete is a **soft delete** via `soft_delete()` (sets `deleted_at`/`deleted_by`/`deleted_remarks`).

### Login
- `login.php` now only authenticates accounts where `deleted_at IS NULL` (soft-deleted users can no longer sign in).

### JS & nav
- `assets/js/crud.js` gained `CRUD.initUsers` (DataTable init, edit prefill, add-reset, save/delete posting) following the `initBranches` pattern.
- `templates/partials/sidebar.php` added a **Users** entry under System, gated by `users.view`.

## Files Modified / Created

- **Created:** `database/migrations/20260806120000_add_audit_columns_to_users.sql`, `pages/users/index.php`, `ajax/users/save.php`, `ajax/users/delete.php`, `tests/test_users_20260806_120000.php`
- **Modified:** `helpers/auth.php` (permission map), `login.php` (exclude soft-deleted), `assets/js/crud.js` (`CRUD.initUsers`), `templates/partials/sidebar.php` (Users nav)

## Database Impact

- Non-destructive conditional migration (`20260806120000_add_audit_columns_to_users`). No data changes; the `users` table already held the audit columns via an earlier migration.

## API Impact

- New POST endpoints: `ajax/users/save.php`, `ajax/users/delete.php`. Both require `users.manage` + CSRF, return JSON `{ success, message, ... }`.

## Infrastructure Impact

- None (no dependencies/environment changes).

## Risks

- A misconfiguration could lock out the last admin (e.g., demoting/deactivating/deleting the only active admin). The module blocks this, but operations should still verify at least one active admin remains in disaster scenarios.

## Rollback Considerations

- Safe rollback: revert the migration file (unapplied), the two AJAX endpoints, the page, the sidebar entry, and restore the `auth.php` map and `login.php` query. Deleting users is already non-destructive (soft delete).

## Testing Performed

- `php -l` clean on all changed PHP files.
- `tests/test_users_20260806_120000.php` — **46 passed, 0 failed** (permissions, migration, page guards, save/delete guards, password hashing, audit columns, soft delete, login filter, sidebar, crud.js).
- `tests/test_auth_audit_20260801_093649.php` — **59 passed, 0 failed** (no regression from the role-map change).

## Compatibility Notes

- Backward compatible: existing users and the admin `*` wildcard permission behave as before; `users.manage` is additive and only granted to `admin` by default.

## Future Considerations

- Self-service "Change my password" for the current user.
- Session timeout, remember-me, and brute-force lockout hardening.
- Possibly a database-driven permissions system replacing the hardcoded role map.