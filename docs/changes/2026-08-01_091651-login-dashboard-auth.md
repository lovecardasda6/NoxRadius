# Change: Login, Logout & Dashboard (Database Auth)

**Timestamp:** 2026-08-01 09:16:51 UTC
**Module:** Authentication / Dashboard
**Author/Agent:** AI assistant (opencode)

## Summary

Added database-backed authentication and the authenticated dashboard. Created the `users` table migration, implemented `migration.php` and `seeder.php`, and built `login.php`, `logout.php`, and `dashboard.php`. Admin credentials: `admin` / `admin123`.

## What Changed

- New migration `20260801091651_create_users_table.sql` (append-only, timestamped)
- `migration.php` — applies pending migrations, tracks them in a `migrations` table, auto-creates the database
- `seeder.php` — seeds the `admin` user (bcrypt hashed)
- `login.php` — DB-backed login with CSRF, input trimming, `password_verify`, session regeneration
- `logout.php` — destroys session, redirects to login
- `dashboard.php` — protected page using `auth_require()`, shows logged-in user, stat tiles, charts, online sessions DataTable (incrementing `#`), alerts
- `assets/css/auth.css` — login page tile-UI styles
- `assets/css/dashboard.css` — dashboard tile-UI styles (sidebar/topbar/tiles/DataTables)
- `assets/js/dashboard.js` — theme toggle, sidebar, charts, DataTable `#` renumbering
- `helpers/db_helper.php` — fixed to use prepared statements; added `db_count()`
- `config/config.php` — defines `BASE_URL`

## Files

- Created: migration SQL, `login.php`, `logout.php`, `dashboard.php`, `assets/css/auth.css`, `assets/css/dashboard.css`, `assets/js/dashboard.js`, `tests/test_login_dashboard_20260801_091651.php`, docs
- Modified: `helpers/db_helper.php`, `config/config.php`, `migration.php`, `seeder.php`

## Tests

`tests/test_login_dashboard_20260801_091651.php` — 26 checks, all passing, including live DB assertions (users table, seeded admin, password verify, CSRF).

## Credentials

- Username: `admin`
- Password: `admin123`
