# Changelog — OLT Device Type & Credential Fields

- **Timestamp:** 2026-08-07 15:12:14 UTC
- **Change ID:** NXR-20260807-151214
- **Module:** networks (OLT Management)
- **Type:** feature / schema

## What changed

Added standardized device fields to OLT Management: Device Type
(ZTE / Huawei / VSOL / HIOSO), Device Code, Management Protocol
(telnet / ssh / snmp / api), required Management Port / Username / Password /
Number of PON, and an `is_active` toggle. VSOL is the only pollable device type
for now; other types are selectable but rejected by the poller until drivers exist.

## Files

- Created: `database/migrations/20260807151214_add_olt_device_fields.sql`
- Created: `tests/test_olt_device_fields_20260807151214.php`
- Modified: `pages/networks/olt-management.php`, `ajax/networks/olt_save.php`,
  `helpers/olt.php`, `scripts/olt_poller.php`

## Data

`olt_devices` gains `device_type` (default VSOL), `device_code`, `management_protocol`
(default telnet), `is_active` (backfilled from `poller_enabled`). Existing VSOL row
backfilled to `VSOL` / `telnet` / active. Username/Password reuse `ssh_username` /
`ssh_password`.

## Notes

- Poller now filters `is_active = 1`; `poller_enabled` left as legacy column.
- `olt_driver()` throws for ZTE/Huawei/HIOSO until their drivers are implemented.
- Test: 29/29 assertions passing.
