# Walkthrough — Tickets: Multi-Subscriber Affected List & Post-Repair Health Check

- **Timestamp:** 2026-08-10 12:00:00 (UTC+8)
- **Change ID:** NXR-20260810-120000
- **Type:** Feature (Tickets)

## Summary

Repair tickets can now capture **every** subscriber hit by an issue instead of
only one. A new `ticket_subscribers` table stores the affected list plus a
per-subscriber health snapshot. On the ticket detail page, an admin/manager can
run **Check Health** after the repair; the endpoint reads each affected
subscriber's live ONU link state (`onu_link_status`) and stores a snapshot so
the technician can verify clients are back online.

## Purpose

- Fiber outages usually affect a whole area/NAP, not one subscriber. The old
  single `subscriber_id` on `tickets` could not model that.
- After repair, the tech needs per-client confirmation of link state without
  leaving the ticket.

## Scope

- `pages/tickets/new.php`, `pages/tickets/view.php`, `pages/tickets/index.php`,
  `ajax/tickets/save.php`, `ajax/tickets/subscriber_health.php`,
  `assets/js/crud.js`, `helpers/subscribers.php`,
  `database/migrations/20260810120000_create_ticket_subscribers.sql`,
  `tests/test_ticket_affected_subscribers_20260810120000.php`.

## Technical Details

### Migration (`20260810120000_create_ticket_subscribers.sql`)

New table:

```text
ticket_subscribers
  id, ticket_id, subscriber_id, link_state, link_last_seen,
  link_checked_at, checked_by, notes, created_at, created_by,
  updated_at, updated_by, deleted_at, deleted_by, deleted_remarks
  UNIQUE(ticket_id, subscriber_id)
  FK ticket_id -> tickets(id) ON DELETE CASCADE
  FK subscriber_id -> subscribers(id) ON DELETE CASCADE
```

Soft-delete columns keep snapshots intact when a subscriber is removed and let
a re-added subscriber restore its previous snapshot.

### Form (`pages/tickets/new.php`)

- Repair tab gains a search field (`#subscriberSearch`) that filters the
  client-side `TICKET_SUBSCRIBERS` array (by name or `ACCT-xxxxx` account id).
- Clicking a suggestion pushes the subscriber into `selectedAffected` and
  renders a removable chip (`#affectedSubscriberChips`).
- `renderAffectedChips()` writes one hidden `input[name="affected_subscribers[]"]`
  per selection and sets `#subscriber_id` to the first selected subscriber.
- Optional deep-link params `?affected=1,2,3` (pre-select) and `&desc=...`
  (pre-fill description) are parsed server-side into `TICKET_PRESELECTED` /
  `TICKET_PRESELECTED_DESC` and applied by `prefillAffectedFromQuery()`.

### Sync (`ajax/tickets/save.php`)

`ticket_sync_affected_subscribers($ticketId, $ids)`:

- soft-deletes `ticket_subscribers` rows whose subscriber is no longer selected;
- restores (un-deletes) rows for re-added subscribers, preserving snapshots;
- inserts new rows for brand-new selections.
- Called after both create and update when `affected_subscribers` was submitted.

### Health endpoint (`ajax/tickets/subscriber_health.php`)

- `POST` only, CSRF-guarded, requires `tickets.process` **or** `tickets.manage`.
- Loads the ticket's active affected subscribers, resolves live link state via
  `subscriber_link_health_by_ids()` (serial-first mapping, PON fallback), and
  writes `link_state`, `link_last_seen`, `link_checked_at`, `checked_by` to each
  `ticket_subscribers` row.
- Returns `{ checked, online, offline, no_data }` and writes an audit entry
  (action `update`, since `audit_logs.action` is an enum of add/update/delete).

### Helper (`helpers/subscribers.php`)

`subscriber_link_health_by_ids(array $ids)` returns one row per requested
subscriber (LEFT JOINs), including unmapped ones with null link fields (counted
as "no data"). `subscriber_account_id()` derives the `ACCT-xxxxx` style id.

### Detail page (`pages/tickets/view.php`)

"Affected Subscribers &amp; Post-Repair Health" card:

- DataTable (`#affectedSubscribersTable`) with row number, subscriber,
  live ONU state badge (`olt_state_label`/`olt_state_color`), deregist reason,
  last seen, last snapshot, checked by.
- Summary chips for online / offline / no-data counts.
- **Check Health** button posts to `subscriber_health.php` then reloads the
  table; only rendered on the admin/manage view.

## Database Impact

- Adds `ticket_subscribers` table. Applied via `php migration.php`.
- No destructive operations; existing `tickets` rows untouched.

## API Impact

- `POST ajax/tickets/save.php` accepts optional array `affected_subscribers`.
- New endpoint `POST ajax/tickets/subscriber_health.php`.

## Infrastructure Impact

- None.

## Risks

- Low. All additions are additive; health snapshots are best-effort live reads
  of `onu_link_status` (may be null when no mapping/link data exists).

## Rollback Considerations

- Drop `ticket_subscribers` via a new migration; revert the six modified files
  and remove the new endpoint.

## Testing Performed

- `php -l` clean on all touched PHP files.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 80 passed,
  0 failed. Covers migration/schema presence, page source wiring, unique
  constraint, soft-delete/restore semantics, save create/update/restore
  integration, health endpoint counts + snapshots, and viewer denial.

## Compatibility Notes

- MySQL used for tests (`127.0.0.1/noxradius`); migration follows the existing
  idempotent, portable pattern.

## Future Considerations

- Auto-run the health check when a ticket is resolved.
- Surface the affected count as a filterable column in the ticket list.
