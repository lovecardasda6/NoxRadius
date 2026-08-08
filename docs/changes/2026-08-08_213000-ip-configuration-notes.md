# Change — IP Configuration: Multiple Re-orderable Notes

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-213000
- **Type:** Feature (Main / Internal / IP Configuration)
- **References:** NXR-20260808-191500, NXR-20260808-201500, NXR-20260808-203000

## Summary

Added a **Notes** section to the IP Configuration view page (`ip-config-view.php`).
Each note is its own record with **CIDR Notation, IP Range From, IP Range To, and
Notes text**, stored in a new child table `ip_configuration_notes`, ordered by a
`sort_order` column. Manage users can add, edit, soft-delete, and re-order notes with
**Move Up / Move Down** buttons.

## Files Created

- `database/migrations/20260808210000_create_ip_configuration_notes.sql`
- `ajax/internal/ip_config_note_save.php`
- `ajax/internal/ip_config_note_delete.php`
- `ajax/internal/ip_config_note_move.php`
- `docs/feature/changelog/internal/change_log_20260808_213000.md`

## Files Modified

- `helpers/ip_configuration.php` — added `ip_config_note_list()`,
  `ip_config_note_get()`, `ip_config_note_save()`, `ip_config_note_delete()`,
  `ip_config_note_move()`.
- `pages/main/ip-config-view.php` — Notes card with an incrementing `#` list, Order
  (up/down) and Actions columns, and an Add/Edit modal (`ipConfigNoteModal`);
  loads `crud.js` and calls `initCrud('internalNotes')`.
- `assets/js/crud.js` — added `CRUD.initInternalNotes` (add/edit/delete/move wiring).
- `project-init/structure.md`.
- `tests/test_internal_ip_config_20260808190000.php` — extended with notes coverage.

## Migrations Added

- `20260808210000_create_ip_configuration_notes.sql` (safe, non-destructive; new child
  table with FK to `ip_configurations` and `sort_order`).

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Notes are additive; existing records are unaffected.

## Security Implications

- **Positive:** note endpoints are guarded by `internal.manage` + CSRF and audited;
  the page is guarded by `internal.view`; move direction is whitelisted (`up`/`down`).

## Rollback Requirements

- Drop `ip_configuration_notes` and remove the three endpoints/helper functions via a
  future migration with explicit approval (per DB safety policy).

## Verification

- `php migration.php` applied `20260808210000_create_ip_configuration_notes.sql`.
- `php -l` clean on all new/modified PHP files.
- `php tests/test_internal_ip_config_20260808190000.php` — 154 passed, 0 failed.
- Regression: sidebar categories 90/90.

## Follow-ups

- Issue and Milestone tab CRUD once fields are defined.
- CIDR / IP format validation helper.
