# Walkthrough — Roles & Module Permissions (DB-driven)

## Summary

Introduced database-driven roles and module permissions. The system previously used a hardcoded role→permission map in `helpers/auth.php`. Now roles live in a `roles` table and their permissions in `role_permissions`, with a new admin UI to create roles and assign modules per-role.

## Purpose

The fixed `admin`/`staff`/`viewer` model could not express the real need: admins want to create bespoke roles (e.g. a field technician who only manages Networks + Tickets) and decide which modules each role can View or Manage. This makes authorization data-driven and sustainable.

## Scope

- New `roles` + `role_permissions` tables.
- New Roles module (`pages/roles`, `ajax/roles`).
- Permission resolution changes in `helpers/auth.php`.
- Users module updated to accept custom roles.

## Technical Details

### Schema (`database/migrations/20260806130000_create_roles_and_permissions.sql`)
- `roles`: `id`, `name` (unique), `description`, `is_system`, `is_active`, plus the standard audit + soft-delete columns.
- `role_permissions`: `(role_id, permission)` composite primary key, FK to `roles` with `ON DELETE CASCADE`.
- `users.role` widened `ENUM('admin','staff','viewer')` → `VARCHAR(50)` (non-destructive) so custom role names can be stored.

### Permission catalog (`helpers/permissions.php`)
- `permissions_catalog()` returns modules → `[perms]`: roles, branches, employees, networks, subscribers, tickets, users, sms_gateway, audit — each with `view`/`manage` (audit is view-only). This is the single source a role editor renders and validates against.

### Authorization (`helpers/auth.php`)
- `auth_can($permission)` now calls `role_permissions_from_db(role)`:
  - queries `role_permissions` joined to `roles` (active + not deleted);
  - supports a `*` wildcard (the `admin` role);
  - caches per request under `$GLOBALS` keyed by role name;
  - falls back to the original hardcoded `auth_role_permissions()` map if the tables are missing (migration not yet run). This guarantees backwards compatibility and non-breaking bootstrapping.

### Seeding (`seeder.php`)
- On run, inserts the three system roles and their permissions from `auth_role_permissions()` (`admin` → `*`, `staff`/`viewer` → their lists). Idempotent (skips existing roles).

### UI (`pages/roles/index.php`)
- DataTable (# column) listing role, description, user count, System/Custom badge, status.
- Add/Edit modal including a **permission grid** of module checkboxes (View/Manage).
- Editing a system role disables renaming; the `admin` role locks permissions to full access.

### Endpoints (`ajax/roles/save.php`, `ajax/roles/delete.php`)
- Fixed `roles.manage` permission + CSRF + `trim_inputs()`.
- Save validates the name pattern, checks uniqueness, whitelists permissions against the catalog, blocks renaming system roles, forces the `admin` role to `*`, then replaces the role's permission rows and audits.
- Delete: soft delete; blocks system roles and roles still assigned to users; audits.

### Users module
- Role `<select>` and save validation now read from the `roles` table, so custom roles are assignable.

### JS & nav
- `CRUD.initRoles` (DataTable, add/edit prefills, permission checkbox toggling, system/admin locking, save/delete).
- Sidebar gained System → Roles, gated by `roles.view`.

## Files Modified / Created

- **Created:** migration, `helpers/permissions.php`, `pages/roles/index.php`, `ajax/roles/save.php`, `ajax/roles/delete.php`, `tests/test_roles_20260806_130000.php`, walkthrough + change log.
- **Modified:** `helpers/auth.php`, `seeder.php`, `pages/users/index.php`, `ajax/users/save.php`, `assets/js/crud.js`, `templates/partials/sidebar.php`.

## Database Impact

- New `roles` + `role_permissions` tables; `users.role` widened to VARCHAR. Seeded 3 system roles + permissions. No existing data removed.

## API Impact

- New POST endpoints `ajax/roles/save.php`, `ajax/roles/delete.php` (require `roles.manage` + CSRF; JSON responses).
- `auth_can()` behavior now reflects DB permissions.

## Infrastructure Impact

- None (no new dependencies).

## Risks

- Admin locking out an entire role set while editing. Mitigated: `admin` is always `*` and locked; system roles cannot be deleted/renamed; a role in use cannot be deleted.

## Rollback Considerations

- Apply a new migration that drops the `role_permissions`/`roles` tables and restores `users.role` to `ENUM`; revert `auth_can()`/map, page, endpoints, sidebar, crud.js. Hardcoded fallback means the app still functions without the DB tables.

## Testing Performed

- `php -l` clean.
- `tests/test_roles_20260806_130000.php` — 47 passed, 0 failed.
- Regression: auth/audit 59, users 46, networks/nodes 56, subscribers 175 — all green.

## Compatibility Notes

- Backward compatible: `admin` remains superuser via `*`; the DB is seeded to exactly match the previous hardcoded behavior for `staff`/`viewer`. The fallback map keeps older deployments functional.

## Future Considerations

- Per-user permission overrides.
- Renaming a role and migrating its users.
- Deleting/cascade-purging a role's audit/permission rows.
- UI grouping by module toggle (select all).