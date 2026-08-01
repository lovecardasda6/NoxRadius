# Technical Walkthrough: Login, Logout & Dashboard (Database Auth)

**Timestamp:** 2026-08-01 09:16:51 UTC
**Module:** Authentication / Dashboard

## Summary

Database-backed authentication flow: login verifies credentials against the `users` table, starts a session, and redirects to a protected dashboard. `migration.php` and `seeder.php` bootstrap the schema and admin account.

## Purpose

Provide authenticated access to the management console and a dashboard view once logged in, following the project's migration-first and security guidelines.

## Scope

- Database: `users` table migration; `migrations` tracking table; `migration.php` runner; `seeder.php`
- Auth: `login.php`, `logout.php`, `helpers/auth.php` (session helpers)
- UI: `dashboard.php`, `assets/css/auth.css`, `assets/css/dashboard.css`, `assets/js/dashboard.js`

## Technical Details

### Migration system
- `migration.php` connects without a DB, runs `CREATE DATABASE IF NOT EXISTS`, then creates a `migrations` table to track applied files, then applies pending `database/migrations/*.sql` in sorted order
- Migration file: `20260801091651_create_users_table.sql` (append-only, timestamped)

### Seeder
- `seeder.php` inserts the `admin` user with `password_hash($password, PASSWORD_DEFAULT)` (bcrypt). Skips users that already exist. Credentials: `admin` / `admin123`.

### Login flow
1. `session_start()`
2. If already authenticated → redirect to `dashboard.php`
3. On POST: `trim_inputs()`, `csrf_validate()`, `validate_required()`
4. Query `users` by username or email where `is_active = 1`
5. `password_verify()` against `password_hash`
6. On success: update `last_login_at`, `session_regenerate_id(true)`, `auth_login()` stores user in session, redirect to dashboard
7. On failure: friendly error via Bootstrap alert

### Logout
- `auth_logout()` (session_unset + session_destroy), redirect to login

### Dashboard
- `auth_require()` at top redirects unauthenticated users to login
- Shows logged-in user (`full_name` fallback to username) in a user chip
- Stat tiles, bandwidth + plan charts (Chart.js), active sessions DataTable, alerts list
- DataTable `#` first column renumbered per displayed page via `drawCallback` (`api.page.info().start + i + 1`) — Section 13 convention
- Theme toggle persisted in localStorage; sidebar collapses below 992px

### db_helper fixes
- `db_query()` now uses `prepare()` + `execute()` (PDO::query doesn't accept bound params)
- Added `db_count()`

### BASE_URL
- Defined as constant `/NoxRadius` in `config/config.php`; used by `auth_require()` redirect

## Files Modified

- Created: migration SQL, `login.php`, `logout.php`, `dashboard.php`, `assets/css/auth.css`, `assets/css/dashboard.css`, `assets/js/dashboard.js`, test, docs
- Modified: `helpers/db_helper.php`, `config/config.php`, `migration.php`, `seeder.php`

## Database Impact

- New tables: `users`, `migrations` (via migration run)
- Migration applied on this environment; `migrations` row recorded
- No destructive operations

## API Impact

None. All flows are server-rendered pages.

## Infrastructure Impact

- CDN assets only (Bootstrap, Bootstrap Icons, jQuery, DataTables, Chart.js, Google Fonts Inter)
- Requires MySQL reachable at `127.0.0.1` (Laragon default)

## Risks

- Default admin password (`admin123`) must be changed in production
- Sessions are file-based (default PHP); fine for single-server
- Demo data on dashboard is static until network modules are built

## Rollback Considerations

- Revert application files via git; database keeps `users`/`migrations` tables (preserve history)
- To remove auth: delete new files; migration stays as immutable history (a future down-migration would be a new file)

## Testing Performed

- `php -l` on all touched PHP files — clean
- `tests/test_login_dashboard_20260801_091651.php` — 26 assertions passing, including live DB checks (users table exists, admin seeded, password verifies, CSRF validates)

## Compatibility Notes

- PHP 8.1, PDO MySQL, Bootstrap 5.3, DataTables 1.13, Chart.js 4.4
- MySQL-only connection for now (SQLite translation layer is a stub and needs the emulation layer from the guidelines before it works)

## Future Considerations

- Add registration / password reset / role-based menu rendering
- Wire dashboard stats/sessions/alerts to real network data
- Change default admin password; add `ADMIN_PASSWORD` env config
- Implement SQLite translation layer fully
