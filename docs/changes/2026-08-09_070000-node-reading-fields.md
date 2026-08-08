# Change — Node Reading Fields (In/Out/Port)

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-070000
- **Type:** Feature (Networks)
- **References:** NXR-20260809-080000 (node approval workflow), NXR-20260809-100000 (negative dBm support)

## Summary

Added optional **In-Reading**, **Out-Reading** and **Port Reading** fields to the
Node create/edit form (`pages/networks/nodes.php`), persisted on the `nodes`
table, displayed in the Nodes list, and prefilled when editing. The fields are
fully optional; a null value renders as an em dash in the list.

## Files Created

- `database/migrations/20260809070000_add_reading_fields_to_nodes.sql`

## Files Modified

- `pages/networks/nodes.php` — "Readings" column in the table; three optional
  number inputs in the node modal; `data-in-reading` / `data-out-reading` /
  `data-port-reading` row attributes for edit prefill.
- `ajax/networks/save.php` — reads and persists `in_reading`, `out_reading`,
  `port_reading` (null when the input is empty).
- `assets/js/crud.js` — `CRUD.initNodes` edit handler prefills the three inputs.

## Migrations Added

- `20260809070000_add_reading_fields_to_nodes.sql` (idempotent, non-destructive):
  adds `in_reading DECIMAL(12,2) NULL`, `out_reading DECIMAL(12,2) NULL` and
  `port_reading INT UNSIGNED NULL` to `nodes`.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None (additive; all three columns nullable).

## Security Implications

- None; no new inputs beyond the existing `networks.manage` guard.

## Rollback Requirements

- Drop the three columns via a new migration; revert the page/save/JS edits.

## Verification

- `php migration.php` applied the migration (recorded).
- Probe: insert + null round-trip passed; cleanup ran.
- Regression: nodes 56, livemap 25, NAS 29 — all green.

## Change Log

See `docs/feature/changelog/networks/change_log_20260809_070000.md`.
