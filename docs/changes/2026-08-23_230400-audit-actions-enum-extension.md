# Change — Audit Actions ENUM Extension (run / close / online / offline)

- **Date:** 2026-08-23
- **Change ID:** NXR-20260823-230400
- **Type:** Fix (Audit / Schema)
- **References:** NXR-20260823-225300 (Expired Account Suspender cron — surfaced
  this bug via the CRON page Run button)

## Summary

Extended the `audit_logs.action` ENUM with six values endpoints were already
writing (`close`, `tag_subscriber`, `run`, `run_failed`, `online`, `offline`).
Previously those writes fataled with MySQL error 1265 ("Data truncated for
column 'action'"), most visibly when clicking Run on System → CRON Job: the
job executed, then `ajax/cron-jobs/run.php` crashed before responding.

## Files Created

- `database/migrations/20260823230400_extend_audit_actions_enum_run_close_online_offline.sql`
- `tests/test_audit_actions_enum_20260823_230400.php`
- `docs/walkthroughs/2026-08-23_230400-audit-actions-enum-extension.md`
- `docs/feature/changelog/audit/change_log_20260823_230400.md`
- `docs/changes/2026-08-23_230400-audit-actions-enum-extension.md`

## Files Modified

- None.

## Migrations Added

- `20260823230400_extend_audit_actions_enum_run_close_online_offline.sql` —
  additive ENUM extension, applied via `php migration.php`.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Existing enum members and rows are untouched.

## Security Implications

- Positive: audit logging can no longer be silently skipped by fatal error on
  these actions (the fatal also aborted the endpoint's JSON response).

## Rollback Requirements

- None required; do not narrow the ENUM back once new-value rows exist.

## Verification

- `php migration.php` → APPLIED.
- `tests/test_audit_actions_enum_20260823_230400.php` — 21 passed, 0 failed.
- Manual probe: transactional inserts of all six actions succeeded, rolled back.
- Regression: expire suspender 27/0; cron-jobs suite failures are pre-existing
  stale sidebar expectations unrelated to this change.
