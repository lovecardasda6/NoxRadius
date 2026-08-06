# Change — Roles & Module Permissions (DB-driven)

- **Date:** 2026-08-06
- **Change ID:** NXR-20260806-130000
- **Type:** Feature (System / Authorization)
- **References:** NXR-20260806-120000 (User Management)

## Summary

Replaced the hardcoded role→permission map with **database-driven roles and module permissions**. Admins can now create custom roles and assign granular module permissions (View / Manage) via a new UI. Existing users, permissions, and the `admin` superadmin behavior are preserved.

## Files Created

- `database/migrations/20260806130000_create_roles_and_permissions.sql`
- `helpers/permissions.php` (permission catalog)
- `pages/roles/index.php`
- `ajax/roles/save.php`
- `ajax/roles/delete.php`
- `tests/test_roles_20260806_130000.php`

## Files Modified

- `helpers/auth.php` — `auth_can()` now resolves permissions from the DB (with hardcoded-map fallback); added `roles.view`/`roles.manage` to the fallback map.
- `config/` / `seeder.php` — seeds the three system roles (`admin`, `staff`, `viewer`) from `auth_role_permissions()`.
- `pages/users/index.php` — role selector now loads active roles from the `roles` table (custom roles selectable).
- `ajax/users/save.php` — role validation now checks the `roles` table instead of a fixed enum.
- `assets/js/crud.js` — added `CRUD.initRoles`.
- `templates/partials/sidebar.php` — added System → Roles (gated by `roles.view`).

## Migrations Added

- `20260806130000_create_roles_and_permissions.sql` (safe; non-destructive):
  - `roles` table (name unique, description, `is_system`, `is_active`, audit + soft-delete columns).
  - `role_permissions` table (`role_id`, `permission`) with FK cascade.
  - Widens `users.role` from `ENUM` to `VARCHAR(50)` so custom roles can be assigned (no data loss; existing values preserved).

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None (additive). `auth_can()` falls back to the original hardcoded map if the roles tables are unavailable, so the system keeps working until seeding completes.

## Security Implications

- **Positive:** least-privilege customization — an admin can grant only the modules a role needs; system `admin` role is locked to `*` (superuser) and system roles cannot be renamed/deleted; custom roles in use by users cannot be deleted; permission strings are whitelisted against the catalog; CSRF + permission guards on both endpoints.
- **Caution:** roles now govern access; mis-assigning full permissions to a custom role widens access. `roles.manage` is granted only to `admin` (via `*`) by default.

## Rollback Requirements

- Revert the migration (drop `role_permissions`, `roles`, restore `users.role` ENUM via a new migration), restore `auth_can()`/map, and remove the new page/endpoints/sidebar/JS. Permissions-dynamic changes take effect on the next request (no persistent session cache).

## Verification

- `php -l` clean.
- `tests/test_roles_20260806_130000.php` — 47 passed, 0 failed.
- Regression: auth/audit (59), users (46), networks/nodes (56), subscribers (175) — all green.

## Follow-ups

- Self-service password change; session timeout / lockout hardening; optional per-user override permissions.