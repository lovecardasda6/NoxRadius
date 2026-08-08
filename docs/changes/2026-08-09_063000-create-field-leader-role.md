# Change — New Role: field_leader (Technician)

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-063000
- **Type:** Feature (System / Authorization)
- **References:** NXR-20260806-130000 (DB-driven roles & permissions)

## Summary

Added a new system role **`field_leader`** for field technician personnel. A
field leader **carries and executes** assigned tickets/tasks, while tickets are
created by the branch admin. The role therefore mirrors the technician
(`staff`) permission set: `tickets.view` + `tickets.process`, **no**
`tickets.create` / `tickets.manage`. It becomes immediately selectable in the
User Management role dropdown and visible in the Roles page.

## Files Created

- `database/migrations/20260809060000_create_field_leader_role.sql`

## Files Modified

- `helpers/auth.php` — fallback map: `field_leader` reuses the `staff`
  permission array (used when the roles tables are unavailable and by the
  seeder).
- `seeder.php` — adds `field_leader` to the seeded system roles.
- `pages/users/index.php` — role badge treats `field_leader` like `staff`
  (primary) instead of the default gray.

## Migrations Added

- `20260809060000_create_field_leader_role.sql` (idempotent, non-destructive):
  inserts the `field_leader` role (`is_system = 1`) if absent, then copies the
  technician (`staff`) role's current permissions into `role_permissions`.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None (additive).

## Security Implications

- **Positive:** least-privilege — the new role can process/view tickets but
  cannot create or manage them; permission resolution stays DB-driven with the
  fallback map matching the DB grant.

## Rollback Requirements

- Soft-delete the role (system roles are soft-deletable only after removing
  users) or remove via a new migration; revert the fallback-map/seeder/UI edits.

## Verification

- `php migration.php` applied the new migration; DB probe shows role id 9,
  `is_system=1`, `is_active=1`, 23 permissions copied from staff.
- `auth_can` probe: `tickets.view` YES, `tickets.process` YES,
  `tickets.create` no, `tickets.manage` no; fallback map returns 23 perms.
- Regression: roles 49, users 46, employees+users 21 — all green.

## Change Log

See `docs/feature/changelog/roles/change_log_20260809_063000.md`.
