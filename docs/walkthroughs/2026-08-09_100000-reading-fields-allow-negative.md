# Walkthrough — Node Reading Fields Accept Negative dBm

- **Timestamp:** 2026-08-09 10:00:00 (UTC+8)
- **Change ID:** NXR-20260809-100000
- **Type:** Change (Networks)

## Summary

The Node reading fields (In-Reading, Out-Reading, Port Reading) now accept
**negative** values, because optical fiber readings are dBm values (e.g.
-27.50 dBm for a weak RX signal). This covers both the database columns and the
HTML form inputs.

## Purpose

- Technicians must be able to log realistic dBm readings without the browser
  rejecting negatives (previous `min="0"` on the inputs).
- The database must store negatives: `port_reading` was `INT UNSIGNED` and
  would have rejected or wrapped negative values.

## Technical Details

### Database (`20260809100000_reading_fields_allow_negative.sql`)

Idempotent, non-destructive. When `port_reading` is currently an unsigned int,
it is converted to a signed nullable `INT`:

```
ALTER TABLE nodes MODIFY COLUMN port_reading INT NULL
```

`in_reading` / `out_reading` are `DECIMAL(12,2)`, which are signed by default in
MySQL, so no change was needed for them.

### Form (`pages/networks/nodes.php`)

- Removed `min="0"` from the three number inputs.
- Labels updated to show the unit: `In-Reading (dBm)`, `Out Reading (dBm)`,
  `Port Reading (dBm)`.
- Placeholders now give negative examples: `e.g. -27.50 (negative allowed)`.

### Save (`ajax/networks/save.php`)

Unchanged — empty input still stores `NULL`; non-empty values are cast to
`(float)` / `(int)` and stored, which already handles negatives.

## Database Impact

- Column type change `int unsigned` → `int` on `nodes.port_reading` (signed,
  nullable). Value-compatible for existing data. Recorded in the `migrations`
  table.

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. The type change is a widening; no data loss for existing non-negative
  values.

## Rollback Considerations

- Reverting to `INT UNSIGNED` is only safe while no negative values are stored;
  otherwise the change is effectively one-way (a new signed int is fine).

## Testing Performed

- `php migration.php` applied the migration (recorded).
- `SHOW COLUMNS`: `in_reading decimal(12,2) NULL`, `out_reading decimal(12,2) NULL`,
  `port_reading int NULL`, `is_approved tinyint(1) NOT NULL`.
- Probe: stored `-27.50`, `-21.00`, `-15` and read them back intact; cleanup ran.
- Regression: nodes 56, livemap 25, NAS 29 — all green.

## Compatibility Notes

- Uses the same `information_schema` guard + variable `IF(...)` pattern as the
  other migrations, so it is MySQL/SQLite-safe to run repeatedly.

## Future Considerations

- If dBm range checks are ever wanted, add server-side bounds in
  `ajax/networks/save.php` (e.g. clamp to a sane range like -70 … +5).
