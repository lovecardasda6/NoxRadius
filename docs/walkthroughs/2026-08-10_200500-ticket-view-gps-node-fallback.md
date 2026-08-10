# Walkthrough — Ticket View: GPS Fallback to Linked Node Coordinates

- **Timestamp:** 2026-08-10 20:05:00 (UTC+8)
- **Change ID:** NXR-20260810-200500
- **Type:** UI Enhancement (Tickets)
- **Extends:** NXR-20260810-195600

## Summary

The GPS coordinates shown on the ticket view now resolve from the subscriber's
own `latitude`/`longitude` first, and fall back to the subscriber's linked
NAP/Access Point node coordinates when the subscriber has no GPS. This applies
to both the ticket detail "GPS Coordinates" row and every row in the Affected
Subscribers & Post-Repair Health table.

## Purpose

- Ensure affected subscribers without a directly-entered GPS still show a
  usable location on the ticket view, because they are linked to a network
  node (NAP/Access Point) that carries coordinates.

## Scope

- `pages/tickets/view.php` only.

## Technical Details

- Both queries gain a `LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL`
  and select `n.latitude AS node_latitude, n.longitude AS node_longitude`.
- New `$gpsPair()` closure returns `[lat, lng]`:
  - uses the subscriber's `latitude`/`longitude` when present,
  - otherwise uses the node's `node_latitude`/`node_longitude`,
  - returns `[null, null]` only when neither source has coordinates.
- The detail "GPS Coordinates" row and the affected-subscriber GPS line both
  call `$gpsPair()` first, then render via `$gpsText()` and build the live-map
  link with the resolved values.
- Null values are cast explicitly, so rows with neither source of coordinates
  still render nothing extra.

## Files Modified

- `pages/tickets/view.php`

## Database Impact

- None. Uses existing nullable `subscribers.latitude`/`longitude` and
  `nodes.latitude`/`longitude`. No migration.

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. Read-only display change; guarded by null checks; both sources reuse
  existing columns.

## Rollback Considerations

- Remove the `nodes` joins and `$gpsPair()` fallback, restoring subscriber-only
  GPS (NXR-20260810-195600 behavior). No data migration required.

## Testing Performed

- `php -l` clean.
- Render of ticket 90 (subscriber 10 with NULL GPS but node 30 with coords):
  detail GPS row and affected-subscriber GPS line both display
  `14.568209, 121.082843`; two `focus_lat=` map links.
- Full ticket test suites (45 + 44 + 39 + 81 assertions) pass.

## Compatibility Notes

- Coordinates remain nullable; subscribers without GPS and without a linked
  node with GPS are unaffected.
- Display and link use the same trailing-zero trimming as before.

## Future Considerations

- If subscriber pages should also show the node-coordinate fallback, apply the
  same `$gpsPair` logic in `pages/subscribers/view.php`.
