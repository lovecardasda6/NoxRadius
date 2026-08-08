# Walkthrough — Monitoring Authorized Tab: Single Current ONU Row per Subscriber

- **Timestamp:** 2026-08-09 03:30:00 (UTC+8)
- **Change ID:** NXR-20260809-033000
- **Type:** Fix (Networks / Monitoring)

## Summary

The Monitoring Authorized tab previously produced **duplicate subscriber rows**
when a subscriber's ONT serial matched more than one polled `onu_link_status`
row. This happened because MySQL's case-insensitive collation treats stale
case-variant serial duplicates as equal (`FHTT99D176D0` vs `FHTT99d176d0`),
and the old `LEFT JOIN ... OR ...` matched both rows for the same subscriber.

The join is now resolved with a **correlated subquery that selects exactly one
current ONU row per subscriber** using both identities: the **ONT serial**
(serial-first, the fixed device identity) and the **ONU serial / PON-ONU slot**
as the tiebreaker. The query itself can no longer produce duplicates, so no
PHP-side de-duplication is needed.

## Purpose

- Eliminate duplicate active-subscriber rows in the Authorized tab caused by
  stale polled rows (the legacy `FHTT99D176D0` / `FHTT99d176d0` pair).
- Keep the mapping serial-first while preferring the polled row at the ONU's
  current mapped slot.
- Guarantee a deterministic, single-row mapping in SQL (portable, no window
  functions).

## Technical Details

The outer join condition for a serial-bearing mapping is:

```sql
so.ont_serial IS NOT NULL
AND ol.ont_serial = so.ont_serial
AND ol.olt_id = IFNULL(so.olt_id, ol.olt_id)
AND ol.id = (
    SELECT ol2.id FROM onu_link_status ol2
    WHERE ol2.ont_serial = so.ont_serial
      AND ol2.olt_id = IFNULL(so.olt_id, ol2.olt_id)
    ORDER BY
        (ol2.olt_id = so.olt_id
         AND ol2.pon_port = so.pon_port
         AND ol2.onu_index = so.onu_index) DESC,  -- the ONU's current slot wins
        ol2.last_seen DESC,                        -- otherwise the most recent poll
        ol2.id DESC
    LIMIT 1
)
```

- Serial-only fallback preserved: when `so.ont_serial IS NULL` the PON/ONU slot
  join remains (unchanged).
- If an ONU genuinely moved slots, the row at the new slot wins via
  `last_seen DESC`; if the polled row still sits at the mapped slot, the slot
  tiebreaker wins — both cases resolve to the ONU's current truth.

## Files Modified

- `pages/main/monitoring.php` — correlated-subquery single-row resolution in the
  Authorized query (removed the earlier PHP `array_filter` de-duplication).

## Database Impact

- None (read-only change). The stale polled row remains in `onu_link_status`
  and self-heals on the next OLT poll per `olt_upsert_link_status()`.

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. The correlated subquery adds one indexed lookup per active subscriber
  (an index on `onu_link_status (olt_id, ont_serial)` already exists).

## Rollback Considerations

- Revert to the plain `(so.ont_serial IS NOT NULL AND ol.ont_serial = so.ont_serial)
  OR (slot)` join (accepting possible duplicate rows), or re-apply the PHP
  de-duplication.

## Testing Performed

- Probe against the live development DB: Authorized query returns **4 rows,
  0 duplicate subscriber ids**; MA JEAN resolves to her mapped slot (ONU 3,
  `FHTT99d176d0`, `Onu Los`).
- `php -l` clean on `pages/main/monitoring.php`.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — **48 passed,
  0 failed** (now asserts single-row subquery resolution, slot tiebreaker,
  last_seen fallback, serial-first identity, slot fallback, and a DB assertion
  that the query yields no duplicate subscriber ids).
- Regression: `tests/test_onu_map_by_serial_20260808_212500.php` — 26 passed,
  0 failed.

## Compatibility Notes

- MySQL / SQLite portable: correlated subquery with `LIMIT 1`, no window
  functions required.

## Future Considerations

- The stale duplicate row (`onu_link_status` id 7) will collapse on the next
  OLT poll; no manual data edit is required.
