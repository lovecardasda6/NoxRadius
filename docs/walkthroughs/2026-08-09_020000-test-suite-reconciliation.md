# Walkthrough — Test Suite Reconciliation (2026-08-09)

- **Timestamp:** 2026-08-09 02:00:00 (UTC+8)
- **Change ID:** NXR-20260809-020000
- **Type:** Test reconciliation (Networks / Subscribers / Tests)

## Summary

Five pre-existing test-suite failures were reconciled. Four were stale
expectations that drifted from current configuration or data; one (IPoE radcheck
`Calling-Station-Id`) was a genuinely missing feature that the test suite
specified but `helpers/freeradius.php` never implemented.

## Purpose

- Make the full suite green so regressions are reliable.
- Complete the intended IPoE FreeRADIUS behavior (write `Calling-Station-Id`
  for MAC-based authentication).

## Scope

- `tests/test_env_config_20260801_100000.php`
- `tests/test_monitoring_all_onus_20260807004600.php`
- `tests/test_olt_device_fields_20260807151214.php`
- `tests/test_olt_vsol_seed_20260807004509.php`
- `tests/test_subscribers_radius_push_20260808000000.php`
- `helpers/freeradius.php` (IPoE `Calling-Station-Id`)

## Technical Details

1. **env config** — `.env` now sets `APP_URL=https://noxradius.test` (Laragon
   vhost); the test hardcoded the old `/NoxRadius`. Expectation updated to the
   live value.
2. **monitoring Map button** — the rendered `btn-map-onu` check only passes when
   an unregistered ONU exists (data-dependent). Converted to a source-level
   wiring check, matching `test_subscriber_onu_serial`.
3. **olt_driver** — `olt_driver()` now defaults to `telnet` protocol; the test
   asserted the SNMP driver with no protocol given. Test now exercises both
   branches explicitly (`management_protocol => 'snmp'` → `VsolV1600GSFDriver`,
   `'telnet'` → `VsolV1600GSTelnetDriver`).
4. **vsol seed onu_max** — the seed row was updated via the OLT management UI
   to `onu_max = 128`; test expectation updated from 64.
5. **IPoE Calling-Station-Id** — `freeradius_sync_subscriber()` now appends a
   `Calling-Station-Id := <MAC>` check in the IPoE branch (MAC normalized the
   same way as `freeradius_username()`), so FreeRADIUS can match the
   MAC-username to the calling station.

## Files Modified

- `tests/test_env_config_20260801_100000.php`
- `tests/test_monitoring_all_onus_20260807004600.php`
- `tests/test_olt_device_fields_20260807151214.php`
- `tests/test_olt_vsol_seed_20260807004509.php`
- `tests/test_subscribers_radius_push_20260808000000.php`
- `helpers/freeradius.php`

## Files Created

- `docs/feature/changelog/tests/change_log_20260809_020000.md`
- `docs/walkthroughs/2026-08-09_020000-test-suite-reconciliation.md`

## Database Impact

- None.

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- `test_env_config` still hardcodes the live `APP_URL`; a future vhost change
  requires a deliberate test update (matches the repo's existing hardcoded-seed
  test style).

## Rollback Considerations

- Revert the five test edits and remove the `Calling-Station-Id` block from
  `freeradius_sync_subscriber()` to restore prior behavior.

## Testing Performed

- `test_env_config_20260801_100000.php` — 12 passed, 0 failed.
- `test_monitoring_all_onus_20260807004600.php` — 30 passed, 0 failed.
- `test_olt_device_fields_20260807151214.php` — 30 passed, 0 failed.
- `test_olt_vsol_seed_20260807004509.php` — 9 passed, 0 failed.
- `test_subscribers_radius_push_20260808000000.php` — 58 passed, 0 failed.
- `test_freeradius_schema_20260801_110557.php` — 16 passed, 0 failed (regression).

## Compatibility Notes

- Backward compatible; the `Calling-Station-Id` check is additive and only
  applies to the IPoE branch.

## Future Considerations

- Consider asserting `test_env_config` reads APP_URL dynamically instead of a
  hardcoded value to avoid future drift.
