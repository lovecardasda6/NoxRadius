# Walkthrough — Monitoring Unauthorized Tab: Only Unmapped-Serial Devices

- **Timestamp:** 2026-08-09 04:00:00 (UTC+8)
- **Change ID:** NXR-20260809-040000
- **Type:** Fix (Networks / Monitoring)

## Summary

The Monitoring Unauthorized tab is meant to surface polled ONU devices that have
no owner (devices physically on the network whose ONT serial is not mapped to any
subscriber). It previously filtered to ONUs not tied to an **active** account, so
an ONU mapped to a **suspended** subscriber still appeared as "unauthorized".
This change makes the definition purely **mapped-vs-unmapped**: a device is only
unauthorized when its serial matches no `subscriber_onu.ont_serial` at all,
regardless of the account's status. When every polled serial is mapped, the tab
(and its badge) is hidden entirely.

## Purpose

- Show in Unauthorized only devices with **no subscriber mapping** (serial
  unmapped), never devices that are already accounted for by a subscriber.
- Hide the tab when there is nothing to show, instead of rendering an empty list.
- Make the Unauthorized badge count match the tab's contents.

## Technical Details

The Unauthorized query joins `subscriber_onu` (serial first, PON/ONU slot
fallback for serial-less rows) and keeps only rows where no mapping resolved:

```sql
SELECT ol.*
FROM onu_link_status ol
LEFT JOIN subscriber_onu so ON
       (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
    OR (ol.ont_serial IS NULL
        AND so.olt_id = ol.olt_id
        AND so.pon_port = ol.pon_port
        AND so.onu_index = ol.onu_index)
WHERE ol.olt_id IN (...)
  AND so.subscriber_id IS NULL
```

- The loop skips any ONU where `subscriber_id !== null` — the account's status is
  irrelevant; a mapping is a mapping.
- OLT cards are only added when the OLT holds at least one unmapped ONU.
- `$unauthorizedTotal` accumulates the unmapped count and drives both the tab
  button visibility (`$unauthorizedTotal > 0`) and the badge value.

## Files Modified

- `pages/main/monitoring.php` — Unauthorized query now filters
  `so.subscriber_id IS NULL`; removed the account-status filter from the loop;
  OLT cards conditional on unmapped-only content; Unauthorized tab button and
  badge rendered only when `$unauthorizedTotal > 0` with the unmapped count.

## Database Impact

- None (read-only change).

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. The serial-first / slot-fallback join mirrors the Authorized identity
  rules, so behavior stays consistent between the two tabs.

## Rollback Considerations

- Revert the Unauthorized loop to include mapped-to-suspended ONUs and restore
  the unconditional tab button/badge.

## Testing Performed

- Live DB probe: 3 polled ONUs (`GZTZ42B2D240`, `FHTT99D176D0`, `FHTT99d176d0`),
  all mapped to subscribers → `$unauthorizedTotal = 0`, Unauthorized tab hidden.
- `php -l` clean on `pages/main/monitoring.php`.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — **51 passed,
  0 failed** (asserts the `subscriber_id !== null` skip, the hidden tab when
  everything is mapped, badge uses `$unauthorizedTotal`, and a DB check that the
  tab is not rendered when no unmapped ONUs exist).
- Regression: `tests/test_onu_map_by_serial_20260808_212500.php` — 26 passed,
  0 failed.
- Regression: `tests/test_olt_20260804092820.php` — 74 passed, 0 failed.

## Compatibility Notes

- MySQL / SQLite portable: plain `LEFT JOIN ... OR ... WHERE ... IS NULL`.

## Future Considerations

- When the next OLT poll produces a genuinely unmapped ONU serial, the tab will
  reappear automatically with the correct badge count.
