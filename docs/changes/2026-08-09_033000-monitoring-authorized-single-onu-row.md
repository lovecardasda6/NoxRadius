# Change — Monitoring Authorized Tab: Single Current ONU Row per Subscriber

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-033000
- **Type:** Fix (Networks / Monitoring)
- **References:** NXR-20260809-030000 (active-accounts Authorized tab), NXR-20260809-014000 (ONU serial-first mapping)

## Summary

Fixed duplicate active-subscriber rows in the Monitoring Authorized tab caused
by stale case-variant `onu_link_status` rows matching a subscriber's serial more
than once. The Authorized join now uses a correlated subquery to resolve exactly
one current ONU row per subscriber, matching the **ONT serial** with the **ONU
serial / PON-ONU slot** as the tiebreaker (preferring the row at the mapped slot,
otherwise the most recent `last_seen`).

## Files Created

- `docs/feature/changelog/networks/change_log_20260809_033000.md`
- `docs/walkthroughs/2026-08-09_033000-monitoring-authorized-single-onu-row.md`

## Files Modified

- `pages/main/monitoring.php` — correlated-subquery single-row resolution in the
  Authorized query; removed the PHP `array_filter` de-duplication.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — assertions for the
  single-row subquery + DB no-duplicate check.

## Migrations Added

- None.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None.

## Security Implications

- None new.

## Rollback Requirements

- Revert to the plain serial-OR-slot join or re-apply PHP de-duplication.

## Verification

- Live DB probe: 4 rows, 0 duplicate subscriber ids.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — 48 passed, 0 failed.
- Regression: `tests/test_onu_map_by_serial_20260808_212500.php` — 26 passed, 0 failed.

## Compatibility Notes

- Correlated subquery with `LIMIT 1` is MySQL / SQLite portable.

## Change Log

See `docs/feature/changelog/networks/change_log_20260809_033000.md`.
