# Change — High Readings Menu (ONU Optical Power > -23 dBm)

- **Timestamp:** 2026-08-11 15:49:14 (UTC+8)
- **Change ID:** NXR-20260811-154914
- **Extends:** (none — new feature)

## Summary

A new **High Readings** page lists every subscriber whose latest polled ONU
optical receive power (ONU_Rx) is **above -23 dBm** (strong signal). It reads
the stored `onu_link_status.onu_rx` values written by the OLT poller
(`cron/olt_onu_status.php`), so the page is a reporting view over data the
poller already collects — it does not itself talk to the OLT.

## What Changed

- `pages/networks/high-readings.php` (new): permission-gated
  (`networks.view`) page that:
  - Joins `onu_link_status` → `subscriber_onu` → `subscribers` (serial-first,
    then PON/ONU fallback, same mapping as LOS Subscribers), plus OLT, zone and
    NAP lookups.
  - Filters rows with a non-empty `onu_rx`, then keeps only numeric readings
    strictly greater than `-23.0` dBm (comparison done in PHP for
    MySQL/SQLite portability).
  - Sorts by ONU Rx descending (strongest first).
  - Renders a DataTable with columns: `#` (incremental row number), Subscriber
    (linked, with Account ID), Zone, OLT, PON / ONU, ONT Serial, ONU Rx
    (warning badge), OLT Rx, Last Seen, and a Ticket action when the user has
    `tickets.create`.
- `templates/partials/sidebar.php`: added the **High Readings** menu item in
  the **Main** section, right after Monitoring (per the user's choice after the
  CRM section was removed in a concurrent sidebar refactor).
- `tests/test_high_readings_20260811154914.php` (new): 20 checks covering page
  source (guard, joins, threshold, table, ticket action), sidebar placement,
  and data semantics (above threshold included, below/boundary/empty/
  non-numeric excluded).
- `tests/test_los_subscribers_map_20260808233000.php`: updated a stale
  assertion — the page no longer renders the "Wide Area" badge (removed in the
  LOS page simplification), so the check now asserts its absence.

## Why

- The user asked for a CRM menu that surfaces subscribers whose OLT optical
  status reading is above -23 dBm, so technicians can identify strong-signal
  subscribers at a glance.

## Database Impact

- None. Uses existing `onu_link_status.onu_rx` / `olt_rx` columns and the
  existing OLT poller. No migration.

## Rollback Considerations

- Remove `pages/networks/high-readings.php`, drop the sidebar entry, delete the
  new test. The LOS test assertion is independent of this feature.

## Verification

- `php -l` clean on the new page, the sidebar, and both tests.
- `test_high_readings_20260811154914.php`: 20 passed, 0 failed.
- `test_los_subscribers_map_20260808233000.php`: 30 passed, 0 failed.
- `test_sidebar_categories_20260801_095435.php`: 88 passed, 0 failed.
- Render smoke test: page outputs a single balanced `</main>` / `</html>` /
  `</body>`, balanced divs, the High Readings title, the DataTable, and the
  sidebar menu item.
