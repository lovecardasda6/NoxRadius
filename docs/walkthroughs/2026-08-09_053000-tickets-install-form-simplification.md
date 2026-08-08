# Walkthrough — Tickets: Install Form Simplification

- **Timestamp:** 2026-08-09 05:30:00 (UTC+8)
- **Change ID:** NXR-20260809-053000
- **Type:** Change (Tickets)

## Summary

The Install tab of the New Ticket page (`pages/tickets/new.php`) collected
fields that don't apply to an installation request. This change removes the
unnecessary ones and adds two install-specific fields:

- **Removed from Install:** Subscription select (`install_plan_id`), Category
  select, and Status select.
- **Added to Install:** **Agent Name** (free text) and **Remarks** (multi-line).
- **Stored behavior:** install tickets always default to **Status = Open** and
  **Category = Installation**, enforced server-side (and mirrored client-side).

## Purpose

- Reduce clutter on the Install form: subscription is a repair-ticket concept
  (auto-filled from the subscriber's plan); category/status don't vary for new
  installs — they are always Installation / Open.
- Capture the sales/field agent who takes the order and any install remarks.

## Technical Details

### Migration (`20260809050000_ticket_install_fields.sql`)

Idempotent, non-destructive: adds nullable `remarks TEXT` and
`agent_name VARCHAR(150)` to `tickets`. Repair rows keep NULL.

### Form (`pages/tickets/new.php`)

- The Install tab's `install_plan_id` Subscription select was deleted.
- **Agent Name** (`agent_name`, `col-md-6`) and **Remarks** (`remarks`,
  `col-12` textarea) were appended to the Install tab.
- The Status and Category columns were tagged
  (`#statusFieldCol`, `#categoryFieldCol`) and the tab-change handler toggles
  both `d-none` when Install is selected (they remain visible for Repair).

### Endpoint (`ajax/tickets/save.php`)

- When `type === 'install'`: `$status = 'open'` and `$category = 'installation'`
  are forced (the UI no longer submits them meaningfully).
- `agent_name` / `remarks` are trimmed and persisted for install tickets, and
  nulled for repair tickets (same pattern as `contact_person` etc.).

### Client (`assets/js/crud.js`)

- `CRUD.initNewTicket` no longer reads `#install_plan_id`; submits
  `agent_name` and `remarks` for install; sends `status: "open"` and
  `category: "installation"` for install, otherwise the select values.

### Detail page (`pages/tickets/view.php`)

- The install branch of the ticket detail `dl` now also renders **Agent Name**
  and **Remarks** (pre-wrap).

## Database Impact

- Adds two nullable columns to `tickets`; existing rows unaffected. Applied via
  `php migration.php` (recorded in `migrations`).

## API Impact

- `POST ajax/tickets/save.php` accepts optional `agent_name` / `remarks`
  (install only). Response shape unchanged.

## Infrastructure Impact

- None.

## Risks

- Low. All new columns nullable; form changes are additive/removal of UI only;
  the removed Subscription select means install tickets no longer record
  `plan_id` (intended).

## Rollback Considerations

- Drop the two columns via a new migration and revert the four modified files.

## Testing Performed

- `php -l` clean on `new.php`, `view.php`, `save.php`.
- Round-trip probe: inserted an install ticket with `agent_name` / `remarks`
  and confirmed `status=open`, `category=installation`, both columns persisted;
  probe row deleted.
- Regression: `test_tickets_service_tabs_20260806_170000.php` — 44 passed,
  `test_tickets_views_20260806_150000.php` — 39 passed,
  `test_tickets_20260804110000.php` — 45 passed.

## Compatibility Notes

- MySQL / SQLite portable: the migration uses `information_schema` guard +
  dynamic `ALTER TABLE`, matching existing ticket migrations.

## Future Considerations

- The technician process form could surface `agent_name` / `remarks`; the
  ticket list could gain a Remarks snippet column if needed.
