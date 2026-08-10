# Change — Ticket View: GPS Fallback to Linked Node Coordinates

- **Timestamp:** 2026-08-10 20:05:00 (UTC+8)
- **Change ID:** NXR-20260810-200500
- **Extends:** NXR-20260810-195600

## Summary

The ticket view GPS display (ticket detail card + affected-subscriber rows) now
falls back to the subscriber's linked NAP/Access Point node coordinates when
the subscriber has no GPS of its own. Subscriber 10 (ticket 90) has NULL
lat/lng but its node (id 30, NAP) has `14.568209, 121.082843`, so GPS now shows
for it instead of being hidden.

## What Changed

- `pages/tickets/view.php`:
  - Main ticket query now joins `nodes` and selects `n.latitude AS node_latitude, n.longitude AS node_longitude`.
  - Affected subscribers query now joins `nodes` and selects the same node coords.
  - Added `$gpsPair()` helper returning `[lat, lng]` preferring the subscriber's
    own GPS and falling back to the node's.
  - Detail row and affected-row GPS use `$gpsPair` + `$gpsText`, so display and
    the live-map link both use the resolved coordinates.

## Why

- Subscribers frequently have no direct GPS but are linked to a NAP/Access
  Point node with coordinates; technicians still need a location on the ticket.

## Database Impact

- None. Reuses existing `nodes.latitude` / `nodes.longitude`. No migration.

## Rollback Considerations

- Revert the two query joins and drop the node fallback, restoring the
  subscriber-only GPS behavior of NXR-20260810-195600.

## Verification

- `php -l` clean on `pages/tickets/view.php`.
- Render of ticket 90: detail GPS row and affected-subscriber GPS both show
  `14.568209, 121.082843`; two live-map links.
- Ticket test suites: 45 + 44 + 39 + 81 passed, 0 failed.
