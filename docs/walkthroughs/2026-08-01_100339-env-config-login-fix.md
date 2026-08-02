# Technical Walkthrough: Environment (.env) Configuration & Login Fix

**Timestamp:** 2026-08-01 10:03:39 UTC
**Module:** Configuration / Authentication

## Summary

Added `.env`-based configuration with a small `helpers/env.php` loader (`load_env()` + `env()`), and fixed the fatal `Undefined constant "BASE_URL"` on `login.php` by having it load `config/config.php` directly.

## Purpose

Centralize environment-specific settings (app URL, DB credentials, timezone) outside code so the same repo can run in different environments, and resolve the login-page crash that blocked redirects and the "Back to Home" link.

## Root Cause

`login.php` only required `config/database.php`. That file does `$config = require __DIR__ . '/config.php'` **inside** `DatabaseFactory::get_db_connection()`, which runs lazily only when a DB connection is first created. On an already-logged-in visit, `auth_check()` short-circuits before any query, so `BASE_URL` was never defined when `login.php:13` used it.

## Technical Details

### helpers/env.php
- `load_env(string $path)`: reads a `.env` file line by line, skips blanks and `#`/`;` comments, splits on the first `=`, strips surrounding quotes, and populates `$_ENV` + `putenv()` (first one wins per key).
- `env(string $key, ?string $default = null)`: reads from `$_ENV` / `getenv()` with an optional default; returns null when unset and no default.

### config/config.php
- Loads `helpers/env.php`, calls `load_env(__DIR__ . '/../.env')`, then:
  - `define('BASE_URL', env('APP_URL', '/NoxRadius'))`
  - returns the config array (database driver/host/db/user/pass, base_url, timezone) sourced from env vars with hardcoded fallbacks

### .env
- New file at project root with `APP_URL`, `APP_TIMEZONE`, `DB_DRIVER`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
- `DB_PASSWORD` intentionally empty for the local Laragon root/no-password setup.

### login.php
- Added `require_once __DIR__ . '/config/config.php';` before `database.php`, guaranteeing `BASE_URL` exists at line 13 and line 61 regardless of DB laziness.

## Files Modified

- Created: `.env`, `helpers/env.php`, `tests/test_env_config_20260801_100000.php`, docs
- Modified: `config/config.php`, `login.php`, `project-init/structure.md`

## Database Impact

None. Connection settings are read from the same defaults; no schema changes.

## API Impact

None.

## Infrastructure Impact

- `.env` is plain-text; production should use real values and keep the file out of source control (no git repo configured here).
- Existing hardcoded fallbacks preserve behavior even if `.env` is absent.

## Risks

- If `.env` is committed with real credentials, secrets leak. Do not commit real secrets.
- `load_env()` does not override existing `$_ENV`/`getenv()` entries (first-wins); system-level vars take precedence over the file.

## Rollback Considerations

- Remove `.env` and revert `config/config.php` to hardcoded values; `helpers/env.php` can stay unused.
- The `login.php` `require_once` addition is safe to keep regardless.

## Testing Performed

- `php -l` clean on `config.php`, `env.php`, `login.php`, `logout.php`
- `tests/test_env_config_20260801_100000.php` — 12 assertions passing (.env exists, env() reads/fallback/null, BASE_URL defined, config array populated, login loads config)
- All 5 existing test suites still pass (240 total assertions)
- CLI boot check: `BASE_URL` resolves, DB query succeeds against `noxradius`

## Compatibility Notes

- PHP 8.1 (`str_starts_with` available since 8.0)
- No external dependencies; loader is dependency-free

## Future Considerations

- Add `.env.example` committed to the repo for onboarding
- Add `load_env` support for nested/parent directory lookups if paths change
- Wire `APP_ENV` to debug/error display toggles
