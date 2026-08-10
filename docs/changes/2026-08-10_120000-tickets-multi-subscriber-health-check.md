# Change — Tickets: Multi-Subscriber Affected List & Post-Repair Health Check

- **Date:** 2026-08-10
- **Change ID:** NXR-20260810-120000
- **Type:** Feature (Tickets)
- **References:** NXR-20260806-150000 (Tickets admin/technician views), NXR-20260808-182000 (Subscriber link status)

## Summary

A ticket can now record **multiple affected subscribers** (e.g. an area fiber
outage). The technician working the ticket can run a **post-repair health
check** that snapshots each affected subscriber's live ONU link state from
`onu_link_status`, so they can confirm the affected clients are back online
before resolving the ticket.

## Files Created

- `database/migrations/20260810120000_create_ticket_subscribers.sql`
- `ajax/tickets/subscriber_health.php`
- `tests/test_ticket_affected_subscribers_20260810120000.php`

## Files Modified

- `pages/tickets/new.php` — multi-subscriber picker (search + chips) on the
  Repair tab; `affected_subscribers[]` hidden inputs; first subscriber becomes
  the ticket's primary `subscriber_id`.
- `pages/tickets/view.php` — "Affected Subscribers &amp; Post-Repair Health"
  card: DataTable of affected subscribers with live ONU status, last snapshot,
  checked-by; **Check Health** button (admin/manage view).
- `pages/tickets/index.php` — affected-count badge on the ticket list.
- `ajax/tickets/save.php` — validates `affected_subscribers`; new
  `ticket_sync_affected_subscribers()` syncs the list on create and update
  (soft-deletes removed rows, restores re-added rows).
- `assets/js/crud.js` — `CRUD.initNewTicket` submits `affected_subscribers[]`.
- `helpers/subscribers.php` — new `subscriber_account_id()` and
  `subscriber_link_health_by_ids()`.

## Migrations Added

- `20260810120000_create_ticket_subscribers.sql` (idempotent, non-destructive):
  new `ticket_subscribers` table (ticket_id, subscriber_id, health snapshot
  columns, audit + soft-delete columns, `UNIQUE(ticket_id, subscriber_id)`,
  FK to tickets/subscribers ON DELETE CASCADE).

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Existing ticket fields unchanged; the affected list is additive.

## Security Implications

- Create still requires `tickets.create` (admin); update/process requires
  `tickets.manage`. The health endpoint is CSRF-guarded and gated by
  `tickets.process` or `tickets.manage`. Audit-logged with the generic
  `update` action (the `audit_logs.action` column is an enum of add/update/
  delete).

## Rollback Requirements

- Drop `ticket_subscribers` via a new migration; revert the form/view/list/
  save/helper/JS changes.

## Verification

- `php -l` clean on all touched PHP files.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 80 passed,
  0 failed (migration, schema, page source, data semantics, create/update/
  restore sync, health endpoint integration, permission denial).

## Change Log

See `docs/feature/changelog/tickets/change_log_20260810_120000.md`.
