# Walkthrough — OLT Firmware Version Field

## Summary

Added a required Firmware Version field to the OLT Management Add/Edit form and a
Firmware column to the devices table.

## Purpose

Operators need the running firmware version of each OLT recorded so the deployed
software level of every device is visible and auditable alongside model and IP.

## Scope

- `olt_devices` schema (additive migration).
- OLT Management page and save endpoint.

## Technical Details

- New `olt_devices` column (migration `20260807153104_add_firmware_version_to_olt_devices.sql`):
  `firmware_version VARCHAR(100) NOT NULL DEFAULT ''`.
- Form: required `Firmware Version` input (after Model) in the Add/Edit modal.
- Table: `Firmware` column rendered after Model; empty values show an em dash.
- Save endpoint: rejects empty `firmware_version` and persists it.

## Files Modified

- `database/migrations/20260807153104_add_firmware_version_to_olt_devices.sql` (created)
- `pages/networks/olt-management.php`
- `ajax/networks/olt_save.php`
- `tests/test_olt_firmware_version_20260807153104.php` (created)

## Database Impact

- Additive migration applied via `php migration.php`. No data loss.

## API Impact

- `POST ajax/networks/olt_save.php` now requires and validates `firmware_version`.

## Infrastructure Impact

None.

## Risks

None — additive field, no behaviour changes to polling or other modules.

## Rollback Considerations

Reapply app code from the previous commit to hide the field; a future migration
could drop the column (with explicit approval per DB safety policy).

## Testing Performed

- `php migration.php` applied the migration.
- `php tests/test_olt_firmware_version_20260807153104.php` — 10/10 assertions pass.
- `php -l` lint passes on both changed PHP files.
- Prior OLT tests still pass (device fields 29/29, node removal 14/14).

## Compatibility Notes

- Existing rows default to an empty firmware version and display an em dash until edited.

## Future Considerations

- The poller could auto-populate `firmware_version` from the device when a driver is available.
