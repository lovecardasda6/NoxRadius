# Walkthrough — Node Reading Fields (In/Out/Port)

- **Timestamp:** 2026-08-09 07:00:00 (UTC+8)
- **Change ID:** NXR-20260809-070000
- **Type:** Feature (Networks)

## Summary

The Nodes page now supports recording optical/line readings on each node:
**In-Reading**, **Out-Reading** and **Port Reading**. They are optional, stored
on the `nodes` table, shown in the list, and editable from the node modal.

## Purpose

- Let technicians log meter/line readings per node directly from the Node form
  instead of keeping them elsewhere.
- Keep the fields optional so existing nodes and quick adds are unaffected.
- Show the recorded values in the Nodes list for at-a-glance checks.

## Technical Details

### Migration (`20260809070000_add_reading_fields_to_nodes.sql`)

Idempotent, non-destructive: adds three nullable columns to `nodes`:

- `in_reading DECIMAL(12, 2) NULL`
- `out_reading DECIMAL(12, 2) NULL`
- `port_reading INT UNSIGNED NULL`

DECIMAL(12,2) gives room for decimal values; the columns are nullable so a
blank input stores `NULL`.

### Page (`pages/networks/nodes.php`)

- New "Readings" column renders `In:` / `Out:` / `Port:` lines when any value
  exists, otherwise an em dash.
- The node modal has three optional number inputs.
- Each row carries `data-in-reading`, `data-out-reading`, `data-port-reading`
  attributes so editing prefills the modal.

### Save (`ajax/networks/save.php`)

- Empty input → `null`; otherwise cast to `(float)` for in/out and `(int)` for
  port, then stored through the normal `db_insert` / `db_update` path.

### JS (`assets/js/crud.js`)

- `CRUD.initNodes` edit handler maps the row data attributes into the three
  inputs.

## Database Impact

- Adds three nullable columns; existing rows get `NULL`. Applied via
  `php migration.php` and recorded in the `migrations` table.

## API Impact

- None (same `save.php` endpoint, new optional fields).

## Infrastructure Impact

- None.

## Risks

- Low. Additive and nullable; no existing behavior changed.

## Rollback Considerations

- Drop the columns via a new migration and revert page/save/JS edits.

## Testing Performed

- `php migration.php` applied the migration (recorded).
- Probe: insert with reading values + null round-trip passed; cleanup ran.
- Regression: nodes 56, livemap 25, NAS 29 — all green.

## Compatibility Notes

- MySQL / SQLite portable guard pattern (`information_schema` COUNT + variable
  `IF(...)` + PREPARE), matching existing migrations.

## Future Considerations

- Follow-ups: negative dBm support (NXR-20260809-100000) and the node approval
  workflow (NXR-20260809-080000).
