# Walkthrough — Employees & Users: Unified Account Creation

## Summary

Creating or editing an employee now happens in **one screen** that also manages that employee's login account. The Employees modal gained an "Account" section with an `has_account` toggle, username, role, and password. Saving creates/updates both the employee row and the linked `users` row atomically.

## Purpose

Previously employees and users were separate concepts with separate UIs. The goal: when you add a new employee you get a working login account too, in the same form — no separate employee and user screens.

## Scope

- `employees.user_id` FK linking an employee to a user account.
- Unified transactional save endpoint (`ajax/employees/save.php`).
- Account section in the employee modal + User column in the table.
- Atomicity + safety guards (rollback, duplicate username, last-admin guard).

## Technical Details

### Schema (`database/migrations/20260806160000_employee_user_account.sql`)
- `ALTER TABLE employees ADD COLUMN user_id INT UNSIGNED NULL` + FK to `users(id)` `ON DELETE SET NULL`, applied only if the column is absent (idempotent).

### Unified save (`ajax/employees/save.php`)
- Guarded by `employees.manage` + CSRF; `trim_inputs()` on all fields.
- Reads account inputs: `has_account`, `username`, `role`, `password`.
- **Create path (id == 0):** single transaction — insert employee, then (if `has_account`) insert user with `password_hash` (min 8), set `employees.user_id`, link. Any failure rolls back both inserts. Duplicate username is rejected before commit.
- **Update path (id > 0):**
  - Employee fields updated in a transaction.
  - If account requested: create a new user when none linked, or update the linked user (username/full_name/email/role/is_active, optional password change).
  - If account not requested but a user is linked: the account is deactivated (`is_active = 0`) and `employees.user_id` set to NULL — the user row is kept.
- `nx_guard_last_admin()` — refuses demoting/deactivating the last active admin user.
- `audit_log` add/update records for `employees` (and implicitly the linked user).

### UI (`pages/employees/index.php`)
- Query LEFT JOINs `users` to show `username` + `user_role`.
- DataTable gains a **User** column (username badge or "No account"); edit button carries `data-username`/`data-role`/`data-has-account`.
- Modal adds "Account Fields": `has_account` toggle (default **on**), `username`, `role` `<select>` (loaded from `roles` table via `NX_ROLES`), `password`.

### JS (`assets/js/crud.js`)
- `CRUD.initEmployees`: `setAccountVisibility()` toggles the account section; Add resets fields + role to the first `NX_ROLES` option; Edit prefills username/role (and password stays empty); form submit/delete handlers unchanged.

## Files Modified / Created

- **Created:** migration, `tests/test_employees_users_20260806_160000.php`, walkthrough + change log.
- **Modified:** `ajax/employees/save.php`, `pages/employees/index.php`, `assets/js/crud.js`.

## Database Impact

- Adds nullable `employees.user_id` FK. Existing employees remain `NULL` (no forced accounts). No data removed.

## API Impact

- `ajax/employees/save.php` now accepts `has_account`, `username`, `role`, `password`; responses keep the JSON `{success, message, id}` shape. Same permission + CSRF contract.

## Infrastructure Impact

- None.

## Risks

- Orphan or mismatched account if a write fails mid-way. Mitigated by the single transaction + rollback.
- Accidental account deactivation while editing an employee. Mitigated: the toggle explicitly shows its state, deactivation keeps the user row and is audit-logged.
- Locking out the last admin. Mitigated by `nx_guard_last_admin()`.

## Rollback Considerations

- Drop the FK + `employees.user_id` via a new migration and revert the three files; prior employee-only behavior is unchanged for employees without an account.

## Testing Performed

- `tests/test_employees_users_20260806_160000.php` — 21 passed, 0 failed (create links employee+user, update syncs, duplicate username rejected, deactivate detach).
- Headless-browser E2E: filled the unified modal (account on), one submit created employee + user, `employees.user_id` linked; the new user logged in (`password_verify` OK) and had technician ticket permissions.
- Full suite regression green (only pre-existing `test_env_config` env-only failures remain).

## Compatibility Notes

- Employees without accounts keep working as before; the `admin` user remains superuser; `staff`/`viewer` unchanged.

## Future Considerations

- Reset-password / self-service password change from the employee form.
- Email notifications with initial credentials.
- SSO / identity-provider mapping for the unified account.
