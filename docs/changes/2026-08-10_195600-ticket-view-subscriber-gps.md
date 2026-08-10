# Change — Ticket View: Show Subscriber GPS Coordinates

- **Timestamp:** 2026-08-10 19:56:00 (UTC+8)
- **Change ID:** NXR-20260810-195600
- **Extends:** NXR-20260810-193100

## Summary

The ticket detail view now displays the subscriber's GPS coordinates in two
places:

1. **Ticket detail card** — a "GPS Coordinates" row next to Subscriber (when the
   ticket's `subscriber_id` has lat/lng set).
2. **Affected Subscribers table** — a compact GPS line under each affected
   subscriber's name.

Both render as a live-map deep link (`pages/live-maps/index.php?focus_lat=...&focus_lng=...&focus_name=...`).

## What Changed

- `pages/tickets/view.php`:
  - Main ticket query now selects `s.latitude, s.longitude`.
  - Added a `$gpsText` closure that formats coords with trailing-zero trimming
    (same convention as the subscriber view page).
  - Added the GPS Coordinates `<dt>/<dd>` row in the ticket detail card.
  - Affected subscribers query now selects `s.latitude, s.longitude`.
  - Added the per-row GPS line under the subscriber name in the affected table.
- No new files, no JS, no backend changes.

## Why

- Technicians need the affected subscriber's location on the ticket view to
  route the repair visit without leaving the page or opening each subscriber
  record individually.

## Database Impact

- None. Reuses existing `subscribers.latitude` / `subscribers.longitude`
  (DECIMAL(10,7), nullable). No migration.

## Rollback Considerations

- Remove the GPS row and per-row GPS line from `pages/tickets/view.php`; revert
  the two query column additions. No data migration required.

## Verification

- `php -l` clean on `pages/tickets/view.php`.
- Render smoke tests with a subscriber that has coordinates: main "GPS
  Coordinates" row present, affected-table GPS line present, two live-map links
  generated, formatting shows e.g. `9.613116, 123.8674`.
- Render check with a subscriber with NULL coords: both elements correctly
  hidden.
- Ticket test suites: 45 + 44 + 39 + 81 passed, 0 failed.
