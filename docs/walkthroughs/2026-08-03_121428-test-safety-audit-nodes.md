# Technical Walkthrough: Test Safety for Audit Soft-Delete & Network Nodes Tests

**Timestamp:** 2026-08-03 12:14:28 UTC
**Module:** System / Test Suite
**References:** NXR-20260802-081500, NXR-20260801-111752, NXR-20260801-102507

## Summary

The two remaining test scripts that still ran destructive `DELETE FROM` statements against production tables were made non-destructive using the same `START TRANSACTION ... ROLLBACK` pattern applied to the SMS gateway tests. Running the full test suite now can no longer wipe the `branches`, `audit_logs` or `nodes` tables.

## Purpose

`test_networks_nodes_20260801_102131.php` issued `DELETE FROM nodes`, which erased the entire real node inventory whenever the suite ran. `test_record_audit_softdelete_20260801111752.php` issued `DELETE FROM branches` and `DELETE FROM audit_logs`, which removed real branch records and the real audit history. Both also used absolute assertions (`COUNT(*) === 0`) that assumed the tables were empty, making them fragile and destructive.

## Scope

- `tests/test_networks_nodes_20260801_102131.php`
- `tests/test_record_audit_softdelete_20260801111752.php`

## Technical Details

- Both scripts now call `db_query('START TRANSACTION')` at the point where the old `DELETE` statements were, and `db_query('ROLLBACK')` immediately before the final result line. Because MySQL InnoDB rolls back all uncommitted work when a connection closes, real data stays safe even if a test aborts mid-run (the same guarantee used by the SMS tests in NXR-20260802-081500).
- Destructive absolute assertions were replaced with relative ones: the tests capture the pre-run row count inside the transaction (`$baseCount`) and assert the count returns to that baseline (`nodes cleaned up`, `visible branches`), instead of asserting the table is empty.
- A ripgrep sweep over `tests/` (`DELETE FROM|TRUNCATE|DROP TABLE`) now returns no matches, confirming no destructive SQL remains in the suite.

## Files Modified

- `tests/test_networks_nodes_20260801_102131.php`
- `tests/test_record_audit_softdelete_20260801111752.php`

## Files Created

- None (this is a test-safety correction to existing scripts; docs set only)

## Database Impact

- None. The changes intentionally stop deleting production rows; no schema or data change.

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Very low. Transaction rollback is standard InnoDB behavior; the relative-count assertions are robust regardless of how many real rows exist.

## Rollback Considerations

- Restore the two test files to their pre-change state (which contained the destructive statements). No migration or data impact.

## Testing Performed

- `php -l` clean on both modified files.
- `tests/test_networks_nodes_20260801_102131.php` — 56 assertions passing.
- `tests/test_record_audit_softdelete_20260801111752.php` — 54 assertions passing.
- Full suite run: all suites pass except the pre-existing unrelated `test_env_config` failure (BASE_URL vs APP_URL).
- Real-data survival check: inserted a `TEMP-ROLLBACK-CHECK` row in `nodes`, ran the nodes test, confirmed the row was still present afterwards, then removed it.

## Compatibility Notes

- PHP 8.1, MySQL InnoDB (transaction-safe).

## Future Considerations

- `test_env_config_20260801_100000.php` still fails on `BASE_URL` / `APP_URL`; it is a pre-existing, unrelated issue and not part of this change.
