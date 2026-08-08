# Change — Tickets: Install Form Simplification

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-053000
- **Type:** Change (Tickets)
- **References:** NXR-20260806-170000 (Repair/Install tabs)

## Summary

The New Ticket **Install** tab was trimmed to its essential fields. The
**Subscription** and **Category** selects were removed (Category is still shown
for Repair), and the **Status** select is no longer shown for Install because
every install ticket defaults to **Open**. Two new install fields were added:
**Agent Name** (free-text) and **Remarks** (multi-line). Install tickets are
stored with `status = 'open'` and `category = 'installation'` server-side, and
the new columns are persisted on `tickets`.

## Files Created

- `database/migrations/20260809050000_ticket_install_fields.sql`

## Files Modified

- `pages/tickets/new.php` — removed the Install tab's Subscription select;
  added **Agent Name** and **Remarks** fields; tagged the Status and Category
  columns (`statusFieldCol`, `categoryFieldCol`) and hid both when Install is
  selected.
- `assets/js/crud.js` — `CRUD.initNewTicket` submits `agent_name` / `remarks`
  for install tickets; drops the stale `install_plan_id`; forces
  `status: "open"` and `category: "installation"` client-side for install.
- `ajax/tickets/save.php` — install tickets are forced to `status = 'open'`
  and `category = 'installation'`; `agent_name` / `remarks` are persisted
  (nulled for repair tickets).
- `pages/tickets/view.php` — Install ticket detail shows **Agent Name** and
  **Remarks** rows.

## Migrations Added

- `20260809050000_ticket_install_fields.sql` (idempotent, non-destructive):
  adds nullable `remarks TEXT` and `agent_name VARCHAR(150)` to `tickets`.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Existing columns unchanged; new columns are nullable and only
  populated for install tickets; the removed Subscription select means install
  tickets no longer store a `plan_id`.

## Security Implications

- None new. Server-side whitelists for `type`/`status`/`category` retained;
  install-only fields are still nulled when `type !== 'install'`.

## Rollback Requirements

- Drop `remarks` / `agent_name` via a new migration; restore the Install tab
  Subscription select, the Status/Category fields, and revert
  `save.php` / `crud.js` / `view.php`.

## Verification

- `php -l` clean on `new.php`, `view.php`, `save.php`.
- Round-trip probe: install ticket persisted `status=open`, `category=installation`,
  `agent_name`, `remarks`; cleanup deleted the probe row.
- Regression: `test_tickets_service_tabs_20260806_170000.php` — 44 passed,
  `test_tickets_views_20260806_150000.php` — 39 passed,
  `test_tickets_20260804110000.php` — 45 passed.

## Change Log

See `docs/feature/changelog/tickets/change_log_20260809_053000.md`.
