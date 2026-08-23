# Walkthrough — Expired Account Suspender Cron (Daily 18:00)

- **Timestamp:** 2026-08-23 22:53:00 (UTC+8)
- **Change ID:** NXR-20260823-225300
- **Type:** Feature (Cron Jobs / Subscribers / FreeRADIUS)

## Summary

Added a new built-in cron job, **Expired Account Suspender**, that runs
**every day at exactly 18:00** (application timezone). Each run fetches every
ACTIVE subscriber whose expiration **day** has arrived or passed on the day of
execution (day-only comparison — the time component is ignored), flips their
status to `suspended`, and pushes an `Auth-Type := Reject` check item into the
FreeRADIUS `radcheck` table so the NAS hard-rejects the account.

When an expired/suspended account is renewed, the block is removed:
`Auth-Type := Reject` disappears from `radcheck`.

## Purpose

Previously, expired accounts were only blocked implicitly by the FreeRADIUS
`Expiration` attribute, and the subscriber `status` remained `active` in the
app until an admin manually set it to `suspended`. This feature makes the
suspension automatic and visible, with an explicit NAS-level reject attribute.

## Scope

- `cron/expire_suspender.php` — new CLI script (registered as `expire_suspender`)
- `helpers/cron_jobs.php` — job registry entry, schedule `Daily at 18:00`
- `helpers/subscribers.php` — new `subscriber_suspend_expired()` core routine
- `helpers/freeradius.php` — new `freeradius_reject_apply()` /
  `freeradius_reject_clear()`; `freeradius_sync_subscriber()` is now
  status-aware (re-pushes `Auth-Type := Reject` for suspended accounts)
- `ajax/subscribers/save.php`, `ajax/subscribers/quick_update.php` — clear the
  reject when an account leaves the suspended state

## Technical Details

### Selection query (day-only compare)

```sql
SELECT ... FROM subscribers
WHERE deleted_at IS NULL
  AND status = 'active'
  AND expiration_date IS NOT NULL
  AND DATE(expiration_date) <= :today
```

`DATE()` works on both MySQL and SQLite and ignores the time component, so an
account expiring `2026-08-24 23:59:59` is already caught by the run executed
on `2026-08-24 18:00`. The run date defaults to "today" in the configured
application timezone (`config.php > timezone`).

### Suspension + reject push

For each fetched row the routine:

1. updates `subscribers.status = 'suspended'` (with audit columns);
2. calls `freeradius_reject_apply(username)` which deletes any existing
   `Auth-Type` rows for that username in `radcheck` and inserts a single
   `Auth-Type := Reject` row (idempotent);
3. writes an `audit_logs` entry (`Auto-suspended expired account ...`).

The username is resolved through `freeradius_username()`, so IPoE accounts
(MAC-based usernames) are handled identically to PPPoE accounts.

### Renewal lifts the block

Every renewal path (`prepaid_apply_extension`,
`prepaid_apply_plan_extension`, `postpaid_apply_extension`) sets the status
back to `active` and calls `freeradius_sync_subscriber()`, which deletes all
`radcheck` rows for the username before rebuilding them — the reject row is
gone automatically. Two manual paths do not resync, so they now call
`freeradius_reject_clear()` explicitly:

- `ajax/subscribers/save.php` when the status changes away from `suspended`;
- `ajax/subscribers/quick_update.php` when an expiration edit lifts the
  suspended status (the `expiration` case reactivates the account).

### Status-aware sync

`freeradius_sync_subscriber()` now appends `Auth-Type := Reject` whenever it
syncs an account whose status is `suspended`. Because check rows are keyed by
attribute name, this cleanly overrides the IPoE `Auth-Type := Accept` entry.
This keeps the NAS block consistent if an admin edits / re-pushes a suspended
account (e.g. via Radius Push or plan changes).

## Affected Systems

- Scheduler dispatch (System → CRON Job page shows Last Run / Status / Run Log)
- Subscriber lifecycle (status), audit log
- FreeRADIUS `radcheck` contents consumed by the NAS at authentication time

## Risks

- An account manually reactivated (status → active) without renewal keeps its
  past `Expiration` attribute, so FreeRADIUS still rejects it until renewed —
  billing reality, not a regression.
- If the scheduler host is down at 18:00, the scheduler runs the job on its
  next pass (missed schedules execute late, not skipped).

## Dependencies

- None new. Uses existing PDO layer, audit helpers, and scheduler registry.

## Deployment Notes

- No schema change; no migration required.
- Ensure the master scheduler is registered
  (`schtasks /Create /TN "NoxRadius Cron Scheduler" /TR "php <root>\cron\scheduler.php" /SC MINUTE /MO 1 /F`
  or Linux cron `* * * * * php <root>/cron/scheduler.php`). The job then runs
  automatically at 18:00 daily.
- To trigger immediately for testing: System → CRON Job → run
  "Expired Account Suspender".

## Rollback Considerations

- Revert the code files listed below (no DB rollback needed).
- Any `Auth-Type := Reject` rows already pushed remain in `radcheck`; they are
  removed per-account on the next renewal/resync of each account.

## Testing Performed

- `tests/test_expire_suspender_20260823_225300.php` — 27 passed, 0 failed
  (transaction-wrapped): expired yesterday / today 00:00 / today 23:59 all
  suspended + rejected; tomorrow untouched; already-suspended untouched;
  renewal resync removes the row; sync of suspended re-adds it; apply is
  idempotent; registry/schedule/source checks pass.
- Regression: `test_subscribers_radius_push` 58/0, `test_ipoe_calling_station_id` 5/0,
  `test_internet_plans` 214 passed / 1 pre-existing failure
  ("sidebar no longer links to items" — stale expectation unrelated to this change).
- `php -l` clean on all touched files.

## Compatibility Notes

- MySQL and SQLite portable SQL (`DATE()`).
- No breaking API/UI changes; CRON page automatically lists the new job.

## Future Considerations

- Optional SMS/email notification to subscribers when auto-suspended.
- Optional grace-period setting (suspend N days after expiry) — currently 0
  days (same-day) per requirement.
