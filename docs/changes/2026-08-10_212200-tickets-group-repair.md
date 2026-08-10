# Change — Tickets: "Group Repair" for Multi-Subscriber Tickets

- **Timestamp:** 2026-08-10 21:22:00 (UTC+8)
- **Change ID:** NXR-20260810-212200
- **Extends:** NXR-20260810-200500

## Summary

Tickets that list more than one affected subscriber now display as a
**Group Repair** instead of showing only the first subscriber's name:

- **Ticket detail** (`view.php`): the Subscriber row becomes "Affected Group"
  with a "Group Repair" badge, the affected count, and the comma-separated
  subscriber names. The detail-card GPS row is hidden for group tickets (each
  affected subscriber still shows its own GPS in the health table).
- **Ticket List** (`index.php`) and **Escalated** (`escalated.php`): the
  Subscriber column shows a "Group Repair" badge + "N affected subscribers".
- **New Ticket** (`new.php`): when a second affected subscriber is selected and
  the subject is still empty, the subject is auto-suggested as
  `Group Repair - N subscribers`.

## What Changed

- `pages/tickets/view.php`: added `$isGroupRepair` flag (affected count > 1) and
  `$affectedNames` list; replaced the Subscriber row with the grouped display;
  guarded the detail GPS row with `!$isGroupRepair`.
- `pages/tickets/index.php`: added `affected_count` subquery (already present);
  replaced the Subscriber cell to show the Group Repair badge when > 1 affected.
- `pages/tickets/escalated.php`: added the `affected_count` subquery and the
  same grouped Subscriber cell.
- `pages/tickets/new.php`: `renderAffectedChips()` auto-suggests the Group
  Repair subject when 2+ subscribers are selected and the subject is empty.
- `tests/test_ticket_affected_subscribers_20260810120000.php`: updated the
  badge assertion to expect the Group Repair badge.

## Why

- Multi-subscriber tickets were ambiguous: only the first subscriber's name was
  shown, so users could not tell a ticket was a group outage/repair.

## Database Impact

- None. Uses existing `ticket_subscribers` counts. No migration.

## Rollback Considerations

- Revert the grouped display blocks in the three pages and the JS subject
  suggestion; restore the old Subscriber cell/badge in index.php. No data
  migration required.

## Verification

- `php -l` clean on `view.php`, `index.php`, `escalated.php`, `new.php`.
- Render of ticket 165 (2 affected): detail shows "Group Repair" + 2 affected
  subscribers + both names; index shows the Group Repair badge.
- Ticket test suites: 45 + 44 + 39 + 81 passed, 0 failed.
