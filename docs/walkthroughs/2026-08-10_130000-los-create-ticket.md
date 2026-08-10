# Walkthrough — LOS Subscribers: Create Repair Ticket Deep-Link

- **Timestamp:** 2026-08-10 13:00:00 (UTC+8)
- **Change ID:** NXR-20260810-130000
- **Type:** Feature (LOS Subscribers / Tickets)

## Summary

The LOS Subscribers page (`pages/networks/los-subscribers.php`) gains **Create
Ticket** entry points: a **Ticket** button in each LOS table row and a **Create
Ticket** button on every NAP summary card. Both link to
`pages/tickets/new.php` with the affected subscriber ids and a descriptive
repair text as query params, so the New Ticket form opens with the affected
subscribers already selected as chips. This completes the outage workflow:
spot LOS clients → raise one repair ticket for all of them → repair → run
**Check Health** to confirm they are back online.

## Purpose

- Turn the LOS alarm list into a one-click ticket workflow.
- Keep the affected-subscriber model introduced in NXR-20260810-120000 as the
  single source of truth: the ticket's affected list drives the post-repair
  health check.
- Wide-area NAP outages get one ticket covering every affected client in that
  NAP.

## Scope

- `pages/tickets/new.php` — deep-link prefill support.
- `pages/networks/los-subscribers.php` — Create Ticket buttons.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — new checks.

## Technical Details

### New Ticket page (`pages/tickets/new.php`)

Server side, before rendering:

- `$_GET['affected']` is split on commas, cast to `int`, de-duplicated, and
  validated against `subscribers` (only existing, non-deleted ids survive).
- `$_GET['desc']` is trimmed into a description prefill.
- Both are exposed to JS as `TICKET_PRESELECTED` and `TICKET_PRESELECTED_DESC`.

Client side:

- `prefillAffectedFromQuery()` looks each preselected id up in
  `TICKET_SUBSCRIBERS`, pushes matching objects into `selectedAffected`,
  pre-fills `#repair_plan_id` from the first subscriber's plan, fills
  `#repair_description` from the `desc` param, and calls `renderAffectedChips()`
  so the hidden `affected_subscribers[]` inputs are created before submit.
- Runs once on page load, before `CRUD.initNewTicket()` binds submit.

### LOS page (`pages/networks/los-subscribers.php`)

- `$canCreateTicket = auth_can('tickets.create')` gates both buttons.
- **Table row:** a **Ticket** link
  (`new.php?affected=<subscriber_id>&desc=Repair - LOS for <name> (ONT ...)`)
  in a new **Ticket** column (header/colspan adjusted; hidden when the user
  cannot create tickets).
- **NAP card:** a **Create Ticket** button
  (`new.php?affected=id1,id2,...&desc=Repair - LOS in NAP <name> (N subscribers)`)
  using the `subscriber_ids` array added to the NAP LOS summary during
  aggregation.

### Tests

`tests/test_ticket_affected_subscribers_20260810120000.php` gains 8 checks:
permission flag present, per-row link, NAP link + `subscriber_ids`, gating, and
the four `new.php` prefill markers (`affected`, `desc`, `TICKET_PRESELECTED`,
`prefillAffectedFromQuery`).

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

- Revert `pages/tickets/new.php`, `pages/networks/los-subscribers.php`, and the
  test additions. No data to undo.

## Testing Performed

- `php -l` clean on both pages and the test file.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 80 passed,
  0 failed.
- Render smoke test: `new.php?affected=<id>&desc=...` outputs
  `TICKET_PRESELECTED = [<id>]`, the description JSON, and calls
  `prefillAffectedFromQuery()`; `los-subscribers.php` (admin session) renders
  the row Ticket column, header, and NAP Create Ticket button.

## Compatibility Notes

- Query params are plain `GET` links — no CSRF token needed for navigation;
  the subsequent form submit keeps the existing CSRF guard.

## Future Considerations

- Zone-level "Create Ticket" action mirroring the NAP card.
- Bulk-select LOS rows and create one ticket for the selection.
