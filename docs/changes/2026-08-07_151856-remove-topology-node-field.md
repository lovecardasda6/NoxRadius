# Changelog — Remove Topology Node Field

- **Timestamp:** 2026-08-07 15:18:56 UTC
- **Change ID:** NXR-20260807-151856
- **Module:** networks (OLT Management)
- **Type:** UI simplification

## What changed

Removed the Topology Node field from the OLT Add/Edit modal, the Node column from
the devices table, and all `node_id` handling in `olt_save.php`. The database
column `olt_devices.node_id` remains untouched.

## Files

- Modified: `pages/networks/olt-management.php`, `ajax/networks/olt_save.php`
- Created: `tests/test_olt_remove_node_field_20260807151856.php`

## Data

No schema or data changes.

## Notes

- Test: 14/14 assertions passing.
- `olt_devices.node_id` retained per append-only migration policy.
