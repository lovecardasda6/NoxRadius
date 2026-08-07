# Walkthrough — All ONUs list on Monitoring page

## Summary

Added a full "All ONUs" DataTable to the Monitoring page
(`pages/main/monitoring.php`) showing every tracked ONU from `onu_link_status`
(online and offline alike), in addition to the existing "OLT Alarms" table which
only shows non-online rows.

## Purpose

Operators wanted a single place to see the complete ONU inventory behind the
OLTs — not just active alarms — so they can verify every connected ONU, its link
state, and its subscriber mapping at a glance.

## Scope

- `pages/main/monitoring.php`: added an `$onus` query (all rows from
  `onu_link_status` joined with `olt_devices`, `subscriber_onu`, `subscribers`),
  a new "All ONUs" card with a DataTable, and its client-side initialisation with
  the incremental row-number column required by the DataTables convention.
- No schema or migration changes.

## Technical Details

- The All ONUs table is rendered server-side from `$onus` and paginated client-side
  via DataTables (`data-page-length="25"`).
- Columns: `#` (incremental row number per displayed dataset), OLT (model + IP),
  PON / ONU, ONT Serial, State (colour badge via `olt_state_color()` /
  `olt_state_label()`), Raw State, Subscriber (link to subscriber view, else
  "Unmapped"), Last Seen, Last Change, Actions (link to `onu-info.php`).
- The existing alarm table and stat tiles are unchanged. The "ONUs Tracked" tile
  already reflected `COUNT(*) FROM onu_link_status` and now matches the visible
  list.
- Permission guard unchanged: page still requires `networks.view`.

## Files Modified

- `pages/main/monitoring.php`

## Database Impact

None (read-only query on existing `onu_link_status`).

## API Impact

None.

## Infrastructure Impact

None.

## Risks

- The table grows with every polled ONU; client-side DataTables with server-side
  HTML rendering is fine for typical GPON OLT sizes (hundreds of ONUs). For very
  large deployments a server-side DataTables mode may be needed later.

## Rollback Considerations

Remove the added "All ONUs" card block and its DataTable initialisation; no data
changes were made.

## Testing Performed

- `php -l pages/main/monitoring.php` — no syntax errors.
- `tests/test_monitoring_all_onus_20260807004600.php` — 8/8 passed (renders,
  All ONUs card present, alarm card preserved, permission guard intact, row-number
  column initialised).

## Compatibility Notes

Backwards compatible; purely additive UI.

## Future Considerations

- Poll the VSOL OLT over telnet to populate real ONUs (the current poller only
  ships an SNMP driver; SNMP is disabled on this device).
- Consider server-side DataTables pagination if ONU counts grow large.
