# Walkthrough — IPoE Calling-Station-Id Reconciliation

- **Timestamp:** 2026-08-09 02:05:00 (UTC+8)
- **Change ID:** NXR-20260809-020500
- **Type:** Test reconciliation (Subscribers / FreeRADIUS)
- **References:** NXR-20260809-020000 (test suite reconciliation)

## Summary

Resolved a design conflict between two tests over IPoE `Calling-Station-Id`
behavior. Decision (user-confirmed): `freeradius_sync_subscriber()` **always**
writes `Calling-Station-Id := <MAC>` for IPoE subscribers (standard MAC-auth);
a `Calling-Station-Id` defined in the internet plan overrides the MAC default.

`test_ipoe_calling_station_id_20260808_004700.php` asserted the opposite
("NOT automatically included"); it was updated to assert the confirmed
behavior. `test_subscribers_radius_push_20260808000000.php` already specified
the auto-add behavior and passes with the implementation.

## Purpose

- Make the full test suite green while reflecting the confirmed product
  behavior for IPoE MAC authentication.
- Keep the plan-sourced `Calling-Station-Id` override working.

## Scope

- `helpers/freeradius.php` (implemented in NXR-20260809-020000, unchanged here)
- `tests/test_ipoe_calling_station_id_20260808_004700.php`

## Technical Details

- IPoE sync always adds `Auth-Type := Accept` and
  `Calling-Station-Id := <normalized MAC>`.
- Merge order in `freeradius_sync_subscriber()` keeps plan/subscriber check
  attributes overriding the defaults, so a plan-defined `Calling-Station-Id`
  (e.g. a different CS ID format) still wins.
- The updated test now asserts: (1) CS ID is auto-included, (2) it defaults to
  the subscriber MAC when not in the plan, (3) it is present when defined in the
  plan, (4) the plan value is used.

## Files Modified

- `tests/test_ipoe_calling_station_id_20260808_004700.php`

## Files Created

- `docs/feature/changelog/subscribers/change_log_20260809_020500.md`
- `docs/walkthroughs/2026-08-09_020500-ipoe-calling-station-id.md`

## Database Impact

- None.

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- FreeRADIUS will receive the MAC as CS ID for every IPoE subscriber; if the
  NAS sends a different calling-station-id format, a plan-defined override can
  still be configured.

## Rollback Considerations

- Remove the `Calling-Station-Id` block from `freeradius_sync_subscriber()` and
  restore the previous test assertions if the auto-add behavior is ever reverted.

## Testing Performed

- `test_ipoe_calling_station_id_20260808_004700.php` — 5 passed, 0 failed.
- `test_subscribers_radius_push_20260808000000.php` — 58 passed, 0 failed.

## Compatibility Notes

- Backward compatible; additive radcheck entry for IPoE only.

## Future Considerations

- None.
