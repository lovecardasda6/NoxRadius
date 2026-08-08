# Change — IPoE Calling-Station-Id Reconciliation

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-020500
- **Type:** Test reconciliation (Subscribers / FreeRADIUS)
- **References:** NXR-20260809-020000

## Summary

Resolved the conflicting IPoE `Calling-Station-Id` specs. Confirmed behavior
(user decision): IPoE sync always writes `Calling-Station-Id := <MAC>`, with a
plan-defined `Calling-Station-Id` overriding the MAC default.
`test_ipoe_calling_station_id_20260808_004700.php` was updated to assert the
confirmed behavior; `test_subscribers_radius_push` passes with the
implementation.

## Files Created

- `docs/feature/changelog/subscribers/change_log_20260809_020500.md`
- `docs/walkthroughs/2026-08-09_020500-ipoe-calling-station-id.md`

## Files Modified

- `tests/test_ipoe_calling_station_id_20260808_004700.php` — replace the "NOT
  automatically included" assertion with: CS ID auto-included, defaults to
  subscriber MAC, plan-defined CS ID present and used.

## Migrations Added

- None.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None; additive radcheck entry for IPoE only.

## Security Implications

- None new; CS ID derived from the subscriber MAC stored in the DB.

## Rollback Requirements

- Remove the `Calling-Station-Id` block in `freeradius_sync_subscriber()` and
  restore the previous test assertions.

## Verification

- `test_ipoe_calling_station_id_20260808_004700.php` — 5 passed, 0 failed.
- `test_subscribers_radius_push_20260808000000.php` — 58 passed, 0 failed.

## Change Log

See `docs/feature/changelog/subscribers/change_log_20260809_020500.md`.
