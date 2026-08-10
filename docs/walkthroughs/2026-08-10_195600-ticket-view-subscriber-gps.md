# Walkthrough — Ticket View: Show Subscriber GPS Coordinates

- **Timestamp:** 2026-08-10 19:56:00 (UTC+8)
- **Change ID:** NXR-20260810-195600
- **Type:** UI Enhancement (Tickets)
- **Extends:** NXR-20260810-193100

## Summary

When viewing a ticket, the subscriber's GPS coordinates now appear on the
ticket detail card (next to Subscriber) and, for every affected subscriber, as
a compact line under the subscriber's name in the Affected Subscribers table.
Both are clickable live-map links that open the live map centered on that
subscriber.

## Purpose

- Give technicians the location of the ticket's subscriber and all affected
  subscribers at a glance, so repair routes can be planned without opening each
  subscriber record or the map separately.

## Scope

- `pages/tickets/view.php` only.

## Technical Details

- The main ticket query gains `s.latitude, s.longitude` (from the `subscribers`
  join on `t.subscriber_id`).
- The affected subscribers query gains `s.latitude, s.longitude`.
- A `$gpsText(?string $lat, ?string $lng)` closure formats the pair using the
  same trailing-zero trimming used by `pages/subscribers/view.php`
  (`rtrim(rtrim($val, '0'), '.')`), producing e.g. `9.613116, 123.8674`.
- Each GPS display is an anchor to
  `BASE_URL/pages/live-maps/index.php?focus_lat=...&focus_lng=...&focus_name=...`
  (URL-encoded), opened in a new tab (`target="_blank"`).
- Elements are only rendered when both lat and lng are non-null/non-empty, so
  subscribers without coordinates show nothing extra.

## Files Modified

- `pages/tickets/view.php`

## Database Impact

- None. Uses existing nullable `subscribers.latitude` / `subscribers.longitude`
  columns; no migration.

## API Impact

- None. No backend/API changes.

## Infrastructure Impact

- None.

## Risks

- Low. Read-only display change; guarded by null checks.

## Rollback Considerations

- Remove the GPS row and per-row GPS line plus the two query column additions
  in `pages/tickets/view.php`. No data migration required.

## Testing Performed

- `php -l` clean.
- Render smoke tests:
  - Subscriber with coords (lat 9.6131160, lng 123.8674000): main GPS row
    present, affected-table GPS line present, two `focus_lat=` map links,
    display `9.613116, 123.8674`.
  - Subscriber with NULL coords: GPS row and affected-line both hidden.
- Full ticket test suites (45 + 44 + 39 + 81 assertions) pass.

## Compatibility Notes

- Coordinates remain nullable; existing subscribers without GPS data are
  unaffected.
- Uses the same formatting/link convention as the subscriber view page.

## Future Considerations

- If coordinate display is wanted on the ticket List/Escalated tables as well,
  add a similar join + column there.
