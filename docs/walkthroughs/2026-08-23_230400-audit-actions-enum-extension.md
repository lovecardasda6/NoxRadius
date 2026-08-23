# Walkthrough — Audit Actions ENUM Extension (run / close / online / offline)

- **Timestamp:** 2026-08-23 23:04:00 (UTC+8)
- **Change ID:** NXR-20260823-230400
- **Type:** Fix (Audit / Schema)

## Summary

`audit_logs.action` was an ENUM missing several action values that endpoints
actually write (`close`, `tag_subscriber`, `run`, `run_failed`, `online`,
`offline`). In MySQL strict mode every such write fataled with
`SQLSTATE[01000]: Warning: 1265 Data truncated for column 'action'`. Most
visibly, clicking **Run** on System → CRON Job executed the job but then
crashed in `ajax/cron-jobs/run.php` before answering the browser.

## Purpose

Make audit logging work for every action the application emits without
changing any endpoint code.

## Scope

- `database/migrations/20260823230400_extend_audit_actions_enum_run_close_online_offline.sql` (new)
- `tests/test_audit_actions_enum_20260823_230400.php` (new)
- No application code changed.

## Technical Details

Additive ENUM extension (same pattern as `20260814170000_extend_audit_actions_enum.sql`):

```sql
ALTER TABLE audit_logs
    MODIFY action ENUM('add','update','delete','approve','process','remit',
                       'close','tag_subscriber','run','run_failed',
                       'online','offline') NOT NULL;
```

Mapping of previously-missing values to their writers:

| Action | Writer |
|---|---|
| `close` | ajax/tickets/close.php |
| `tag_subscriber` | ajax/technician/ticket_tag_subscriber.php, ajax/networks/unauthorized_onu_tag.php |
| `run` / `run_failed` | ajax/cron-jobs/run.php |
| `online` / `offline` | ajax/cron-jobs/ping_check.php |

Applied via `php migration.php` (tracked in the `migrations` table).

## Files Modified

- None (migration + test + docs only).

## Database Impact

- `audit_logs.action` ENUM widened; all existing values preserved; no data
  rewritten. Applied to the dev database on 2026-08-23.

## API Impact

- None. Endpoints keep writing the same values; they simply no longer fatal.

## Infrastructure Impact

- None.

## Risks

- Minimal. ENUM is longer; storage unchanged (1 byte while ≤ 255 members).

## Rollback Considerations

- Not reversible by dropping enum members if rows with new values exist
  (would again truncate). Safe rollback: none needed; leaving the wider ENUM
  is harmless.

## Testing Performed

- `php migration.php` — APPLIED: 20260823230400_extend_audit_actions_enum_run_close_online_offline.sql
- `tests/test_audit_actions_enum_20260823_230400.php` — 21 passed, 0 failed
  (column type contains all 12 actions; each new action inserts cleanly;
  source checks confirm the writer endpoints).
- Regression: `test_cron_jobs_20260808160000.php` — 54 passed, 2 failed
  (both pre-existing stale "sidebar no longer has CRON Job" expectations,
  unrelated to this fix).
- Regression: `test_expire_suspender_20260823_225300.php` — 27 passed, 0 failed.

## Compatibility Notes

- MySQL-only syntax (ENUM), matching the existing schema style.

## Future Considerations

- Consider migrating `action` to VARCHAR(32) with an application-level
  whitelist to stop this class of bug recurring.
