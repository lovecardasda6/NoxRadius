# Walkthrough — VSOL OLT Device Registration

## Summary

Registered the production VSOL V1600GS-F OLT (management IP `10.99.0.254`) as an
`olt_devices` record so its ONUs can be centralized in NoxRadius (OLT Management,
Waiting Auth, Live Map link states).

## Purpose

The VSOL GPON OLT is deployed and reachable. Without a device record, NoxRadius
cannot track the ONUs behind it. This change adds the device to the database so
the existing OLT management and ONU link-status pipelines can target it.

## Scope

- Database: one additive seed migration (`olt_devices` INSERT).
- No application code, schema, or configuration changes.

## Technical Details

- Telnet is the only management channel open on `10.99.0.254` (ports 22/23/161/443
  probed; only 23 and 443 responded, and the web UI is a JS SPA).
- Verified telnet login: `paul` / `Cartajena12!` reaches the `gpon-olt>` prompt,
  `enable` accepts the same password, and the CLI exposes GPON/ONU commands
  (`show onu ...`, `interface gpon <S/P>`, `add onu application`, ...).
- `olt_devices` has no dedicated telnet credential columns, so the telnet login
  pair is stored in `ssh_username` / `ssh_password`. `management_port = 23`.
- Poller enabled so the device will be polled by `scripts/olt_poller.php`.

## Files Modified

- `database/migrations/20260807004509_seed_vsol_olt.sql` (created)

## Database Impact

- Applied migration inserts one row into `olt_devices`
  (model `VSOL V1600GS-F`, IP `10.99.0.254`, port `23`, telnet creds, `poller_enabled = 1`).

## API Impact

None — no endpoints changed.

## Infrastructure Impact

None.

## Risks

- The stored credential is a real device login; anyone with `networks.view`
  can read it from the management page (existing behaviour for all OLT rows).
- The poller currently ships only an SNMP driver (`VsolV1600GSFDriver`) and
  `--simulate` mode; a live SNMP poll against this device will fail because SNMP
  (UDP 161) is disabled on the OLT. A telnet CLI driver is a future follow-up.

## Rollback Considerations

Delete the seeded row (`DELETE FROM olt_devices WHERE management_ip = '10.99.0.254' AND model = 'VSOL V1600GS-F';`).
No DDL changes to roll back.

## Testing Performed

- `php migration.php` applied the migration successfully.
- Queried `olt_devices` and confirmed the VSOL row is present with the intended values.
- Telnet connectivity and credentials verified interactively against `10.99.0.254`.

## Compatibility Notes

Backwards compatible; additive seed data only.

## Future Considerations

- Add `access_protocol` (snmp/ssh/telnet) columns and a VSOL telnet driver to
  `helpers/olt.php` so the poller can enumerate ONUs over telnet.
- Add an ONU-listing page ("all ONUs connected to the OLT") to centralize the view.
