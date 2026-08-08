# Change — Node Reading Fields Accept Negative dBm

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-100000
- **Type:** Change (Networks)
- **References:** NXR-20260809-070000 (node reading fields)

## Summary

Optical fiber readings are **dBm** values that are frequently negative
(e.g. -27.50 dBm). The In/Out/Port reading fields were therefore updated to
accept negative numbers:

- `port_reading` was created as `INT UNSIGNED`, which cannot store negatives;
  it is now a **signed `INT`**.
- The `min="0"` constraint was removed from the In-Reading, Out-Reading and
  Port Reading inputs.
- Labels now indicate the unit: "In-Reading (dBm)", "Out Reading (dBm)",
  "Port Reading (dBm)".

The `DECIMAL(12,2)` In/Out columns already accepted negatives, so no schema
change was needed for them.

## Files Created

- `database/migrations/20260809100000_reading_fields_allow_negative.sql`

## Files Modified

- `pages/networks/nodes.php` — reading inputs lose `min="0"`; labels + placeholders
  updated to dBm with negative examples.

## Migrations Added

- `20260809100000_reading_fields_allow_negative.sql` (idempotent, non-destructive):
  converts `port_reading` from `INT UNSIGNED` to signed `INT` when it is
  currently unsigned.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None; column type `int unsigned` → `int` is value-compatible for all existing
  (non-negative) data.

## Security Implications

- None; save validation unchanged (empty → null, otherwise float/int cast).

## Rollback Requirements

- Revert `port_reading` to `INT UNSIGNED` via a new migration (only safe while
  no negative values exist) and restore `min="0"` on the inputs.

## Verification

- `php migration.php` applied the migration (recorded).
- Probe: stored `in_reading = -27.50`, `out_reading = -21.00`,
  `port_reading = -15`; round-trip intact; cleanup ran.
- `SHOW COLUMNS`: `port_reading int` (signed, nullable).
- Regression: nodes 56, livemap 25, NAS 29 — all green.

## Change Log

See `docs/feature/changelog/networks/change_log_20260809_100000.md`.
