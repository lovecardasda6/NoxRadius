# Change — Dashboard Authentication Sessions per Day

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-223000
- **Type:** Feature (Dashboard)
- **References:** NXR-20260801-110557 (FreeRADIUS schema), NXR-20260801-090645 (dashboard homepage)

## Summary

Added an **Authentication Sessions per Day** chart to the dashboard
(`dashboard.php`). It counts successful RADIUS authentication attempts
(`Access-Accept` rows) per calendar day over the last 14 days using the
`radpostauth` table, renders them as a bar chart (Chart.js), and shows the peak
day and peak count in the card header.

## Files Created

- `docs/feature/changelog/dashboard/change_log_20260808_223000.md`
- `database/migrations/20260808220000_seed_demo_radpostauth.sql` — demo auth rows
  for the last ~10 days (relative dates) so the chart is populated in development.

## Files Modified

- `dashboard.php` — aggregation query over `radpostauth` (`deleted_at IS NULL`,
  last 14 days), 14-day label/accept/total series, peak day computation, new
  "Authentication Sessions per Day" card with `#chartAuth` canvas, and
  `window.NX_AUTH_CHART` JSON embedded before `dashboard.js`.
- `assets/js/dashboard.js` — `initCharts()` renders the auth bar chart when
  `#chartAuth` and `window.NX_AUTH_CHART` are present (dataset "Authenticated
  sessions", y-axis integer ticks).
- `tests/test_login_dashboard_20260801_091651.php` — assertions for the chart
  card, query, Access-Accept filter, deleted filter, seed migration, and a live
  aggregation check against `radpostauth`.

## Migrations Added

- `20260808220000_seed_demo_radpostauth.sql` — INSERT demo auth rows only. Safe,
  non-destructive, uses `DATE_SUB(NOW(), INTERVAL n DAY)` so the 14-day window
  stays populated. Passwords stored as `'********'` (masked) and never selected
  by the UI.

## Config Changes

- None.

## Dependencies Changed

- None (Chart.js 4.4.1 already loaded via CDN for the existing charts).

## Breaking Changes

- None.

## Security Implications

- **Positive:** the page stays behind `auth_require()`; only counts per day are
  exposed (no usernames, replies, or `pass` values); all output is escaped with
  `htmlspecialchars()`.

## Rollback Requirements

- Remove the chart card and `NX_AUTH_CHART` script from `dashboard.php`, the
  auth chart block from `assets/js/dashboard.js`, the new test assertions, and
  the seed migration file (seed data itself is non-destructive demo data).

## Verification

- `php -l` clean on `dashboard.php` and the test file.
- `php tests/test_login_dashboard_20260801_091651.php` — 43 passed, 0 failed.
- Live query confirms per-day `total` / `accepted` aggregation returns data
  (peak day detected).

## Follow-ups

- None.
