# Walkthrough — OLT Management VLAN ID

- **Timestamp:** 2026-08-05 11:00:00 UTC
- **Change ID:** NXR-20260805-110000
- **Author/Agent:** AI assistant (opencode)

## Summary

Added a "VLAN ID" field to OLT Management. Each OLT device can now store the optional VLAN-ID configured on it; the field is displayed in the OLT Devices table, editable in the Add/Edit modal, and validated/persisted by the save endpoint.

## What was done

1. **`database/migrations/20260805110000_add_vlan_id_to_olt_devices.sql`** — adds `vlan_id INT UNSIGNED NULL` to `olt_devices` (after `onu_max`).
2. **`pages/networks/olt-management.php`**:
   - New `VLAN ID` column in the `#oltsTable` table (renders as `code` when set, `—` when empty).
   - `data-vlan-id` attribute on each row for the edit flow.
   - New `VLAN ID` number input in the modal (min 1, max 4094) with helper text.
   - JS: clears `#vlan_id` on "Add" and prefills it on "Edit".
3. **`ajax/networks/olt_save.php`** — accepts `vlan_id` (blank → NULL), validates range 1–4094, and includes it in the insert/update data.

## Verification

- `php -l` clean on `olt-management.php` and `olt_save.php`.
- `php migration.php` applied the new migration.
- `tests/test_olt_vlan_20260805110000.php` — 14 passed, 0 failed (including a functional save of `vlan_id = 200` through the real endpoint and rejection of `5000`, via subprocess).
- Regression: `tests/test_olt_20260804092820.php` — 73 passed, 0 failed.

## Notes

- The save endpoint is exercised in a subprocess because `json_response()` calls `exit()`; DB state is captured via a state file written by a shutdown handler (transaction rolled back).
