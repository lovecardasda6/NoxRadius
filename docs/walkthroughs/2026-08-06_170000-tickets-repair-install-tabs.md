# Walkthrough — Tickets: Repair vs Install Tabs

## Summary

The New Ticket form is now split into two radio tabs: **Repair** and **Install**. The selected tab drives which fields are shown and which ticket fields are persisted.

## Purpose

Repair and installation jobs collect different information. Repair needs the subscriber and when the work is scheduled; installation needs who to contact, where, and which branch/personnel will do it. One form with tabs keeps the flow natural while storing a shared ticket.

## Scope

- Ticket `type` column + repair/install field columns.
- Two-tab New Ticket form with subscriber autofill.
- Type badge in list + type-specific details on the ticket page.

## Technical Details

### Schema (`database/migrations/20260806170000_ticket_service_tabs.sql`)
- Idempotent `ALTER TABLE tickets` adding:
  - `type VARCHAR(20) NOT NULL DEFAULT 'repair'`
  - `scheduled_at DATETIME NULL` — repair date & time.
  - `contact_person VARCHAR(150) NULL`, `contact_number VARCHAR(30) NULL`, `address VARCHAR(255) NULL` — install contact/address (address includes landmark).
  - `branch_id INT UNSIGNED NULL` — assigned branch (install).
  - `plan_id INT UNSIGNED NULL` — subscription (both tabs).

### Form (`pages/tickets/new.php`)
- Radio `btn-check` group `name="type"` (`repair` / `install`); JS toggles `#tabRepair` / `#tabInstall`.
- **Repair tab:** subscriber or account-ID typeahead (`ACCT-xxxxx` also matches), scheduled date & time, subscription `<select>` (auto-filled with the subscriber's current plan on selection), description.
- **Install tab:** contact person, contact number, full address + landmark, subject, subscription, assigned branch, assigned personnel (reuses `assigned_to`).
- Status / priority / category remain shared below the tabs.
- Subscriber search is client-side over a `TICKET_SUBSCRIBERS` payload that now includes `plan_id` / `plan_name`.
- Assigned Personnel is branch-aware: a `TICKET_EMPLOYEES` payload (id, name, `branch_id`) drives a `#branch_id` change handler that rebuilds the `#assigned_to` dropdown to only the staff whose `branch_id` matches; an empty branch shows "Unassigned" and clearing the branch restores all staff.

### Endpoint (`ajax/tickets/save.php`)
- Reads `type`, validates against `['repair', 'install']`, and builds per-type `$data`:
  - repair → `subscriber_id`, `scheduled_at`, `plan_id`, `description`.
  - install → `contact_person`, `contact_number`, `address`, `branch_id`, `plan_id`, `assigned_to`, `subject`.
- Install-only columns are nulled when `type !== 'install'` (defense against crafted payloads).
- Subject required only for install; repair derives `Repair - <subscriber name>` (or `Repair ticket`).
- Added the missing `helpers/validation.php` require — `trim_inputs()` was previously undefined.

### JS (`assets/js/crud.js`)
- `CRUD.initNewTicket` builds the payload from the active tab instead of `serialize()`.
- `global.CRUD = CRUD` exposes the namespace (fixes the long-standing ReferenceError when `new.php` called `CRUD.initNewTicket()`).

### List & detail
- `index.php` shows a Type badge column; `view.php` shows the badge plus scheduled (repair) or contact/address (install) rows.

## Files Modified / Created

- **Created:** migration, `tests/test_tickets_service_tabs_20260806_170000.php`, walkthrough + change log.
- **Modified:** `ajax/tickets/save.php`, `pages/tickets/new.php`, `pages/tickets/index.php`, `pages/tickets/view.php`, `assets/js/crud.js`.

## Database Impact

- Adds 7 nullable/defaulted columns to `tickets`; existing rows get `type='repair'`, others NULL. No data removed.

## API Impact

- `ajax/tickets/save.php` accepts the new fields; `subject` requirement is type-aware. Response shape unchanged.

## Infrastructure Impact

- None.

## Risks

- Field confusion across tabs. Mitigated: per-tab payload build in JS plus server-side nulling of irrelevant fields.
- Subscriber plan changes after selection. The subscription select is still editable after autofill.

## Rollback Considerations

- New migration dropping the added columns; revert the page/save/list/view/crud changes. `global.CRUD` exposure can stay (harmless) or be reverted.

## Testing Performed

- `tests/test_tickets_service_tabs_20260806_170000.php` — 44 passed, 0 failed (column presence, repair/install round-trip, default type, page/tab/endpoint assertions, branch→personnel filter present).
- Headless-browser E2E: repair autofill (subscriber → plan + derived subject) and install create (contact/branch/personnel persisted); branch filtering verified (staff appear for their branch, none for empty branches, all restored when cleared).
- Headless-browser E2E: repair autofill (subscriber → plan + derived subject) and install create (contact/branch/personnel persisted); both succeeded with correct per-type rows.
- Full suite regression green (only pre-existing `test_env_config` env-only failures remain).

## Compatibility Notes

- Backward compatible: old tickets default to `repair`; `type` and new columns are additive; permission/CSRF guards unchanged.

## Future Considerations

- Calendar view of scheduled repairs; filter ticket list by type; per-type views in the technician process screen.
