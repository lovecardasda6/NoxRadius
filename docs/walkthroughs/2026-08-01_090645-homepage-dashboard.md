# Technical Walkthrough: Homepage Dashboard

**Timestamp:** 2026-08-01 09:06:45 UTC
**Module:** Dashboard / Homepage

## Summary

Public dashboard homepage for NoxRadius showing network KPIs, bandwidth charts, active RADIUS sessions, and recent alerts. Sharp-cornered tile UI with dark/light toggle.

## Purpose

Provide a single at-a-glance operational view for the FreeRadius / Mikrotik / OLT management system before module pages are built.

## Scope

- `index.php` (root) — page layout and demo data
- `assets/css/style.css` — theming via CSS custom properties, `--nx-radius: 0px` for tile UI
- `assets/js/main.js` — theme toggle, sidebar toggle, live clock, Chart.js charts, DataTable init

## Technical Details

### Tile UI (zero radius)
- `*` selector forces `border-radius: var(--nx-radius) !important` (0px)
- Also overrides Bootstrap component radii (`.btn`, `.card`, `.form-control`, `.modal`, `.badge`, `.dropdown-menu`, DataTables pagination)

### Theming
- `<html data-bs-theme="light|dark">`; Bootstrap 5.3 dark mode
- CSS variables swap `--nx-body-bg`, `--nx-card-bg`, `--nx-border`, `--nx-text`, `--nx-muted`
- Theme persisted in `localStorage` under `nx-theme`; falls back to `prefers-color-scheme`

### Charts (Chart.js 4)
- `chartBandwidth` — line/area, Download vs Upload over 24h (demo data)
- `chartPlans` — doughnut, subscribers by plan (demo data)

### DataTable (DataTables 1.13.8)
- `#onlineTable` — active RADIUS sessions
- First column `#` renumbered on every draw via `drawCallback` using `api.page.info().start + i + 1` (global position across pages, per Section 13 convention)
- Ordering disabled on `#` and Status columns

### Data
- All displayed data is demo/placeholder structured as PHP arrays (`$stats`, `$onlineSessions`, `$alerts`, `$nav`) so real DB queries via `db_helper.php` can replace them later

## Files Modified

- Created: `index.php`, `assets/css/style.css`, `assets/js/main.js`, `tests/test_homepage_20260801_090645.php`
- Updated: `assets/vendor/VENDORS.md`

## Database Impact

None. No schema changes, no migrations. Demo data only; DB wiring deferred.

## API Impact

None. No AJAX endpoints introduced.

## Infrastructure Impact

- Uses CDN assets (Bootstrap, Bootstrap Icons, jQuery, DataTables, Chart.js, Google Fonts) — requires internet connection at page load. No local vendor files added.

## Risks

- CDN outage would break styling/behavior; offline environments need local vendor copies
- Public page exposes operational KPIs without authentication (user's explicit choice — revisit when login exists)
- Demo data is static until DB integration

## Rollback Considerations

Deleting the four new files (plus docs) restores prior state. No DB or migration history touched.

## Testing Performed

- `php -l index.php` — no syntax errors
- `tests/test_homepage_20260801_090645.php` — 26 assertions, all passing (structure, zero-radius, `#` column renumbering, XSS escaping, theme assets)

## Compatibility Notes

- Bootstrap 5.3, jQuery 3.7, DataTables 1.13, Chart.js 4.4
- Responsive: sidebar collapses to off-canvas below 992px

## Future Considerations

- Wire stats/sessions/alerts to real DB via `db_helper.php` + `DatabaseFactory`
- Add auth guard to dashboard when login module is built
- Move repeated layout (sidebar/topbar) into `templates/layouts/` partials
- Consider local vendoring of CDN assets for offline deployments
