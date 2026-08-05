# Change — OLT Management VLAN ID

- **Date:** 2026-08-05
- **Change ID:** NXR-20260805-110000
- **Type:** Enhancement (Networks)
- **References:** NXR-20260804-120000

## Summary

Added a "VLAN ID" field to OLT Management so each OLT device can store the optional VLAN-ID configured on it, displayed in the device table and editable in the Add/Edit modal.

## Files

- **Created:** `database/migrations/20260805110000_add_vlan_id_to_olt_devices.sql`, `tests/test_olt_vlan_20260805110000.php`
- **Modified:** `pages/networks/olt-management.php` (VLAN ID column + modal field + edit prefill), `ajax/networks/olt_save.php` (accepts/validates/saves `vlan_id`)

## Details

- `olt_devices` gains nullable `vlan_id INT UNSIGNED` (new migration).
- Page renders the field in the table and modal; edit pre-fills it, add clears it.
- Save endpoint validates VLAN ID range (1–4094) and persists it; blank clears to NULL.
- Auth/CSRF unchanged (`networks.manage` + CSRF on save; `networks.view` on page).

## Verification

- `php -l` clean on both changed PHP files.
- Migration applied; `SHOW COLUMNS FROM olt_devices` confirms `vlan_id`.
- `tests/test_olt_vlan_20260805110000.php` — 14 passed, 0 failed.
- Regression: `tests/test_olt_20260804092820.php` — 73 passed, 0 failed.
