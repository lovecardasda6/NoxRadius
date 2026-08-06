# Walkthrough — Tickets: Admin vs Technician Dual View

## Summary

Tickets gained a dedicated detail page with **two role-aware views**. The `staff` role acts as technician: it can open a ticket's process view and update status/priority/assignee/notes, but it cannot create or delete tickets. Admins keep the full view with edit and delete.

## Purpose

Before this change there was no ticket detail page and no way to let field technicians act on tickets without giving them create/delete rights. The fix separates *creating/administrating* from *processing* tickets.

## Scope

- New ticket detail page with role-aware rendering.
- New `tickets.process` permission + technician assignment to `staff`.
- Split of the save endpoint into create vs update permissions.
- Row-number (`#`) column added to the tickets DataTable.

## Technical Details

### Migration (`20260806150000_technician_ticket_permissions.sql`)
- Idempotent: inserts `(staff, tickets.process)` into `role_permissions` if absent, and deletes `(staff, tickets.manage)` if present. Non-destructive, safe to re-run.

### Permission model
- Catalog (`helpers/permissions.php`) now lists 4 ticket permissions: `tickets.view`, `tickets.manage`, `tickets.create`, `tickets.process`.
- Staff fallback map in `helpers/auth.php` → `tickets.view`, `tickets.process` (drop of `tickets.manage`), so the DB and the pre-seeding fallback agree.

### Save endpoint (`ajax/tickets/save.php`)
- `id == 0` (create) → requires `tickets.create`.
- `id > 0` (update) → requires `tickets.manage`.
- `csrf_require()` runs before the permission check.

### Detail page (`pages/tickets/view.php`)
- Loads ticket by id; 404 page when missing or permission-less (neither `tickets.manage` nor `tickets.process`).
- **Admin view:** banner "Admin view", full read-only record plus Edit (→ index modal) and Delete buttons; can create.
- **Technician view:** banner "Technician view", process-only form (status, priority, assigned_to, description with #/1000 counter, resolved_at).
- Exposes `NX_TICKET` config + `csrf_field()` and boots `CRUD.initTicket`.

### Technician endpoint (`ajax/tickets/process.php`)
- Requires `tickets.process` + CSRF; `trim_inputs()`; updates only status/priority/assigned_to/description/resolved_at; keeps created/updated audit for the ticket.

### List page (`pages/tickets/index.php`)
- Adds the incrementing `#` column (DataTables `order`).
- Add Ticket button gated by `tickets.create`; View/Process button links to `view.php?id=`; Edit/Delete gated by `tickets.manage`.
- `new.php` and the sidebar "New" link now require `tickets.create`.

### JS (`assets/js/crud.js`)
- `CRUD.initTicket`: wires the process form (AJAX → `../../ajax/tickets/process.php`), the delete button, and the description length counter.

## Files Modified / Created

- **Created:** migration, `ajax/tickets/process.php`, `pages/tickets/view.php`, `tests/test_tickets_views_20260806_150000.php`, walkthrough + change log.
- **Modified:** `helpers/permissions.php`, `helpers/auth.php`, `ajax/tickets/save.php`, `pages/tickets/index.php`, `pages/tickets/new.php`, `templates/partials/sidebar.php`, `assets/js/crud.js`, `tests/test_tickets_20260804110000.php`.

## Database Impact

- Only `role_permissions` rows for `staff` (insert `tickets.process`, delete `tickets.manage`). No schema change.

## API Impact

- New POST `ajax/tickets/process.php` (requires `tickets.process` + CSRF).
- `save.php` create/update now enforce distinct permissions.

## Infrastructure Impact

- None.

## Risks

- A technician could over-process tickets. Mitigated: no create/edit/delete for `staff`; process endpoint validates whitelisted fields and keeps the audit trail.

## Rollback Considerations

- New migration restoring `staff` → `tickets.manage`; revert save gating; remove `view.php`, `process.php`, crud handler, `#` column, and the docs/test.

## Testing Performed

- `tests/test_tickets_views_20260806_150000.php` — 39 passed, 0 failed.
- Full suite regression green (only pre-existing `test_env_config` env-only failures remain).

## Compatibility Notes

- Backward compatible: `admin` keeps full ticket access; existing tickets unchanged; `staff` gains process capability while losing create/delete.

## Future Considerations

- Ticket assignments to technicians; list filtered by assignee; reopen tickets; SLAs.
