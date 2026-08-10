# Walkthrough — Remove Subscription Field from Ticket Repair Form

- **Timestamp:** 2026-08-10 18:41:00 (UTC+8)
- **Change ID:** NXR-20260810-184100
- **Type:** UI / Form Change (Tickets)

## Summary

The **Subscription** dropdown (bound to `repair_plan_id` / ticket `plan_id`) is
removed from the **Repair** tab of the New Ticket form at
`pages/tickets/new.php`. Repair tickets no longer carry a subscription/plan
selection.

## Purpose

- The subscription/plan field was not needed for repair tickets — a repair
  should not require (re)selecting the subscriber's internet plan.
- Simplifies the Repair tab: Date & Time of Repair, Description, and affected
  subscribers only.

## Scope

- `pages/tickets/new.php` — remove the Subscription `<select>` and its auto-fill
  JS; make Date & Time of Repair full-width; drop the `$plans` query.
- `assets/js/crud.js` — stop sending `plan_id` in the ticket submit payload.
- `ajax/tickets/save.php` — stop reading/storing `plan_id` for tickets.

## Technical Details

- Removed the `col-md-6` block containing the **Subscription** select
  (`repair_plan_id`) and its "Auto-filled from the subscriber's current plan"
  helper text.
- Date & Time of Repair now spans `col-12` to keep the row balanced after the
  second column was removed.
- Removed `$plans = db_fetch_all(... internet_plans ...)` query (no longer used
  by this page).
- Removed the `firstPlan` / `$("#repair_plan_id").val(...)` logic in
  `prefillAffectedFromQuery()` and in the manual subscriber-add handler.
- `assets/js/crud.js`: dropped `data.plan_id = $("#repair_plan_id").val();` from
  the repair submit path.
- `ajax/tickets/save.php`: dropped `$planId` parsing and the
  `'plan_id' => $planId > 0 ? $planId : null` assignment from the ticket data.

## Files Modified

- `pages/tickets/new.php`
- `assets/js/crud.js`
- `ajax/tickets/save.php`

## Database Impact

- None. The `tickets.plan_id` column is untouched (left as-is, now unused by the
  form). No migration; no schema change.

## API Impact

- `ajax/tickets/save.php` no longer accepts/persists `plan_id`. Existing tickets
  keep their stored value.

## Infrastructure Impact

- None.

## Risks

- Low. The removed field was optional; server-side already tolerated an absent
  value (`planId = 0` → `null`). Install tickets were unaffected.

## Rollback Considerations

- Re-add the Subscription select block and `$plans` query in `new.php`, restore
  `data.plan_id` in `crud.js`, and restore `plan_id` handling in `save.php`.
  No data migration required.

## Testing Performed

- `php -l` clean on `pages/tickets/new.php` and `ajax/tickets/save.php`.
- `tests/test_ticket_affected_subscribers_20260810120000.php` — 81 passed,
  0 failed (unchanged behaviour for affected-subscriber deep-links).
- Render smoke test (admin session): `new.php` output contains no
  `repair_plan_id` and no "Subscription" label; `scheduled_at` and
  `repair_description` still present.

## Compatibility Notes

- Backward compatible: the LOS Subscribers deep-link
  (`new.php?affected=...&desc=...`) still pre-fills affected subscribers and
  the description; it no longer attempts to set the removed plan field.

## Future Considerations

- If the `tickets.plan_id` column is confirmed unused everywhere, a future
  migration may drop it (not done here to keep the change UI-only).
