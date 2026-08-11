# Change — Restore Sidebar Sections and Ticket Category Field

- **Timestamp:** 2026-08-11 16:00:00 (UTC+8)
- **Change ID:** NXR-20260811-160000
- **Reverses:** NXR-20260810-193100 (ticket Category removal); commit `eb488ec`
  (sidebar refactor removing Masterfile / CRM / Finance / System sections and
  the LOS badge)

## Summary

Two earlier regressions are reverted:

1. **Sidebar sections restored.** Commit `eb488ec` "uuu" (2026-08-11 12:16:45
   +0800) removed the Masterfile, CRM, Finance, and System menu sections plus
   the LOS subscriber badge (`$losBadgeCount`). The sidebar now shows those
   sections again, including the LOS badge on the **LOS Subscribers** item.
   The concurrent improvements are kept: the tech-aware `$primaryDashboard`
   and the Team section remain.

2. **Ticket Category field restored.** NXR-20260810-193100 removed the
   Category select, column, and save path. Because the UI was gone but
   `tickets.category` was never dropped from the database, every existing
   ticket kept its stored category value. The field is restored end-to-end:
   New Ticket form, List / Escalated columns and edit modals, the ticket
   detail view, the Subscribers tickets tab, `save.php`, and `crud.js`.

## What Changed

- `templates/partials/sidebar.php`: re-added the `$losBadgeCount` computation
  block and the LOS badge markup; restored sections **Masterfile** (Supplier,
  Items and Services), **CRM** (Subscribers, LOS Subscribers, Live Maps),
  **Finance & Transactions**, and **System** (SMS Gateway, CRON Job, Database
  Backup, Branch, Department, Employee, Users, Roles, Report Manager, Audit
  Log). `$primaryDashboard` and the Team section are untouched.
- `pages/tickets/new.php`: restored the Category select (billing / technical /
  installation / internal, Technical default) and the `categoryFieldCol`
  `d-none` toggle for install tickets; Status / Priority back to `col-md-4`.
- `pages/tickets/index.php`: restored the Category column (header, cell,
  `data-category` on the edit button) and the Category field in the edit modal
  (status/priority/category `col-md-4`, assigned to full width).
- `pages/tickets/escalated.php`: same column / modal / edit-button restores.
- `pages/tickets/view.php`: restored the Category detail row (before Type).
- `ajax/tickets/save.php`: restored category validation
  (`billing/technical/installation/internal/other`, default `other`), the
  install-type default (`installation`), and the `category` column write.
- `assets/js/crud.js`: restored `#category` prefill on edit and the
  `category` field in the New Ticket submit payload.
- `tests/test_sidebar_categories_20260801_095435.php`: flipped the
  "no longer has X" assertions back to presence assertions for the restored
  sections (88 checks).
- `tests/test_ticket_affected_subscribers_20260810120000.php`: updated one
  stale assertion for the LOS page NAP create-ticket button (icon-only since
  `340a7bc`) to assert the deep-link markup instead of the removed visible
  text.
- `tests/test_ticket_category_restore_20260811_160000.php` (new): 28 checks
  covering the restored UI, save path, DB column, and LOS badge markup.

## Why

- The user asked to restore the sidebar menus (Masterfile, CRM, Finance,
  System) and LOS badge deleted this morning, and to restore the ticket
  Category field removed yesterday.

## Database Impact

- None. `tickets.category` was never dropped; no migration required.

## Rollback Considerations

- To re-remove: reverse the sidebar sections/badge, remove the Category UI and
  save path again. No data migration involved.

## Verification

- `php -l` clean on `templates/partials/sidebar.php`, `pages/tickets/new.php`,
  `pages/tickets/index.php`, `pages/tickets/escalated.php`,
  `pages/tickets/view.php`, and `ajax/tickets/save.php`.
- `tests/test_sidebar_categories_20260801_095435.php` — 88 passed, 0 failed.
- `tests/test_ticket_category_restore_20260811_160000.php` — 28 passed, 0 failed.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 81 passed, 0 failed.
- `tests/test_tickets_20260804110000.php` — 45 passed, 0 failed.
- `tests/test_tickets_service_tabs_20260806_170000.php` — 44 passed, 0 failed.
- `tests/test_tickets_views_20260806_150000.php` — 39 passed, 0 failed.
- Render smoke test (admin): all restored sidebar sections plus the LOS badge
  area render; Finance label escapes correctly as `Finance &amp; Transactions`.
