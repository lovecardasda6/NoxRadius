# Change — Tickets: Admin vs Technician Dual View

- **Date:** 2026-08-06
- **Change ID:** NXR-20260806-150000
- **Type:** Feature (Tickets / Authorization)
- **References:** NXR-20260804-110000 (Tickets module), NXR-20260806-130000 (Roles)

## Summary

Tickets now have a dedicated detail page with **two role-aware views**: the **Admin view** (full record, edit, delete, banner) and the **Technician view** (banner, process-only form, no create/edit/delete). A technician is the `staff` role: it can process tickets but no longer create or manage them.

## Files Created

- `database/migrations/20260806150000_technician_ticket_permissions.sql`
- `ajax/tickets/process.php` (technician process endpoint)
- `pages/tickets/view.php` (admin + technician detail view)
- `tests/test_tickets_views_20260806_150000.php`

## Files Modified

- `helpers/permissions.php` — catalog now `tickets => [tickets.view, tickets.manage, tickets.create, tickets.process]`.
- `helpers/auth.php` — staff fallback map now `tickets.view`, `tickets.process` (no longer `tickets.manage`).
- `ajax/tickets/save.php` — create (`id == 0`) requires `tickets.create`; update (`id > 0`) requires `tickets.manage`; CSRF checked before permissions.
- `pages/tickets/index.php` — add `#` (row number) column; Add Ticket button gated by `tickets.create`; View/Process link; edit/delete gated by `tickets.manage`.
- `pages/tickets/new.php` — requires `tickets.create`.
- `templates/partials/sidebar.php` — Tickets → New requires `tickets.create`.
- `assets/js/crud.js` — added `CRUD.initTicket` (process form submit + delete handler + description counter).
- `tests/test_tickets_20260804110000.php` — staff auth checks now use `tickets.process`.

## Migrations Added

- `20260806150000_technician_ticket_permissions.sql` (idempotent): grants `tickets.process` to the `staff` role and revokes `tickets.manage` from it. No data loss; applies only when rows already exist.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- `staff` can no longer create/delete tickets (was `tickets.manage`). Only `tickets.process` on the dedicated view. `admin` (wildcard `*`) unaffected.

## Security Implications

- **Positive:** least-privilege — technicians can act on assigned tickets without being able to create/delete; process endpoint gated by `tickets.process` + CSRF; create vs update split by permission; `view.php` refuses when user has neither `tickets.manage` nor `tickets.process`.

## Rollback Requirements

- Revert the permission migration (restore `staff` → `tickets.manage`, drop `tickets.process` via a new migration), revert catalog/map/save gating, and remove `view.php`, `process.php`, and the related `crud.js` handler + `#` column.

## Verification

- `php -l` clean on changed PHP files; `node --check` clean on `crud.js`.
- `tests/test_tickets_views_20260806_150000.php` — 39 passed, 0 failed.
- Regression: tickets 45, roles 49, users 46, employees+users unified 21 — all green.

## Follow-ups

- Assigning techs to tickets; per-technician filtering of the list; re-open flow.
