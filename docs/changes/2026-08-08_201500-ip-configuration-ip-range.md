# Change — IP Configuration: IP Range From/To Fields

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-201500
- **Type:** Enhancement (Main / Internal / IP Configuration)
- **References:** NXR-20260808-191500 (initial module)

## Summary

Extended the **Main > Internal > IP Configuration** tab with two optional fields,
**IP Range From** and **IP Range To**, so each CIDR record can store the usable
address range in addition to the network notation and notes. The CIDR column label was
renamed to **CIDR Notation** for clarity. Fields appear in the list DataTable, the
add/edit modal, the view modal (read-only display + edit form), and the save endpoint
validation.

## Files Created

- `database/migrations/20260808200000_add_ip_range_to_ip_configurations.sql`
- `docs/feature/changelog/internal/change_log_20260808_201500.md`

## Files Modified

- `helpers/ip_configuration.php` — list/get now return `ip_range_from` and
  `ip_range_to`.
- `ajax/internal/ip_config_save.php` — reads/validates the two new fields (optional,
  max 45 chars), stores empty values as NULL.
- `pages/main/internal.php` — table now shows CIDR Notation, IP Range From, IP Range
  To, Notes; add/edit and view/edit forms include the range inputs; view buttons carry
  `data-from`/`data-to`.
- `assets/js/crud.js` — `initInternal` fills/persists the range fields in the
  add/edit and view/edit flows.
- `tests/test_internal_ip_config_20260808190000.php` — extended with range-field
  assertions (columns, save/get/update/list, optional nulls, endpoint validation,
  JS wiring).

## Migrations Added

- `20260808200000_add_ip_range_to_ip_configurations.sql` (safe, non-destructive; adds
  two nullable `VARCHAR(45)` columns).

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Columns are additive; existing rows keep `NULL` ranges, which render as `—`.

## Security Implications

- **Positive:** unchanged — endpoints remain `internal.manage` + CSRF guarded and
  audited; new fields are length-validated and escaped on output.

## Rollback Requirements

- Drop the two columns via a future migration with explicit approval (per DB safety
  policy); revert the endpoint, page, JS, and test changes.

## Verification

- `php migration.php` applied `20260808200000_add_ip_range_to_ip_configurations.sql`.
- `php -l` clean on `pages/main/internal.php`, `ajax/internal/ip_config_save.php`,
  `helpers/ip_configuration.php`.
- `php tests/test_internal_ip_config_20260808190000.php` — 81 passed, 0 failed.
- Regression: sidebar categories 90/90.

## Follow-ups

- Issue and Milestone tab CRUD once fields are defined.
- CIDR / IP address format validation helper.
