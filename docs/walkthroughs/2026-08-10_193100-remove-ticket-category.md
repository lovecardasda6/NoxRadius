# Walkthrough — Remove Category Field from Tickets; Delete Internal Tickets Page

- **Timestamp:** 2026-08-10 19:31:00 (UTC+8)
- **Change ID:** NXR-20260810-193100
- **Type:** UI / Feature Removal (Tickets)
- **Extends:** NXR-20260810-184100, NXR-20260810-184800

## Summary

The **Category** field is removed from the ticket system: the select is gone
from the New Ticket form and the edit modals, the Category column is gone from
the List / Escalated tables, the Category row is gone from the ticket detail
view, and `ajax/tickets/save.php` no longer accepts or persists a category. The
**Internal Tickets** page (`pages/tickets/internal.php`), which was built
entirely around filtering `category = "internal"`, is deleted along with its
sidebar link. Also fixed: the ticket List / Escalated pages crashed with
`htmlspecialchars(): Argument #1 ($string) must be of type string, int given`
because the Assignee column printed the raw `assigned_to` integer; both pages
now join `employees` and render the assignee name.

## Purpose

- The Category taxonomy (billing / technical / installation / internal / other)
  was not needed for repair/install tickets.
- Removing it simplifies the ticket data model and forms.
- The Internal Tickets page was the only consumer of the category value, so it
  was removed to avoid a broken feature.

## Scope

- `pages/tickets/new.php` — remove Category select and the
  `categoryFieldCol` toggle; widen Status / Priority columns.
- `pages/tickets/index.php` — remove Category column (header + cell +
  `data-category`), remove Category from the edit modal; fix Assignee column to
  use the joined employee name; add employees join to the query.
- `pages/tickets/escalated.php` — same column/modal/query changes; fix Assignee
  column.
- `pages/tickets/view.php` — remove the Category detail row.
- `pages/tickets/internal.php` — **deleted**.
- `templates/partials/sidebar.php` — remove the Internal Tickets link.
- `assets/js/crud.js` — stop sending `category` on submit; stop pre-filling
  `#category` on edit.
- `ajax/tickets/save.php` — remove category validation, install default, and
  the `category` column write.

## Technical Details

- The Assignee column in `index.php` / `escalated.php` previously rendered
  `$t['assigned_to']` (an int) through `htmlspecialchars`, throwing a TypeError.
  Both queries now do
  `LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL` and
  select `CONCAT(e.first_name, " ", e.last_name) AS assigned_name`, and the
  column renders `assigned_name`.
- `save.php` no longer writes `category`; the DB column remains in place
  (unused) — no migration.
- The test suite was updated to reflect the removals (plan/subscription,
  category, internal page).

## Files Modified

- `pages/tickets/new.php`
- `pages/tickets/index.php`
- `pages/tickets/escalated.php`
- `pages/tickets/view.php`
- `pages/tickets/internal.php` (deleted)
- `templates/partials/sidebar.php`
- `assets/js/crud.js`
- `ajax/tickets/save.php`
- `tests/test_ticket_affected_subscribers_20260810120000.php` (row scoping)
- `tests/test_tickets_service_tabs_20260806_170000.php`
- `tests/test_sidebar_categories_20260801_095435.php`
- `tests/test_tickets_20260804110000.php`

## Database Impact

- None. `tickets.category` and `tickets.plan_id` columns are left intact and
  unused; no migration.

## API Impact

- `ajax/tickets/save.php` no longer accepts `category` or `plan_id`.

## Infrastructure Impact

- None.

## Risks

- Low. The category value had no downstream consumers after the Internal page
  removal. The Assignee fix corrects a pre-existing crash on the List page.

## Rollback Considerations

- Re-add the Category select/column/modal field, restore `category` writes in
  `save.php`, restore `internal.php` + sidebar link, and revert the query/column
  changes. No data migration required.

## Testing Performed

- `php -l` clean on all touched PHP files.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 81 passed,
  0 failed.
- `tests/test_tickets_20260804110000.php` — 45 passed, 0 failed.
- `tests/test_tickets_service_tabs_20260806_170000.php` — 44 passed, 0 failed.
- `tests/test_tickets_views_20260806_150000.php` — 39 passed, 0 failed.
- `tests/test_sidebar_categories_20260801_095435.php` — 88 passed, 0 failed.
- Render smoke tests: index, escalated, and view pages render cleanly; no
  `Category` header/cell/detail remains.

## Compatibility Notes

- The `tickets.category` / `tickets.plan_id` columns remain for backward
  compatibility with existing rows but are no longer written.
- Existing tickets keep any previously stored category/plan value.

## Future Considerations

- A future migration may drop the now-unused `tickets.category` and
  `tickets.plan_id` columns if confirmed unused everywhere.
