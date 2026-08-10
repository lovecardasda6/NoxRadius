# Walkthrough — Tickets: "Group Repair" for Multi-Subscriber Tickets

- **Timestamp:** 2026-08-10 21:22:00 (UTC+8)
- **Change ID:** NXR-20260810-212200
- **Type:** UI Enhancement (Tickets)
- **Extends:** NXR-20260810-200500

## Summary

When a ticket has more than one affected subscriber, it is now labeled
**Group Repair** throughout the ticket UI instead of showing only the first
subscriber's name. The ticket detail page shows the group badge, the count, and
all affected subscriber names; the List and Escalated tables show the group
badge in the Subscriber column; and the New Ticket form auto-suggests a
"Group Repair" subject once a second subscriber is added.

## Purpose

- Make multi-subscriber (group) tickets immediately recognizable in every view,
  since the previous behavior displayed only the first subscriber and hid the
  group nature of the ticket.

## Scope

- `pages/tickets/view.php`
- `pages/tickets/index.php`
- `pages/tickets/escalated.php`
- `pages/tickets/new.php`
- `tests/test_ticket_affected_subscribers_20260810120000.php`

## Technical Details

- **Definition:** a ticket is a group repair when
  `count(ticket_subscribers rows for the ticket) > 1`.
- `view.php`:
  - `$isGroupRepair = count($affectedRows) > 1;`
  - `$affectedNames = array_map(fn ($r) => (string) $r['subscriber_name'], $affectedRows);`
  - The Subscriber `<dt>` becomes "Affected Group" and the `<dd>` renders a
    primary "Group Repair" badge, a muted "N affected subscribers" hint, and the
    comma-separated names (HTML-escaped).
  - The detail-card "GPS Coordinates" row is only rendered when
    `!$isGroupRepair`; group members still show their individual GPS in the
    Affected Subscribers health table.
- `index.php` / `escalated.php`:
  - Both queries select
    `(SELECT COUNT(*) FROM ticket_subscribers ts WHERE ts.ticket_id = t.id AND ts.deleted_at IS NULL) AS affected_count`.
  - The Subscriber cell renders the Group Repair badge + count when
    `affected_count > 1`, otherwise the linked subscriber name.
- `new.php`:
  - In `renderAffectedChips()`, after updating chips/selection, if
    `selectedAffected.length > 1` and `$("#subject").val()` is empty, the
    subject is set to `Group Repair - N subscribers`. A user-typed subject is
    never overwritten.

## Files Modified

- `pages/tickets/view.php`
- `pages/tickets/index.php`
- `pages/tickets/escalated.php`
- `pages/tickets/new.php`
- `tests/test_ticket_affected_subscribers_20260810120000.php`

## Database Impact

- None. Uses existing `ticket_subscribers` table for counting; no migration.

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. Pure read/display change plus an optional subject suggestion; counts come
  from the existing `ticket_subscribers` table.

## Rollback Considerations

- Revert the three page display blocks and the JS subject suggestion; restore
  the previous Subscriber cell in index.php. No data migration required.

## Testing Performed

- `php -l` clean on all four pages and the test.
- Render smoke tests:
  - Ticket 165 (2 affected): detail shows "Group Repair", "2 affected
    subscribers", and both names (CARTAJENA, PAREDES).
  - `index.php` renders the Group Repair badge; `escalated.php` renders (no
    urgent tickets in DB, so no badge visible there, code path present).
  - `new.php` contains the Group Repair subject auto-suggestion logic.
- Ticket test suites:
  - `test_ticket_affected_subscribers_20260810120000.php` — 81 passed, 0 failed.
  - `test_tickets_20260804110000.php` — 45 passed, 0 failed.
  - `test_tickets_service_tabs_20260806_170000.php` — 44 passed, 0 failed.
  - `test_tickets_views_20260806_150000.php` — 39 passed, 0 failed.

## Compatibility Notes

- Single-subscriber tickets render exactly as before (linked subscriber name).
- The Group Repair badge appears only when more than one subscriber is listed in
  `ticket_subscribers`.

## Future Considerations

- If desired, the subject suggestion could also read the ticket type
  (repair/install) and name install groups accordingly.
