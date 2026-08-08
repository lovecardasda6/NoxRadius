# Change — Monitoring Unauthorized Tab: Only Unmapped-Serial Devices

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-040000
- **Type:** Fix (Networks / Monitoring)
- **References:** NXR-20260809-033000 (single-row Authorized tab), NXR-20260809-030000 (active-accounts Authorized tab)

## Summary

The Monitoring Unauthorized tab previously listed every polled ONU that was not
linked to an **active** account, so ONUs mapped to a subscriber whose account was
suspended still appeared as "unauthorized". The tab now lists only polled ONU
devices whose **ONT serial is not mapped to any subscriber's ONT serial**
(`subscriber_id IS NULL`) — the account status no longer matters. The tab and its
badge are hidden entirely when every polled serial is mapped.

## Files Created

- `docs/feature/changelog/networks/change_log_20260809_040000.md`
- `docs/walkthroughs/2026-08-09_040000-monitoring-unauthorized-unmapped-only.md`

## Files Modified

- `pages/main/monitoring.php` — Unauthorized query filters to serials with no
  subscriber mapping (`subscriber_id IS NULL`); OLT cards only rendered when they
  hold unmapped ONUs; Unauthorized tab button + badge only rendered when
  `$unauthorizedTotal > 0` and the badge now shows the unmapped count.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — assertions updated
  to the unmapped-only semantics + DB-level "no unmapped ONUs → tab hidden" check.

## Migrations Added

- None.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None (the Unauthorized tab is hidden when there is nothing to show).

## Security Implications

- None new.

## Rollback Requirements

- Revert the Unauthorized loop to include mapped-to-suspended ONUs and restore the
  unconditional tab button/badge.

## Verification

- Live DB probe: 3 polled ONUs, all mapped → `$unauthorizedTotal = 0`, tab hidden.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — 51 passed, 0 failed.
- Regression: `tests/test_onu_map_by_serial_20260808_212500.php` — 26 passed, 0 failed.
- Regression: `tests/test_olt_20260804092820.php` — 74 passed, 0 failed.

## Compatibility Notes

- The `LEFT JOIN subscriber_onu ... WHERE so.subscriber_id IS NULL` filter is
  MySQL / SQLite portable.

## Change Log

See `docs/feature/changelog/networks/change_log_20260809_040000.md`.
