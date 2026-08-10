# Change — Ticket Repair: Assign Branch & Technician (Auto-Assign from Subscriber)

- **Timestamp:** 2026-08-10 18:48:00 (UTC+8)
- **Change ID:** NXR-20260810-184800
- **Extends:** NXR-20260810-184100

## Summary

The Repair tab of the New Ticket form now has **Assigned Branch** and
**Assigned Technician** fields. Selecting an affected subscriber auto-fills the
branch from the subscriber's branch and filters/auto-selects the technician
from that branch's team.

## What Changed

- `pages/tickets/new.php`:
  - Added `repair_branch_id` and `repair_assigned_to` selects to the Repair tab.
  - Subscriber query + `TICKET_SUBSCRIBERS` now include `branch_id`/`branch_name`.
  - Added `autoAssignRepairTeam()` and shared `filterAssignedByBranch()` helper;
    auto-assign runs on first selected subscriber (deep-link prefill or manual).
- `assets/js/crud.js`: repair submit path now sends `branch_id` and
  `assigned_to` from the new repair fields.
- `ajax/tickets/save.php`: `branch_id` now persisted for all ticket types
  (was install-only).

## Why

- Repair tickets should be routed to the branch that owns the affected
  subscriber and to a technician on that branch's team, without manual branch
  entry.

## Database Impact

- None. Reuses existing `tickets.branch_id` / `tickets.assigned_to`.

## Rollback Considerations

- Remove the Repair-tab selects and auto-assign JS, revert crud.js payload
  additions, and restore the install-only `branch_id` gate in save.php.

## Verification

- `php -l` clean on `pages/tickets/new.php` and `ajax/tickets/save.php`.
- Test suite: 81 passed, 0 failed.
- Render smoke test confirmed the new fields, `autoAssignRepairTeam`, subscriber
  branch data, and the crud.js payload wiring.
