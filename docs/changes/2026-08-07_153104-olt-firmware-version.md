# Changelog — OLT Firmware Version Field

- **Timestamp:** 2026-08-07 15:31:04 UTC
- **Change ID:** NXR-20260807-153104
- **Module:** networks (OLT Management)
- **Type:** feature / schema

## What changed

Added a required Firmware Version field to the OLT Management Add/Edit modal and a
Firmware column to the devices table. `olt_devices` gains `firmware_version`.

## Files

- Created: `database/migrations/20260807153104_add_firmware_version_to_olt_devices.sql`
- Created: `tests/test_olt_firmware_version_20260807153104.php`
- Modified: `pages/networks/olt-management.php`, `ajax/networks/olt_save.php`

## Data

`olt_devices.firmware_version VARCHAR(100) NOT NULL DEFAULT ''`. Existing rows
display an em dash until edited.

## Notes

- Test: 10/10 assertions passing.
- `olt_save.php` now rejects empty firmware version.
