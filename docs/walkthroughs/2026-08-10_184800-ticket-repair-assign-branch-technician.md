# Walkthrough — Ticket Repair: Assign Branch & Technician (Auto-Assign from Subscriber)

- **Timestamp:** 2026-08-10 18:48:00 (UTC+8)
- **Change ID:** NXR-20260810-184800
- **Type:** Feature (Tickets / Repair form)
- **Extends:** NXR-20260810-184100 (removed Subscription field)

## Summary

The **Repair** tab of the New Ticket form (`pages/tickets/new.php`) gains
**Assigned Branch** and **Assigned Technician** fields. When a subscriber is
selected (either manually or via the LOS deep-link), the branch is auto-filled
from the subscriber's own branch and the technician list is filtered to that
branch's team, then the first available technician is auto-selected. Both
values are persisted on the ticket.

## Purpose

- Repair technicians operate per branch; assigning a ticket must target the
  branch the affected subscriber belongs to.
- Reduce manual entry: choosing an affected subscriber already tells the system
  which branch owns the issue, so branch and technician are derived
  automatically.
- Match the Install tab's existing Assigned Branch / Assigned Personnel
  behaviour, which already filtered employees by branch.

## Scope

- `pages/tickets/new.php` — Repair tab fields, subscriber branch data, and
  auto-assign JS.
- `assets/js/crud.js` — send `branch_id` / `assigned_to` on the repair submit
  path.
- `ajax/tickets/save.php` — persist `branch_id` for repair tickets (previously
  install-only).

## Technical Details

### Repair tab fields (`pages/tickets/new.php`)

- Added `repair_branch_id` (Assigned Branch) and `repair_assigned_to`
  (Assigned Technician) selects in the Repair tab, each `col-md-6`, between
  Date & Time of Repair and Description. Distinct ids/names avoid colliding
  with the Install tab's `branch_id` / `assigned_to`.
- The subscriber query now selects `s.branch_id, b.name AS branch_name`
  (`LEFT JOIN branches`), and `TICKET_SUBSCRIBERS` carries `branch_id` /
  `branch_name`.

### Auto-assign logic

- `autoAssignRepairTeam(sub)`:
  - returns early when `sub.branch_id <= 0`;
  - sets `#repair_branch_id` to the subscriber's branch;
  - rebuilds `#repair_assigned_to` via `filterAssignedByBranch` so only that
    branch's employees appear;
  - auto-selects the first non-empty employee option.
- `filterAssignedByBranch($branchSel, $empSel)` is the shared helper (also used
  by the Install tab and the branch `change` handlers).
- Called for the first selected subscriber in `prefillAffectedFromQuery()`
  (LOS deep-link) and in the manual subscriber-add handler.

### Submit payload (`assets/js/crud.js`)

- Repair path now sends `data.branch_id = $("#repair_branch_id").val()` and
  `data.assigned_to = $("#repair_assigned_to").val()`.

### Persistence (`ajax/tickets/save.php`)

- `branch_id` is now stored for all ticket types (was gated to install only).
  `assigned_to` was already stored unconditionally.

## Files Modified

- `pages/tickets/new.php`
- `assets/js/crud.js`
- `ajax/tickets/save.php`

## Database Impact

- None. Uses existing `tickets.branch_id` / `tickets.assigned_to` columns.

## API Impact

- `ajax/tickets/save.php` now accepts `branch_id` for repair tickets.

## Infrastructure Impact

- None.

## Risks

- Low. `branch_id`/`assigned_to` were already validated as ints server-side;
  the technician dropdown is filtered client-side by branch but the server
  stores whatever is submitted.

## Rollback Considerations

- Remove the two Repair-tab selects, the `autoAssignRepairTeam` call sites, the
  crud.js repair payload lines, and restore the install-only `branch_id` gate
  in save.php.

## Testing Performed

- `php -l` clean on `pages/tickets/new.php` and `ajax/tickets/save.php`.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 81 passed,
  0 failed.
- Render smoke test (admin session): `new.php` contains the two Repair-tab
  selects, `autoAssignRepairTeam`, and subscriber `branch_id`/`branch_name`
  data; `crud.js` sends the repair branch/technician payload.

## Compatibility Notes

- Install tab unchanged. Existing tickets keep their stored branch/assignee.
- If a subscriber has no branch, no auto-assign happens and the user can pick
  branch/technician manually.

## Future Considerations

- Consider server-side enforcement that the assigned technician belongs to the
  assigned branch.
