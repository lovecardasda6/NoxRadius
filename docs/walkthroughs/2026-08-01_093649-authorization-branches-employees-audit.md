# Technical Walkthrough: Authorization, Roles, Branches, Employees & Audit Log

**Timestamp:** 2026-08-01 09:36:49 UTC
**Module:** Authentication / Authorization / Branches / Employees / Audit Log

## Summary

Added role-based access control (admin / staff / viewer), branch and employee management (with employee-to-branch assignment), and a full audit trail that records every employee and branch change with action type, description, previous/new record snapshots, the acting user, and timestamp.

## Purpose

Let multiple users with different permission levels manage branches and employees, and keep an append-only record of every change for traceability and future analysis, per the new Authorization & Audit Log guidelines.

## Scope

- Database: `branches`, `employees`, `audit_logs` migrations; `seeder.php` now also seeds `staff` / `viewer` users
- Auth: `helpers/auth.php` permission helpers (`auth_can`, `auth_require_permission`, `auth_role_permissions`)
- Audit: `helpers/audit.php` (`audit_log`, `audit_encode`)
- Layout: `templates/partials/sidebar.php`, `templates/partials/topbar.php`; `dashboard.php` refactored to include them
- Pages: `pages/branches/index.php`, `pages/employees/index.php`, `pages/audit/index.php`
- AJAX: `ajax/branches/save.php`, `ajax/branches/delete.php`, `ajax/employees/save.php`, `ajax/employees/delete.php`
- JS: `assets/js/crud.js` (shared DataTables + CRUD wiring), `assets/css/dashboard.css` additions

## Technical Details

### Permission model
- `auth_role_permissions()`: `admin => ['*']`, `staff => [branches.view, branches.manage, employees.view, employees.manage, audit.view]`, `viewer => [branches.view, employees.view]`
- `auth_can($permission)`: admin short-circuits to `true`; otherwise in-role check
- `auth_require_permission($permission)`: guards pages and AJAX endpoints (redirect / 403 + JSON error)
- Sidebar partial filters nav items via optional `permission` key per item

### Schema
- `branches`: id, name, code (unique), address, city, status, timestamps
- `employees`: id, branch_id (FK, ON DELETE SET NULL), first_name, last_name, email, phone, position, status, timestamps
- `audit_logs`: id, user_id, username, module, action ENUM('add','update','delete'), description, prev_record TEXT, new_record TEXT, created_at

### Audit helper
- `audit_log($module, $action, $description, $prevRecord, $newRecord)` inserts the row with `user_id`/`username` from the session
- `audit_encode($record)` JSON-encodes a row snapshot (NULL-safe)
- add: prev NULL, new full row; update: prev = before, new = after (prev captured before write); delete: prev = row, new NULL

### Pages
- Branches / Employees: DataTables with `#` first column renumbered per displayed page via `drawCallback` (`api.page.info().start + i + 1`) — Section 13
- Management buttons (Add/Edit/Delete) hidden unless the user has the `.manage` permission
- Audit page: newest-first list with action badges (add=success, update=warning, delete=danger) and a modal comparing prev/new records

### AJAX endpoints
- All POST, `csrf_require()`, `auth_require_permission()` before any output, `trim_inputs()`, `htmlspecialchars` on output
- Every mutation writes an audit entry in the same request after the DB write succeeds

## Files Modified

- Created: 3 migrations, `helpers/audit.php`, sidebar/topbar partials, 3 pages, 4 AJAX endpoints, `assets/js/crud.js`, test, docs
- Modified: `helpers/auth.php`, `dashboard.php`, `seeder.php`, `assets/css/dashboard.css`, `project-init/_appendable_guidelines.md` (Sections 15 & 16), `project-init/structure.md`

## Database Impact

- New tables: `branches`, `employees`, `audit_logs` (migration 20260801 09:31:47/48/49, applied)
- `seeder.php` now also seeds `staff` / `staff123` and `viewer` / `viewer123`
- No destructive operations

## API Impact

New POST endpoints (JSON responses): `ajax/branches/save.php`, `ajax/branches/delete.php`, `ajax/employees/save.php`, `ajax/employees/delete.php`.

## Infrastructure Impact

- CDN assets only (Bootstrap, Bootstrap Icons, jQuery, DataTables, SweetAlert2 toast on pages)
- Requires MySQL reachable at `127.0.0.1` (Laragon default)

## Risks

- Default credentials (`admin/admin123`, `staff/staff123`, `viewer/viewer123`) must be changed in production
- Audit table grows unbounded; future cleanup/rotation policy needed (never delete without explicit approval)
- Deleted branches keep employees with `branch_id = NULL` (shown as "Unassigned")

## Rollback Considerations

- Revert application files via git; database keeps new tables (preserve history)
- Migrations are immutable; a future down-migration would be a new append-only file

## Testing Performed

- `php -l` on all touched PHP files — clean
- `tests/test_auth_audit_20260801_093649.php` — 57 assertions passing, including live DB checks (tables exist, permissions per role, branch CRUD, audit add/update/delete rows with prev/new snapshots and user/timestamp)

## Compatibility Notes

- PHP 8.1, PDO MySQL, Bootstrap 5.3, DataTables 1.13, jQuery 3.7
- MySQL-only connection for now (SQLite translation layer is a stub)

## Future Considerations

- Add user management UI (create users, change roles) restricted to admin
- Paginate the audit log server-side instead of loading the latest 500
- Wire Tickets module (placeholder in sidebar) to real data
