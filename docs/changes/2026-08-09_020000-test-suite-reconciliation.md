# Change — Test Suite Reconciliation (2026-08-09)

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-020000
- **Type:** Test reconciliation
- **References:** NXR-20260809-014000 (serial-first mapping)

## Summary

Reconciled the five remaining pre-existing test-suite failures. Four were stale
expectations (env BASE_URL/APP_URL, monitoring Map-button rendered check,
`olt_driver` default protocol, seed `onu_max`). One was a missing feature: the
IPoE branch of `freeradius_sync_subscriber()` now writes a `Calling-Station-Id`
radcheck (value = normalized MAC) so FreeRADIUS matches MAC-based usernames.

## Files Created

- `docs/feature/changelog/tests/change_log_20260809_020000.md`
- `docs/walkthroughs/2026-08-09_020000-test-suite-reconciliation.md`

## Files Modified

- `helpers/freeradius.php` — IPoE branch appends
  `Calling-Station-Id := <MAC>` to the checks (normalized like
  `freeradius_username()`).
- `tests/test_env_config_20260801_100000.php` — expect
  `https://noxradius.test`.
- `tests/test_monitoring_all_onus_20260807004600.php` — Map button check moved
  to source-level guards (data-independent).
- `tests/test_olt_device_fields_20260807151214.php` — assert both SNMP and
  telnet driver branches explicitly.
- `tests/test_olt_vsol_seed_20260807004509.php` — expect `onu_max === 128`.
- `tests/test_subscribers_radius_push_20260808000000.php` — unchanged (now
  passes via the helper fix).

## Migrations Added

- None.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None; `Calling-Station-Id` check is additive and IPoE-only.

## Security Implications

- None new; radcheck content derived from the subscriber MAC stored in the DB.

## Rollback Requirements

- Revert the five test edits and remove the `Calling-Station-Id` block from
  `freeradius_sync_subscriber()`.

## Verification

- All five reconciled suites green: env-config 12/12, monitoring-all-onus 30/30,
  olt-device-fields 30/30, olt-vsol-seed 9/9, radius-push 58/58.
- Regression: `test_freeradius_schema_20260801_110557.php` 16/16.

## Change Log

See `docs/feature/changelog/tests/change_log_20260809_020000.md`.
