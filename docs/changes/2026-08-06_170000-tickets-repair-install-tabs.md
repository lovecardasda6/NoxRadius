# Change — Tickets: Repair vs Install Tabs

- **Date:** 2026-08-06
- **Change ID:** NXR-20260806-170000
- **Type:** Feature (Tickets)
- **References:** NXR-20260806-150000 (Tickets admin/technician views)

## Summary

The New Ticket page now opens with two radio tabs: **Repair** and **Install**. Each tab collects the fields that workflow needs. A ticket's `type` is stored, and the ticket list/detail pages show it.

## Files Created

- `database/migrations/20260806170000_ticket_service_tabs.sql`
- `tests/test_tickets_service_tabs_20260806_170000.php`

## Files Modified

- `ajax/tickets/save.php` — accepts `type`, `scheduled_at`, `contact_person`, `contact_number`, `address`, `branch_id`, `plan_id`; install-only fields are nulled on repair tickets; subject is required only for install (repair derives `Repair - <subscriber name>`); added the missing `validation.php` require (fixes `trim_inputs()`).
- `pages/tickets/new.php` — rebuilt with Repair/Install radio tabs; repair = subscriber/account-ID search (auto-fills subscription), scheduled date & time, subscription, description; install = contact person, contact number, full address + landmark, subject, subscription, assigned branch, assigned personnel. Assigned Personnel is filtered to staff in the selected Assigned Branch (client-side over a `TICKET_EMPLOYEES` payload carrying each employee's `branch_id`).
- `pages/tickets/index.php` — added a **Type** badge column.
- `pages/tickets/view.php` — shows Type badge plus type-specific rows (scheduled for repair; contact/address for install).
- `assets/js/crud.js` — `CRUD.initNewTicket` now submits per-tab fields; `CRUD` object exposed on `window` (was a latent bug: `new.php` referenced `CRUD.initNewTicket()` but `CRUD` was scoped inside the IIFE).

## Migrations Added

- `20260806170000_ticket_service_tabs.sql` (idempotent, non-destructive): adds `type` (default `repair`), `scheduled_at`, `contact_person`, `contact_number`, `address`, `branch_id`, `plan_id` to `tickets`.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. `type` defaults to `repair` for existing rows; all new columns are nullable. Subject remains required for install tickets only.

## Security Implications

- **Positive:** server-side whitelist for `type`; install-only fields are discarded (nulled) when `type !== 'install'`; existing permission + CSRF guards unchanged.

## Rollback Requirements

- Drop the added columns via a new migration; revert `new.php`/`save.php`/`index.php`/`view.php`/`crud.js` (undo the `global.CRUD` exposure only if no other page needs it).

## Verification

- `php -l` / `node --check` clean.
- `tests/test_tickets_service_tabs_20260806_170000.php` — 44 passed, 0 failed.
- Headless-browser E2E: repair tab default; subscriber search auto-filled plan + derived subject; install tab switch hid repair fields; both created tickets persisted correct per-type columns; Assigned Personnel filtered by selected branch (branch with staff vs without, and clearing restores all).
- Regression: full suite green (only pre-existing `test_env_config` env-only failures remain).

## Follow-ups

- Technician process view could surface scheduled/contact fields per type; calendar view of scheduled repairs.
