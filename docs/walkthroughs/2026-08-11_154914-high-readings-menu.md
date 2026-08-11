# Walkthrough — High Readings Menu (ONU Optical Power > -23 dBm)

- **Timestamp:** 2026-08-11 15:49:14 (UTC+8)
- **Change ID:** NXR-20260811-154914
- **Type:** New reporting page (Networks/Main)
- **Extends:** (none — new feature)

## Summary

The **High Readings** page reports subscribers whose latest stored ONU optical
receive power (ONU_Rx) is above **-23 dBm**. It is a read-only view over the
`onu_link_status` rows produced by the existing OLT poller, surfaced under the
**Main** section of the sidebar (next to Monitoring).

## Purpose

- Give technicians a single list of subscribers with strong optical receive
  power, using readings the OLT poller already captures via
  `show onu rx-power` (`ONU_Rx`), so no new polling is required.

## Scope

- `pages/networks/high-readings.php` (new)
- `templates/partials/sidebar.php` (menu item)
- `tests/test_high_readings_20260811154914.php` (new)
- `tests/test_los_subscribers_map_20260808233000.php` (stale assertion fix)

## Technical Details

### Data source

- `onu_link_status.onu_rx` holds the ONU receive power in dBm (e.g.
  `-20.00`, `1.07`) as written by `olt_upsert_link_status()` during the OLT
  poller tick. Values come from the VSOL driver's `show onu rx-power`
  parsing in `helpers/olt.php` (`parseOnuRxPower()`).
- The page does **not** open a Telnet session; it only queries the stored rows.

### Query

- `onu_link_status ol` is joined to `olt_devices`, then to `subscriber_onu`
  using the same two-branch mapping as the LOS page:
  1. serial-first: `ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial`
  2. fallback slot: `ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND
     so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index`
- Subscribers are joined with `deleted_at IS NULL`; zones and nodes are
  `LEFT JOIN`ed for display.
- The SQL only excludes empty readings
  (`ol.onu_rx IS NOT NULL AND ol.onu_rx <> ""`); the numeric threshold is
  applied in PHP to keep the query portable across MySQL and SQLite:

  ```php
  $thresholdDbm = -23.0;
  if ($onuRx === '' || !is_numeric($onuRx)) continue;
  if ((float) $onuRx <= $thresholdDbm) continue;
  ```

- The boundary is **strict**: `-23.00` is not "above" -23 and is excluded.

### Display

- Rows are sorted by ONU Rx descending so the strongest signal is first.
- DataTable columns: `#` (incremental row number, generated in the
  `drawCallback` per DataTables convention), Subscriber (linked to the profile,
  with Account ID), Zone, OLT, PON / ONU, ONT Serial, ONU Rx (warning badge),
  OLT Rx, Last Seen, and a Ticket action button (only when the user holds
  `tickets.create`) pre-filling `new.php?affected=..&desc=..`.
- An empty state row explains that polling is required when there are no
  matching readings.

## Files Modified

- `pages/networks/high-readings.php` (new)
- `templates/partials/sidebar.php`
- `tests/test_high_readings_20260811154914.php` (new)
- `tests/test_los_subscribers_map_20260808233000.php`

## Database Impact

- None. No migration, no new columns, no schema change.

## API Impact

- None. No AJAX endpoint was added or changed.

## Infrastructure Impact

- None. The existing OLT poller already stores `onu_rx`; no cron change.

## Risks

- Low. The page is read-only and reuses existing data and the established
  subscriber-mapping rules.
- The concurrent sidebar refactor removed the CRM section mid-session; the menu
  was placed in the **Main** section after explicit user confirmation.

## Rollback Considerations

- Delete the page, remove the sidebar entry, delete the new test, and revert
  the LOS test assertion. No data migration required.

## Testing Performed

- `php -l` clean on `pages/networks/high-readings.php`,
  `templates/partials/sidebar.php`, and both test files.
- `test_high_readings_20260811154914.php` — 20 passed, 0 failed:
  - Page source: `networks.view` guard, `onu_link_status` join,
    `subscriber_onu` mapping, zone/node joins, empty-rx filter, `-23.0`
    threshold, `hrTable` container, ONU Rx / OLT Rx columns, warning badge,
    ticket action.
  - Sidebar: High Readings menu present and linked, under the Main section.
  - Data semantics (transactional): `-20.00` included; `-28.00`, exactly
    `-23.00`, empty, and non-numeric (`N/A`) all excluded.
- `test_los_subscribers_map_20260808233000.php` — 30 passed, 0 failed.
- `test_sidebar_categories_20260801_095435.php` — 88 passed, 0 failed.
- Render smoke test: balanced markup (one `</main>`, `</html>`, `</body>`, div
  balance 0), High Readings title, DataTable, and sidebar menu rendered.

## Compatibility Notes

- Subscribers with no `onu_rx` value or with readings at/below -23 dBm do not
  appear.
- Menu requires `networks.view`, matching the LOS Subscribers and Monitoring
  pages.

## Future Considerations

- The threshold (-23 dBm) is currently a hardcoded constant; it could become a
  configurable setting if users want to tune it per deployment.
- The page could later surface `olt_rx`-based filtering or a per-zone summary
  similar to LOS Subscribers.
