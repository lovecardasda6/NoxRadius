# Prompt — Authorization, Branches, Employees & Audit Log

**Timestamp:** 2026-08-01 09:36:49 UTC
**Change ID:** NXR-20260801-093649

Implement authentication and authorization for the project with:

1. Branches management (CRUD)
2. Employees management (CRUD) with the ability to assign each employee to a branch
3. Role-based authorization controlling what each user can view and manage
4. An `audit_log` rule added to the appendable guidelines where EVERY employee change (and branch change) is recorded with:
   - indication of what action was performed: `add` / `update` / `delete`
   - description
   - `prev_record`
   - `new_record`
   - the user who performed the change
   - when it was performed

Follow the project's migration-first, append-only documentation, DataTables row-number, and security guidelines.
