# Change — ONU Subscriber Mapping is Serial-First (VSOL)

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-014000
- **Type:** Feature / Fix (Networks / Subscribers)
- **References:** NXR-20260808-231500 (LOS Subscribers), NXR-20260808-230000 (OLT ONU alerts)

## Summary

Subscriber↔ONU matching is now **serial-first** using `subscriber_onu.ont_serial`
(the fixed ONT serial) instead of PON/index, because VSOL PON port / ONU index
change dynamically when an ONU is deleted and re-added. Serial-first joins keep
link status, alerts, and live optical/timestamp data consistent across slot
changes, and the poller upsert self-heals legacy duplicate/case-variant rows.

## Files Created

- `database/migrations/20260809010000_add_onu_link_status_serial_index.sql`
- `tests/test_serial_mapping_20260809013000.php`
- `docs/feature/changelog/networks/change_log_20260809_014000.md`
- `docs/walkthroughs/2026-08-09_014000-onu-serial-mapping.md`

## Files Modified

- `helpers/olt.php` — serial-aware upsert (relocate-on-reappear, delete
  stale/displaced rows, uppercase serials), `olt_link_status_by_serial()`,
  `olt_resolve_live_onu_by_serial()`.
- `ajax/networks/onu_live_fetch.php` — resolves `ont_serial` → current index,
  then index-based `fetchOnuInfo()`.
- `pages/networks/onu-info.php`, `pages/networks/onu-authorize.php` — serial-first
  row resolution, serial-aware tagging, `NX_ONU_SERIAL` for live fetch.
- `pages/main/monitoring.php` — serial-first join; View/Map/JS links pass
  `ont_serial`.
- `pages/networks/los-subscribers.php`, `pages/networks/waiting-auth.php`,
  `pages/subscribers/view.php` — serial-first joins.
- `helpers/onu_alert.php` — `onu_alert_offenders` join; recovered resolve by serial.
- `templates/partials/sidebar.php` — LOS badge count serial-first join.
- `project-init/structure.md` — test listing updated.

## Migrations Added

- `20260809010000_add_onu_link_status_serial_index.sql` (applied):
  `ALTER TABLE onu_link_status ADD INDEX idx_link_serial (olt_id, ont_serial);`

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. PON/index fallback retained for serial-less rows; live fetch still uses
  index-based optical model after serial→index resolution.

## Security Implications

- All pages remain behind their existing permission guards; `ont_serial` is
  validated/normalized; output escaped as before.

## Rollback Requirements

- Revert serial-first WHERE clauses and live-endpoint resolution calls; drop
  `idx_link_serial` if the migration must be reversed (additive index, safe).

## Verification

- `tests/test_serial_mapping_20260809013000.php` — 37 passed, 0 failed.
- Regressions: subscriber_onu_serial 20/20, los_subscribers_map 30/30,
  waiting_auth 25/25, olt_onu_status 95/95, sms_blast_tracking 51/51,
  onu_authorize 39/39, link-status time-fields 16/16, rx-power 10/10.
- Real-data dry-run (rolled back): legacy duplicate `FHTT99D176D0` /
  `FHTT99d176d0` collapses to one uppercase row at the current slot.

## Compatibility Notes

- Old index-only rows still resolve via PON/index fallback.

## Change Log

See `docs/feature/changelog/networks/change_log_20260809_014000.md`.
