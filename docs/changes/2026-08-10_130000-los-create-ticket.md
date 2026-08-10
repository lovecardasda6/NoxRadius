# Change — LOS Subscribers: Create Repair Ticket Deep-Link

- **Date:** 2026-08-10
- **Change ID:** NXR-20260810-130000
- **Type:** Feature (LOS Subscribers / Tickets)
- **References:** NXR-20260810-120000 (multi-subscriber affected list & health check), NXR-20260808-231500 (LOS subscribers page)

## Summary

The **LOS Subscribers** page now offers **Create Ticket** actions: one per LOS
subscriber row and one per NAP card (wide-area). Clicking opens the New Ticket
form with those subscribers pre-populated as the ticket's affected list and a
pre-filled repair description. After the repair, the technician can run the
**Check Health** action on the ticket to verify the affected clients are back
online.

## Files Created

- `docs/changes/2026-08-10_130000-los-create-ticket.md`
- `docs/walkthroughs/2026-08-10_130000-los-create-ticket.md`
- `docs/feature/changelog/tickets/change_log_20260810_130000.md`

## Files Modified

- `pages/tickets/new.php` — parses optional `?affected=1,2,3` and `&desc=...`
  query params; exposes `TICKET_PRESELECTED` / `TICKET_PRESELECTED_DESC`;
  new `prefillAffectedFromQuery()` seeds the chip picker and description.
- `pages/networks/los-subscribers.php` — `auth_can('tickets.create')` flag;
  per-row **Ticket** button and per-NAP **Create Ticket** button that link to
  the New Ticket page with the affected subscriber ids.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — added LOS
  deep-link source checks.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Both buttons render only for users holding `tickets.create` (admin by
  default); plain links, no new endpoint.

## Security Implications

- The ticket create flow remains protected by `tickets.create` on
  `pages/tickets/new.php` and `ajax/tickets/save.php`; the deep-link merely
  pre-fills the form. `affected` ids are cast to int and re-validated against
  the subscribers table server-side.

## Rollback Requirements

- Revert the two modified pages and the test additions.

## Verification

- `php -l` clean on both pages and the test file.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 80 passed,
  0 failed (8 new LOS deep-link checks included).
- Render smoke tests: `new.php?affected=<id>&desc=...` emits
  `TICKET_PRESELECTED = [<id>]` and calls `prefillAffectedFromQuery()`;
  `los-subscribers.php` renders the row and NAP buttons.

## Change Log

See `docs/feature/changelog/tickets/change_log_20260810_130000.md`.
