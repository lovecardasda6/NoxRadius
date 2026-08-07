# Walkthrough — OLT Management Device Type & Credential Fields

## Summary

Reworked the OLT Management Add/Edit form to capture a standardized set of device
fields: Device Type (ZTE / Huawei / VSOL / HIOSO), Device Code, Model, Management
IP Address, Management Protocol (telnet / ssh / snmp / api), Management Port,
Username, Password, Number of PON, `is_active`, and Notes. Only VSOL is
integrated for now; the other vendor types are selectable but not yet pollable.

## Purpose

The OLT Management module only recorded a model, an optional management port, and
SNMP/SSH-style fields. Operators need a clear vendor + protocol classification so
different OLT vendors can be managed (and eventually polled) differently, with
proper required credential fields per protocol.

## Scope

- `olt_devices` schema (additive migration).
- OLT Management page, save endpoint, poller driver selection, poller script.

## Technical Details

- New `olt_devices` columns (migration `20260807151214_add_olt_device_fields.sql`):
  - `device_type VARCHAR(20) NOT NULL DEFAULT 'VSOL'`
  - `device_code VARCHAR(50) NOT NULL DEFAULT ''`
  - `management_protocol VARCHAR(10) NOT NULL DEFAULT 'telnet'`
  - `is_active TINYINT(1) NOT NULL DEFAULT 1`
- Existing VSOL row backfilled to `device_type = 'VSOL'`,
  `management_protocol = 'telnet'`, `is_active = poller_enabled`.
- Username/Password are stored in the existing `ssh_username` / `ssh_password`
  columns (they already carry the device login pair, including telnet creds),
  avoiding duplicated credential columns.
- `olt_driver()` in `helpers/olt.php` now switches on `device_type`; only `VSOL`
  returns a driver (`VsolV1600GSFDriver`). ZTE / Huawei / HIOSO throw an explicit
  "poller driver not implemented" error so polling reports it clearly.
- `scripts/olt_poller.php` filters `is_active = 1` instead of `poller_enabled = 1`.
  `poller_enabled` remains as a legacy column (append-only policy).
- SNMP Version / SNMP Community fields were removed from the form; the columns
  remain and are untouched on edit.

## Files Modified

- `database/migrations/20260807151214_add_olt_device_fields.sql` (created)
- `pages/networks/olt-management.php`
- `ajax/networks/olt_save.php`
- `helpers/olt.php`
- `scripts/olt_poller.php`
- `tests/test_olt_device_fields_20260807151214.php` (created)

## Database Impact

- Additive migration applied via `php migration.php`. Four columns added to
  `olt_devices`; existing VSOL row backfilled. No data loss.

## API Impact

- `POST ajax/networks/olt_save.php` now requires and validates `device_type`,
  `device_code`, `management_protocol`, `management_port`, `username`, `password`,
  and `pon_port_count`. `is_active` replaces the previous `poller_enabled` toggle.
- No other endpoints changed.

## Infrastructure Impact

- None.

## Risks

- Credentials are still stored in plaintext (existing behaviour for all OLT rows);
  anyone with `networks.view` can read them from the management page.
- Live polling still requires the PHP SNMP extension and an SNMP-enabled device;
  the seeded VSOL is telnet-only, so a live SNMP poll will fail (same as before).
  A VSOL telnet driver is a future follow-up.
- Devices added as ZTE / Huawei / HIOSO will report a poller error until drivers exist.

## Rollback Considerations

- Revert app code only. The migration is additive; if ever needed, a new migration
  could drop the four columns (requires explicit approval per DB safety policy).

## Testing Performed

- `php migration.php` applied the migration.
- `php tests/test_olt_device_fields_20260807151214.php` — 29/29 assertions pass
  (schema, backfill, `olt_driver` behaviour, save validation, page controls, poller).
- `php -l` lint passes on all changed PHP files.
- Pre-existing unrelated failure in `test_olt_20260804092820.php` (FK on
  `onu_link_status` with `olt_id = 1` before an `olt_devices` row exists) — already
  documented in earlier walkthroughs.

## Compatibility Notes

- Existing rows default to VSOL / telnet / active; the previously seeded VSOL row
  is preserved with correct values.
- `poller_enabled`, `snmp_version`, `snmp_community`, `ssh_username`,
  `ssh_password` columns remain in the table for backward compatibility.

## Future Considerations

- Add a VSOL telnet CLI driver (`management_protocol = telnet`) to enumerate ONUs.
- Implement ZTE / Huawei / HIOSO poller drivers when those devices are deployed.
- Consider `api` protocol support for VSOL's web/API management interface.
- Consider encrypting device credentials at rest.
