# Prompt — Test Safety: Audit Soft-Delete & Network Nodes Tests

**Timestamp:** 2026-08-03 12:14:28 UTC
**Change ID:** NXR-20260803-121428
**References:** NXR-20260802-081500 (SMS test-safety rework), NXR-20260801-111752, NXR-20260801-102507

Make the remaining test scripts non-destructive so running the test suite can never delete production data.

- `tests/test_record_audit_softdelete_20260801111752.php` must not run `DELETE FROM branches` or `DELETE FROM audit_logs`; it must preserve pre-existing rows.
- `tests/test_networks_nodes_20260801_102131.php` must not run `DELETE FROM nodes` (it previously wiped the entire real `nodes` table).
- Assertions that depend on a table being emptied must be rewritten to compare against the pre-existing row count.
- Verify with a real-data survival check (insert a row, run the test, confirm the row still exists) after the suite runs.

## Work Performed

1. `test_record_audit_softdelete_20260801111752.php`: replaced `DELETE FROM branches` + `DELETE FROM audit_logs` with `START TRANSACTION ... ROLLBACK`; the "visible branches" assertion now compares against a base count captured inside the transaction instead of an absolute number.
2. `test_networks_nodes_20260801_102131.php`: replaced `DELETE FROM nodes` with `START TRANSACTION ... ROLLBACK`; the "nodes cleaned up" assertion now checks the count returns to the pre-run base count; `ROLLBACK` is issued before the result summary is printed.
3. Confirmed with ripgrep that no `DELETE FROM`, `TRUNCATE` or `DROP TABLE` statements remain in any test under `tests/`.
4. Ran the full test suite: every suite passes except the pre-existing unrelated `test_env_config` failure (BASE_URL vs APP_URL). Nodes test: 56 passing; record/audit test: 54 passing.
5. Real-data survival check: inserted a `TEMP-ROLLBACK-CHECK` row in `nodes`, ran the nodes test, confirmed the row survived, then removed it.
6. Created this change's timestamped documentation set (per append-only rule).
