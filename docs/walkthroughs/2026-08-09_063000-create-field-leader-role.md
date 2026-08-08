# Walkthrough — New Role: field_leader (Technician)

- **Timestamp:** 2026-08-09 06:30:00 (UTC+8)
- **Change ID:** NXR-20260809-063000
- **Type:** Feature (System / Authorization)

## Summary

Added a new system role **`field_leader`** for field technician personnel. In
the ticket workflow the branch admin creates tickets, and the field leader
**carries and executes** them. So the role is a pure technician role: it can
view and process tickets but cannot create or manage them. It mirrors the
existing technician (`staff`) permission set.

## Purpose

- Give field technicians a dedicated role name that matches their job
  description.
- Keep least-privilege: `field_leader` can process assigned tickets
  (`tickets.process`) and view (`tickets.view`) — never `tickets.create` or
  `tickets.manage`.
- Make the role immediately usable: it appears in the User Management role
  dropdown and on the Roles page (both read from the `roles` table).

## Technical Details

### Migration (`20260809060000_create_field_leader_role.sql`)

Idempotent and non-destructive:

1. Inserts `roles (name = 'field_leader', description, is_system = 1, is_active = 1)`
   only if no active `field_leader` row exists.
2. Copies every permission currently held by the technician (`staff`) role into
   `role_permissions` for `field_leader`, skipping duplicates.

Copying from the live `staff` role (rather than a hardcoded list) means any
module permission granted to technicians over time (backups, cron_jobs, items,
internal, tickets.process, etc.) is inherited automatically.

### Fallback map (`helpers/auth.php`)

`auth_role_permissions('field_leader')` now returns the same array as `staff`.
This keeps the hardcoded-map fallback (used when the roles tables are
unavailable, and by `seeder.php`) consistent with the DB grant.

### Seeder (`seeder.php`)

`field_leader` was added to `$systemRoles` so fresh installs seed it from the
fallback map.

### User Management (`pages/users/index.php`)

The role badge now colors `field_leader` like `staff` (primary) instead of the
generic gray.

## Database Impact

- Inserts one `roles` row (id 9 in the current DB) and ~23 `role_permissions`
  rows. No existing data modified. Applied via `php migration.php` and recorded
  in the `migrations` table.

## API Impact

- None (the role is consumed by `role_permissions_from_db()`).

## Infrastructure Impact

- None.

## Risks

- Low. Additive; the permission set is a strict copy of the technician role, so
  there is no privilege escalation beyond what `staff` already has.

## Rollback Considerations

- Remove the role via a new migration (or soft-delete after unassigning users)
  and revert the fallback-map / seeder / badge edits.

## Testing Performed

- `php migration.php` applied the migration (recorded).
- DB probe: role id 9, `is_system=1`, `is_active=1`, 23 permissions identical
  to staff (tickets.view + tickets.process included).
- Auth probe: `tickets.view` YES, `tickets.process` YES, `tickets.create` no,
  `tickets.manage` no; fallback map count 23.
- `php -l` clean on modified files.
- Regression: roles 49, users 46, employees+users 21 — all green.

## Compatibility Notes

- MySQL / SQLite portable pattern (variable-guided `IF(...)` + `INSERT...SELECT`
  `NOT EXISTS`) matching the existing permission-seed migrations.

## Future Considerations

- Assign field-leader users in User Management; the Roles page can be used to
  tweak its module permissions if the field-leader scope changes later.
