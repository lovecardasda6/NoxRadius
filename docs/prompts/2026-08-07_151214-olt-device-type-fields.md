# Prompt — OLT Management Device Type Fields

**Timestamp:** 2026-08-07 15:12:14 UTC
**Change ID:** NXR-20260807-151214
**References:** NXR-20260807-004509 (VSOL OLT registration)

## Request

"in the olt-management, i want to integrate vsol olt only but add Device Type Select
like ZTE, Huawei, VSOL, HIOSO, for now let us focus on VSOL OLT, when adding new OLD
Device, Please add fields Device Type (*), Model (*), Management IP Address (*),
Management Protocol (*)[telnet, ssh, snmp, api] Management Port(*), Username (*),
Password (*), Number of PON (*), is_active, Notes"

Follow-up: "please also add Device Code (*)"

## Decisions

1. `device_type` stored as an enum-like string (`ZTE`, `HUAWEI`, `VSOL`, `HIOSO`); default `VSOL`.
2. `management_protocol` stored as one of `telnet`, `ssh`, `snmp`, `api`; default `telnet`.
3. Only `VSOL` is pollable today — `olt_driver()` throws an explicit "not implemented"
   error for the other vendor types.
4. Username/Password reuse the existing `ssh_username`/`ssh_password` columns (they already
   hold the device login pair, including telnet creds). No duplicate credential columns.
5. `is_active` is a new column (backfilled from `poller_enabled`); the poller now filters
   on `is_active` instead of `poller_enabled` (legacy column left in place per append-only rules).

## Work Performed

1. Migration `20260807151214_add_olt_device_fields.sql`: added `device_type`,
   `device_code`, `management_protocol`, `is_active` to `olt_devices` (additive,
   backfilled existing VSOL row). Applied via `migration.php`.
2. `pages/networks/olt-management.php`: added Device Type / Device Code columns,
   relabeled Poller column to Active, rebuilt the Add/Edit modal form with all
   requested fields, updated DataTables order + edit/add JS.
3. `ajax/networks/olt_save.php`: validated all new required fields
   (device_type, device_code, management_protocol, management_port, username,
   password, pon_port_count) and persisted them.
4. `helpers/olt.php`: `olt_driver()` now switches on `device_type` (VSOL only for now).
5. `scripts/olt_poller.php`: polls `is_active = 1` devices.
6. `tests/test_olt_device_fields_20260807151214.php`: 29 assertions, all passing.
7. Created the timestamped documentation set.
