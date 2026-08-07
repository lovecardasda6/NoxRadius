# Changelog — All ONUs list on Monitoring

- **Timestamp:** 2026-08-07 00:50:54 UTC
- **Change ID:** NXR-20260807-005054
- **Module:** monitoring / networks
- **Type:** enhancement

## What changed

Added a complete "All ONUs" table to the Monitoring page
(`pages/main/monitoring.php`). It lists every ONU in `onu_link_status` — online and
offline — alongside the existing alarms-only table, with per-ONU state badges,
subscriber mapping, last seen / last change, and a link to ONU info.

## Files

- Modified: `pages/main/monitoring.php`
- Created: `docs/walkthroughs/2026-08-07_005054-all-onus-monitoring.md`
- Created: `docs/feature/changelog/networks/change_log_2026-08-07_005054.md`
- Created: `tests/test_monitoring_all_onus_20260807004600.php`

## Data

Read-only presentation of existing `onu_link_status` data. No schema or data changes.

## Notes

- Alarm table, stat tiles, and permission gate (`networks.view`) are unchanged.
- DataTables row-number column on the new table follows the project convention.