# Change — Employees & Users: Unified Account Creation

- **Date:** 2026-08-06
- **Change ID:** NXR-20260806-160000
- **Type:** Feature (Employees / Users)
- **References:** NXR-20260801-093649 (Employees), NXR-20260806-120000 (User Management), NXR-20260806-150000 (Tickets)

## Summary

Employee creation/editing and user account creation are merged into **one UI**: adding or editing an employee in the Employees page can also create, link, or deactivate that employee's login account. There is no separate employee vs user workflow anymore.

## Files Created

- `database/migrations/20260806160000_employee_user_account.sql`
- `tests/test_employees_users_20260806_160000.php`

## Files Modified

- `ajax/employees/save.php` — rewritten as a single transactional save handling both employee data and the linked user account.
- `pages/employees/index.php` — new User column (username badge or "No account"); account fields section in the modal (has_account toggle, username, role, password); passes `NX_ROLES` + user data-attributes to JS.
- `assets/js/crud.js` — `CRUD.initEmployees` rewritten: account section visibility, add/edit prefill of account fields, role dropdown from `roles` table.

## Migrations Added

- `20260806160000_employee_user_account.sql` (idempotent): adds `employees.user_id INT UNSIGNED NULL` with FK → `users(id)` `ON DELETE SET NULL`. Non-destructive; existing employees untouched.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- The Employees save endpoint now also writes to `users`. Behavior is additive: existing employees with no account keep `user_id = NULL` and are unaffected. Creating an employee without `has_account` behaves as before.

## Security Implications

- **Positive:** atomic create/link — a new employee+user is written in one transaction and rolled back on any failure; duplicate usernames rejected; passwords hashed (`password_hash`, min 8 chars) and never stored in plaintext; `users` writes always happen through the unified endpoint so no orphaned rows; `nx_guard_last_admin()` prevents demoting/deactivating the last active admin.
- **Caution:** the unified save carries user-account powers; it stays gated by `employees.manage` + CSRF like before.

## Rollback Requirements

- Revert `save.php`/`crud.js`/`index.php` to the prior employee-only version and add a migration that drops `employees.user_id` (FK first). No existing account data is lost.

## Verification

- `php -l` clean on changed PHP files; `node --check` clean on `crud.js`.
- `tests/test_employees_users_20260806_160000.php` — 21 passed, 0 failed.
- Headless-browser E2E: adding an employee with `has_account` created the employee **and** linked user in one submit; new user logged in and carried technician permissions.
- Regression: full suite green (only pre-existing `test_env_config` env-only failures remain).

## Follow-ups

- Self-service password change from the employee edit form; reset-password link; SSO/ID-provider mapping.
