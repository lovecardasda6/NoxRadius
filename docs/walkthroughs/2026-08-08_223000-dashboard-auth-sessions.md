# Walkthrough — Dashboard Authentication Sessions per Day

## Summary

The dashboard now includes an **Authentication Sessions per Day** bar chart
showing successful RADIUS authentications (`Access-Accept`) per calendar day for
the last 14 days, sourced from the `radpostauth` table. The card header shows
the busiest day and its count.

## Purpose

Operators asked for the most authentication sessions per day so they can see the
daily login load at a glance — spotting busy days, outages (drops), or post-
outage spikes — without digging through the RADIUS tables.

## Scope

- New chart card on the dashboard: "Authentication Sessions per Day".
- `radpostauth` aggregation query (last 14 days).
- Demo seed data so the chart is visible in development.

## Technical Details

- **Data source:** the FreeRADIUS `radpostauth` table. Each row is one auth
  attempt with a `reply` of `Access-Accept` or `Access-Reject`. Rows carry
  audit/soft-delete columns (from `20260801111752_add_record_audit_columns.sql`),
  so the query filters `deleted_at IS NULL`.
- **Query** (in `dashboard.php`, run via `db_fetch_all`):
  ```sql
  SELECT DATE(authdate) AS d,
         COUNT(*) AS total,
         SUM(CASE WHEN reply LIKE "Access-Accept%" THEN 1 ELSE 0 END) AS accepted
  FROM radpostauth
  WHERE deleted_at IS NULL
    AND authdate >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
  GROUP BY DATE(authdate)
  ORDER BY d ASC
  ```
  `Access-Accept%` matches challenge-style replies too (`Access-Accept (challenge)`).
- **Series build:** the result is re-keyed by date, then a 14-day window
  (`strtotime("-N days")`) is filled so every day (including zeros) appears with
  `dd MMM` labels. The busiest day is tracked in `$authPeak`.
- **Card:** a full-width card below the Bandwidth / Subscribers-by-Plan row with
  header text "Authentication Sessions per Day" + `Peak: <date> (<count>)`, and a
  `<canvas id="chartAuth">`. Peak output is escaped with `htmlspecialchars()`.
- **JS bridge:** right before `assets/js/dashboard.js` loads:
  ```html
  <script>window.NX_AUTH_CHART = <?= json_encode($authChart) ?>;</script>
  ```
  `initCharts()` in `assets/js/dashboard.js` renders a Chart.js bar chart for the
  `Authenticated sessions` dataset (integer y-ticks, `beginAtZero`) only when
  `#chartAuth` and `window.NX_AUTH_CHART` exist — so pages without the card are
  unaffected.

## Files Modified

- Modified: `dashboard.php`, `assets/js/dashboard.js`
- Test maintenance: `tests/test_login_dashboard_20260801_091651.php`

## Database Impact

- New append-only seed migration `20260808220000_seed_demo_radpostauth.sql`
  (INSERT-only, safe). It seeds ~60 auth rows across the last ~10 days with
  `DATE_SUB(NOW(), INTERVAL n DAY)` authdates so the 14-day window stays
  populated over time. Passwords are stored as masked `'********'` placeholders.

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. Read-only aggregation; only per-day counts are exposed; no credentials or
  usernames are shown.

## Rollback Considerations

- Remove the chart card + `NX_AUTH_CHART` script from `dashboard.php`, the auth
  chart block in `dashboard.js`, and the new test assertions. The seed migration
  file may be left or removed; seed rows are harmless demo data.

## Testing Performed

- `php -l` clean on `dashboard.php` and the test file.
- `php tests/test_login_dashboard_20260801_091651.php` — 43 passed, 0 failed
  (includes chart card presence, radpostauth query, Access-Accept filter,
  `deleted_at IS NULL` filter, `NX_AUTH_CHART` bridge, seed migration checks, and
  a live aggregation query returning data).

## Compatibility Notes

- The chart is fully server-rendered data passed via a small JSON script tag; no
  API changes. Chart.js 4.4.1 was already loaded by the dashboard.
- Works with MySQL. For SQLite, `DATE(authdate)` / `DATE_SUB` / `CURDATE()`
  would need porting (`date(...)` / `date('now', '-13 days')`).

## Future Considerations

- Add an options toggle (all attempts vs. accepted only).
- Add a 30-day view.
- Pair with the subscriber Authentication Log for drill-down on peak days.
