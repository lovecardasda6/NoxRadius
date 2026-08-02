# Walkthrough — Record Audit Columns & Soft Delete

- **Timestamp:** 2026-08-01 11:17:52 UTC
- **Change ID:** NXR-20260801-111752
- **Author/Agent:** AI assistant (opencode)

## Summary

Added the standard record audit columns (`created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) to every business and FreeRADIUS table, and switched all existing CRUD modules (branches, employees, nodes, NAS) from hard deletes to soft deletes. List queries now hide soft-deleted records. This implements the newly appended Section 17 of `project-init/_appendable_guidelines.md`.

## What was done

1. **Migration `20260801111752_add_record_audit_columns.sql`**
   - Idempotent via `information_schema` column guards + `PREPARE`/`EXECUTE`.
   - Adds the 7 audit/soft-delete columns to: `users`, `branches`, `employees`, `nodes`, `nas`, `radacct`, `radcheck`, `radgroupcheck`, `radgroupreply`, `radreply`, `radusergroup`, `radpostauth`, `radgroupmember`, `radippool`.
   - `audit_logs` and `migrations` are intentionally excluded (append-only audit trail).
   - All new columns are NULLable so system/seeder writes remain valid.
   - Applied successfully and verified via `SHOW COLUMNS` on all 14 tables.

2. **`helpers/audit.php`** — new helpers:
   - `audit_created_by()` → `auth_user_id()`.
   - `audit_add_columns($data)` → injects `created_by`.
   - `audit_update_columns($data)` → injects `updated_by`.
   - `soft_delete($table, $id, $remarks)` → `db_update` setting `deleted_by`, `deleted_at`, `deleted_remarks` where `id = :id AND deleted_at IS NULL` (no-op on already-deleted rows).

3. **CRUD endpoints updated** (`branches`, `employees`, `nodes`, `nas`):
   - `save.php` / `save_nas.php`: insert uses `audit_add_columns`, update uses `audit_update_columns`; existence checks now require `deleted_at IS NULL`.
   - `delete.php` / `delete_nas.php`: replaced `db_delete` with `soft_delete`; accept optional `remarks` field; audit log preserved.

4. **List queries filter soft-deleted rows** — `pages/branches/index.php`, `pages/employees/index.php` (both the employee list and the active-branch dropdown), `pages/networks/nodes.php`, `pages/networks/nas.php`, `pages/networks/live-map.php`, `ajax/networks/search_nodes.php` (parent autocomplete), and `ajax/networks/save.php` parent-existence check all add `deleted_at IS NULL`.

5. **`assets/js/crud.js`** — added `CRUD.confirmDelete(message, callback)` which shows a SweetAlert2 confirm with an optional reason input, then calls `callback(ok, remarks)`. All four delete handlers now send `remarks` to their delete endpoints.

## Verification

- Migration applied: 1 new migration, re-run safe (idempotent).
- Column presence verified on all 14 tables; `audit_logs` confirmed to NOT have `deleted_at`.
- `tests/test_record_audit_softdelete_20260801111752.php` — 54 passed, 0 failed (covers column presence, helper behavior, insert/update attribution, soft delete lifecycle, list filtering, endpoint wiring, crud.js remarks, and guideline Section 17).
- Full suite re-run: all suites green (auth 59, freeradius 16, homepage 18, landing 34, login 29, livemap 25, nas 29, nodes 56, sidebar 105, record-audit 54). Only `test_env_config` 10/12 remains a pre-existing unrelated `.env` BASE_URL mismatch.

## Notes

- No restore UI or deleted-record filter was added to pages — per the user's scope decision, delete UX is soft-delete-only for now.
- `users` updates made outside an authenticated context (e.g. `login.php` `last_login_at`) intentionally do not set `updated_by` since the actor is not yet authenticated; the column is nullable to permit this.
