# Change — Internal Module with IP Configuration

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-191500
- **Type:** Feature (Main / Internal)
- **References:** NXR-20260808-191500 (walkthrough)

## Summary

Built the previously-placeholder **Main > Internal** page into a real module with tabs:
**IP Configuration**, **Issue**, **Milestone**, and **Others**. IP Configuration has a
full CRUD (DataTable with `#` column) for CIDR + Notes records using a modal for
add/edit, a view modal that can switch to edit mode and update the record, and soft
delete. Issue, Milestone, and Others are placeholder tabs for now.

## Files Created

- `database/migrations/20260808190000_create_ip_configurations.sql`
- `helpers/ip_configuration.php`
- `ajax/internal/ip_config_save.php`
- `ajax/internal/ip_config_delete.php`
- `pages/main/internal.php`
- `tests/test_internal_ip_config_20260808190000.php`

## Files Modified

- `helpers/permissions.php` — added `internal` module (`internal.view`, `internal.manage`).
- `helpers/auth.php` — staff gets view+manage, viewer gets view.
- `templates/partials/sidebar.php` — Internal entry gated by `internal.view`.
- `assets/js/crud.js` — added `CRUD.initInternal`.
- `project-init/structure.md`.
- `tests/test_sidebar_categories_20260801_095435.php` — treats `internal.php` (and
  `items/index.php`) as built pages, no longer placeholders.

## Migrations Added

- `20260808190000_create_ip_configurations.sql` (safe, non-destructive; seeds
  `internal.view`/`internal.manage` for staff and `internal.view` for viewer).

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. `internal.view`/`internal.manage` are additive; admin keeps wildcard access.

## Security Implications

- **Positive:** page guarded by `internal.view`; endpoints by `internal.manage` + CSRF;
  every add/update/delete is audited.
- **Caution:** the Internal menu is now permission-gated; roles other than admin/staff/
  viewer with DB-backed permission lists will not see it until granted the permission.

## Rollback Requirements

- Remove page, endpoints, helper, JS, and permission wiring; drop `ip_configurations`
  via a future migration with explicit approval.

## Verification

- `php -l` clean on all new/modified PHP files.
- `php tests/test_internal_ip_config_20260808190000.php` — 59 passed, 0 failed.
- Regression: roles 49/49, auth/audit 59/59, sidebar categories 90/90.

## Follow-ups

- CRUD for Issue and Milestone tabs once their fields are defined.
- CIDR format validation helper.
