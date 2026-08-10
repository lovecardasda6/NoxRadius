# Change — Remove Subscription Field from Ticket Repair Form

- **Timestamp:** 2026-08-10 18:41:00 (UTC+8)
- **Change ID:** NXR-20260810-184100

## Summary

The **Subscription** dropdown was removed from the Repair tab of the New Ticket
form (`pages/tickets/new.php`). Repair tickets no longer require or store a
subscription/plan selection.

## What Changed

- `pages/tickets/new.php`:
  - Removed the Subscription `<select>` (`repair_plan_id`) and helper text.
  - Date & Time of Repair widened to `col-12`.
  - Removed the unused `$plans` query.
  - Removed JS auto-fill of `#repair_plan_id` in `prefillAffectedFromQuery()`
    and the manual subscriber-add handler.
- `assets/js/crud.js`: removed `data.plan_id` from the repair submit payload.
- `ajax/tickets/save.php`: removed `plan_id` parsing and persistence.

## Why

- A repair ticket does not need a plan/subscription selection; it only needs
  the affected subscribers, the repair date/time, and a description.

## Database Impact

- None. `tickets.plan_id` column left intact and unused; no migration.

## Rollback Considerations

- Re-add the select block, the `$plans` query, the JS auto-fill, the
  `data.plan_id` line, and the `save.php` handling. No data migration.

## Verification

- `php -l` clean on `pages/tickets/new.php` and `ajax/tickets/save.php`.
- Test suite: 81 passed, 0 failed.
- Render smoke test confirmed no `repair_plan_id` / "Subscription" in `new.php`
  output while `scheduled_at` and `repair_description` remain.
