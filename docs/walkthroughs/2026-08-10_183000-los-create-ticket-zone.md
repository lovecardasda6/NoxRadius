# Walkthrough — LOS Subscribers: Zone-Level Create Repair Ticket

- **Timestamp:** 2026-08-10 18:30:00 (UTC+8)
- **Change ID:** NXR-20260810-183000
- **Type:** Feature (LOS Subscribers / Tickets)
- **Extends:** NXR-20260810-130000 (LOS Subscribers: Create Repair Ticket Deep-Link)

## Summary

The LOS Subscribers page (`pages/networks/los-subscribers.php`) gains a
**Create Ticket** button on every **zone card** (wide-area group), completing
the outage workflow alongside the existing per-row and per-NAP entry points.
The zone button links to `pages/tickets/new.php` with all affected subscriber
ids in that zone as query params, so the New Ticket form opens with every LOS
subscriber of the zone already selected as chips and a descriptive repair text
pre-filled.

## Purpose

- Extend the one-click ticket workflow introduced in NXR-20260810-130000 to
  the zone (wide-area) level.
- Raise one repair ticket covering every affected client in a zone, mirroring
  the NAP card behaviour but aggregated by zone rather than by NAP.
- Keep the affected-subscriber model as the single source of truth: the
  ticket's affected list drives the post-repair health check.

## Scope

- `pages/networks/los-subscribers.php` — zone card Create Ticket button and
  per-zone subscriber id aggregation.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — new checks.

## Technical Details

### Zone card (`pages/networks/los-subscribers.php`)

- Per-zone subscriber ids are aggregated before the card HTML:
  `$zoneSubIds = array_map(fn($zs) => (int) $zs['subscriber_id'], $zone['subscribers']);`
- A description string is built:
  `$zoneDesc = 'Repair - LOS in Zone <zone_code> (N subscribers)';` (singular
  "subscriber" when exactly one).
- When `$canCreateTicket` is true (`auth_can('tickets.create')`), a full-width
  **Create Ticket** button renders below the **Blast SMS** button on the card,
  linking
  `new.php?affected=<id1,id2,...>&desc=<rawurlencode($zoneDesc)>`.

### Tests

`tests/test_ticket_affected_subscribers_20260810120000.php` gains checks for
the zone-level link: presence of the `zoneSubIds` aggregation and the
`'Repair - LOS in Zone '` description string. Test suite now reports **81
passed, 0 failed**.

## Files Modified

- `pages/networks/los-subscribers.php`
- `tests/test_ticket_affected_subscribers_20260810120000.php`

## Database Impact

- None. No schema change.

## API Impact

- None. Pure link navigation; no new endpoint.

## Infrastructure Impact

- None.

## Risks

- Low. Pre-fill is client-side; server-side validation of `affected_subscribers`
  in `ajax/tickets/save.php` remains the authority.

## Rollback Considerations

- Revert the zone-card button block and the `$zoneSubIds`/`$zoneDesc`
  aggregation in `pages/networks/los-subscribers.php`, and the added test
  checks. No data to undo.

## Testing Performed

- `php -l` clean on `pages/networks/los-subscribers.php` and the test file.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 81 passed,
  0 failed.
- Render smoke test (admin session): the zone card outputs
  `new.php?affected=1,43&desc=Repair%20-%20LOS%20in%20Zone%20DM-P1%20(2%20subscribers)`;
  per-row, per-NAP, and per-zone links all verified in the rendered HTML.

## Compatibility Notes

- Query params are plain `GET` links — no CSRF token needed for navigation;
  the subsequent form submit keeps the existing CSRF guard.
- Zone button is hidden when the user cannot create tickets, matching the
  per-row and per-NAP gating.

## Future Considerations

- Bulk-select LOS rows and create one ticket for the selection.
- Optional deduplication when the same subscriber is reachable through both
  NAP and zone entry points (New Ticket form already dedupes ids).
