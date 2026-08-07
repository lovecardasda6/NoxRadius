# Changelog — VSOL OLT Registration

- **Timestamp:** 2026-08-07 00:45:09 UTC
- **Change ID:** NXR-20260807-004509
- **Module:** networks (OLT Management)
- **Type:** configuration / seed data

## What changed

Registered the deployed VSOL V1600GS-F OLT (`10.99.0.254`) in `olt_devices` via a
new additive seed migration so NoxRadius can centralize its ONUs.

## Files

- Created: `database/migrations/20260807004509_seed_vsol_olt.sql`
- Created: `docs/walkthroughs/2026-08-07_004509-vsol-olt-registration.md`
- Created: `docs/feature/changelog/networks/change_log_2026-08-07_004509.md`

## Data

One `olt_devices` row: model `VSOL V1600GS-F`, `management_ip 10.99.0.254`,
`management_port 23`, `ssh_username paul`, `ssh_password Cartajena12!`,
`pon_port_count 1`, `onu_max 64`, `poller_enabled 1`.

## Notes

- Telnet (23) is the only management channel open on the device; credentials were
  verified interactively.
- SNMP (161) and SSH (22) are disabled on the OLT, so live SNMP polling will fail
  until a telnet poller driver is added.
