# Prompt — OLT Firmware Version Field

**Timestamp:** 2026-08-07 15:31:04 UTC
**Change ID:** NXR-20260807-153104
**References:** NXR-20260807-151214 (OLT device type fields)

## Request

"in the OLT Management please add new Field Firmware Versoin (*)"

## Work Performed

1. Migration `20260807153104_add_firmware_version_to_olt_devices.sql`: added
   `firmware_version VARCHAR(100) NOT NULL DEFAULT ''` to `olt_devices`; applied.
2. `pages/networks/olt-management.php`: added a required Firmware Version input to
   the Add/Edit modal, a Firmware column to the devices table, the
   `data-firmware-version` row attribute, and edit-handler wiring.
3. `ajax/networks/olt_save.php`: added required validation and persistence of
   `firmware_version`.
4. `tests/test_olt_firmware_version_20260807153104.php`: 10 assertions, all passing.
5. Created the timestamped documentation set.
