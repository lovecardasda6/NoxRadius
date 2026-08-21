# Change — Internet Plan Save: Monthly Fee Overflow Validation + Error Logging

- **Timestamp:** 2026-08-21 11:06:22 (UTC+8)
- **Change ID:** NXR-20260821-110622
- **Author/Agent:** ox-alpha (opencode)

## Summary

Fixes "Failed to save internet plan." when saving a plan whose Monthly Fee
exceeds the `internet_plans.monthly_fee DECIMAL(10,2)` capacity
(99,999,999.99). The overflow previously reached INSERT and threw
`SQLSTATE[22003] (1264 Out of range value)`, which the endpoint's catch block
converted into an unlogged HTTP 500 ("Database error occurred."), surfaced in
the UI as the generic failure toast.

## Files Created

- `docs/walkthroughs/2026-08-21_110622-internet-plan-monthly-fee-overflow-fix.md`
- `docs/changes/2026-08-21_110622-internet-plan-monthly-fee-overflow-fix.md`

## Files Modified

- `ajax/items/plan_save.php` — added upper-bound fee validation
  (`> 99999999.99` rejected with a friendly message); catch block now logs
  the exception class/message/file/line via `error_log` before responding.
- `pages/items/internet-plan-form.php` — fee input `max="99999999.99"`.

## Operations Performed

- Diagnosis: access-log triage (3× HTTP 500 @ 10:54:53–10:55:05), CLI payload
  sweep reproducing the failure, direct PDO probe confirming
  `SQLSTATE[22003] 1264 Out of range value for column 'monthly_fee'`.
- Post-fix verification: overflow case returns HTTP 200 JSON with the
  friendly message; normal create/update replays succeed; probe rows removed;
  `php -l` clean on both modified files.

## Database Changes

- None. No migrations added or required (column capacity unchanged).

## API Changes

- Response contract unchanged; one new validation failure path returning
  standard `{success:false,message:...}` JSON.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Fees ≥ 100,000,000 were never storable (they always errored out).

## Security Implications

- Positive: exceptions are now logged server-side without exposing internals
  to the client; response messages remain user-safe.

## Rollback Requirements

- Revert the two modified files. No data rollback needed.

## Compatibility Notes

- MySQL/SQLite portable code paths untouched; validation is driver-agnostic.
