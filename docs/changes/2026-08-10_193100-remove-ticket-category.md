# Change — Remove Ticket Category Field; Delete Internal Tickets Page

- **Timestamp:** 2026-08-10 19:31:00 (UTC+8)
- **Change ID:** NXR-20260810-193100
- **Extends:** NXR-20260810-184800

## Summary

The **Category** field is removed across the ticket system: the New Ticket
form, both edit modals, the List and Escalated table columns, and the ticket
detail view no longer show or save a category. The **Internal Tickets** page
(`pages/tickets/internal.php`), whose only purpose was filtering on
`category = "internal"`, is deleted together with its sidebar link. A pre-existing
Assignee-column crash on the List / Escalated pages (printing the raw
`assigned_to` integer through `htmlspecialchars`) is also fixed by joining
`employees` and rendering the employee name.

## What Changed

- `pages/tickets/new.php`: removed the Category select and the
  `categoryFieldCol` toggle; widened Status / Priority columns.
- `pages/tickets/index.php`: removed the Category column (header, cell,
  `data-category`) and the Category field in the edit modal; fixed the Assignee
  column to render the joined employee name; added the `employees` join.
- `pages/tickets/escalated.php`: same column/modal/query changes and Assignee
  fix.
- `pages/tickets/view.php`: removed the Category detail row.
- `pages/tickets/internal.php`: **deleted**.
- `templates/partials/sidebar.php`: removed the Internal Tickets link.
- `assets/js/crud.js`: no longer sends `category` on submit; no longer
  pre-fills `#category` on edit.
- `ajax/tickets/save.php`: removed category validation, install default, and
  the `category` column write.
- Tests updated to reflect the removals (internal page gone, plan/subscription
  and category no longer stored).

## Why

- The Category taxonomy was unused for repair/install workflows.
- The Internal Tickets page was the only consumer of the category value, so it
  became a broken stub once the column was no longer written.
- The List/Escalated Assignee crash surfaced while removing the column and was
  fixed in the same pass.

## Database Impact

- None. `tickets.category` and `tickets.plan_id` columns remain in place,
  unused; no migration.

## Rollback Considerations

- Restore the Category field/column/modal, restore `category` writes in
  save.php, restore `internal.php` + its sidebar link, and revert the query /
  Assignee changes. No data migration required.

## Verification

- `php -l` clean on all touched PHP files.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 81 passed, 0 failed.
- `tests/test_tickets_20260804110000.php` — 45 passed, 0 failed.
- `tests/test_tickets_service_tabs_20260806_170000.php` — 44 passed, 0 failed.
- `tests/test_tickets_views_20260806_150000.php` — 39 passed, 0 failed.
- `tests/test_sidebar_categories_20260801_095435.php` — 88 passed, 0 failed.
- Render smoke tests for index, escalated, and view — clean, no Category
  traces remain.
