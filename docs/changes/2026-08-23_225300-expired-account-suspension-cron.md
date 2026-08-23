# Change — Expired Account Suspender Cron (Daily 18:00)

- **Date:** 2026-08-23
- **Change ID:** NXR-20260823-225300
- **Type:** Feature (Cron Jobs / Subscribers / FreeRADIUS)
- **References:** NXR-20260809-030000 (Monitoring active-accounts tab)

## Summary

New built-in cron job `expire_suspender` runs daily at 18:00. It suspends every
ACTIVE subscriber whose expiration day has arrived or passed (day-only
comparison, time ignored) and pushes an `Auth-Type := Reject` check item into
FreeRADIUS `radcheck`. Renewals (prepaid/postpaid extension, expiration edit,
manual unsuspend) remove the reject automatically.

## Files Created

- `cron/expire_suspender.php`
- `tests/test_expire_suspender_20260823_225300.php`
- `docs/walkthroughs/2026-08-23_225300-expired-account-suspension-cron.md`
- `docs/feature/changelog/cron-jobs/change_log_20260823_225300.md`
- `docs/changes/2026-08-23_225300-expired-account-suspension-cron.md`

## Files Modified

- `helpers/cron_jobs.php` — registered `expire_suspender`, schedule
  `Daily at 18:00`.
- `helpers/subscribers.php` — new `subscriber_suspend_expired(?string $today)`:
  day-only expired query, status → suspended, audit log per account.
- `helpers/freeradius.php` — new `freeradius_reject_apply()` /
  `freeradius_reject_clear()`; `freeradius_sync_subscriber()` now re-pushes
  `Auth-Type := Reject` for suspended accounts (overrides IPoE Accept).
- `ajax/subscribers/save.php` — clears the reject when status leaves `suspended`.
- `ajax/subscribers/quick_update.php` — clears the reject when an expiration
  edit lifts the suspended status.

## Migrations Added

- None (no schema change; uses existing `subscribers`, `radcheck`,
  `audit_logs`, `cron_job_runs` tables).

## Config Changes

- None (schedule handled by the internal scheduler registry).

## Dependencies Changed

- None.

## Breaking Changes

- None. Expired accounts were already rejected by FreeRADIUS via the
  `Expiration` attribute; this adds an explicit reject + visible status.

## Security Implications

- Positive: NAS-level hard reject (`Auth-Type := Reject`) for expired accounts,
  independent of password checks; all writes remain parameter-bound; cron is
  CLI-only.

## Rollback Requirements

- Revert the files listed above. No DB rollback required; leftover
  `Auth-Type := Reject` rows are cleared on each account's next renewal/resync.

## Verification

- `tests/test_expire_suspender_20260823_225300.php` — 27 passed, 0 failed.
- Regression: radius push 58/0, IPoE 5/0; internet plans 214/1 pre-existing
  unrelated failure ("sidebar no longer links to items").
- Pre-existing unrelated fatal: `test_prepaid_subscription_20260815140000`
  reads `pages/finance/index.php` which no longer exists (unchanged by this work).
