# Change — Environment (.env) Configuration & Login Fix

- **Date:** 2026-08-01
- **Change ID:** NXR-20260801-100339
- **Type:** Bug fix + configuration refactor

## Summary

Fixed `Fatal error: Undefined constant "BASE_URL"` on `login.php` (it never loaded `config/config.php` directly). Added `.env`-based configuration via a new `helpers/env.php` loader so app URL, DB credentials, and timezone are environment-driven with fallbacks.

## Files

- **New:** `.env`, `helpers/env.php`, test, docs
- **Modified:** `config/config.php`, `login.php`, `structure.md`

## Database

None (same connection settings; sourced from `.env`).

## Verification

- `php -l` clean on all touched files
- `tests/test_env_config_20260801_100000.php` — 12 assertions passing
- All 5 prior suites pass (240 total)
