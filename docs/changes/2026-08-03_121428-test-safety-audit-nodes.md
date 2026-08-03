# Change — Test Safety: Audit Soft-Delete & Network Nodes Tests

- **Date:** 2026-08-03
- **Change ID:** NXR-20260803-121428
- **Type:** Test-safety fix (System / Test Suite)
- **References:** NXR-20260802-081500 (SMS test-safety rework), NXR-20260801-111752, NXR-20260801-102507

## Summary

The last two test scripts that still deleted production data are now non-destructive. They wrap their DB-mutating sections in `START TRANSACTION ... ROLLBACK` and assert against pre-run row counts instead of asserting tables are empty. No test under `tests/` issues `DELETE FROM`, `TRUNCATE` or `DROP TABLE` anymore.

## Files

- **Modified:** `tests/test_networks_nodes_20260801_102131.php`, `tests/test_record_audit_softdelete_20260801111752.php`

## Details

- `test_networks_nodes_20260801_102131.php`: replaced `DELETE FROM nodes` with `START TRANSACTION`; "nodes cleaned up" now asserts the count returns to the pre-run `$baseCount`; `ROLLBACK` issued before the summary.
- `test_record_audit_softdelete_20260801111752.php`: replaced `DELETE FROM branches` / `DELETE FROM audit_logs` with a transaction wrap; the visible-branches assertion is now relative to a base count.
- Ripgrep sweep confirms no destructive SQL remains anywhere under `tests/`.

## Verification

- Nodes test: 56 assertions passing; record/audit test: 54 assertions passing.
- Real-data survival check: a `TEMP-ROLLBACK-CHECK` row inserted in `nodes` survived a full nodes-test run and was then removed.
- Full suite green except the pre-existing unrelated `test_env_config` failure (BASE_URL vs APP_URL).
