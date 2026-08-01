# Change: Homepage Dashboard (index.php)

**Timestamp:** 2026-08-01 09:06:45 UTC
**Module:** Dashboard / Homepage
**Author/Agent:** AI assistant (opencode)

## Summary

Created the public homepage dashboard for NoxRadius — a centralized management system for FreeRadius (RADIUS), Mikrotik routers, and OLT (GPON) devices. The page uses a sharp-cornered "tile UI" design (zero border radius) with light/dark theme toggle.

## What Changed

- New `index.php` homepage at project root
- New `assets/css/style.css` tile-UI stylesheet with CSS variable theming
- New `assets/js/main.js` front-end behavior (theme toggle, sidebar, charts, DataTable)
- Homepage is public (no auth guard) per user decision
- Demo/mock data used for stats, sessions, and alerts; structured for later DB swap

## Files

- `index.php`
- `assets/css/style.css`
- `assets/js/main.js`
- `tests/test_homepage_20260801_090645.php`
- `assets/vendor/VENDORS.md` (CDN dependency notes)
- Documentation files under `docs/`

## Tests

`tests/test_homepage_20260801_090645.php` — 26 checks, all passing. Verifies structure, tile-UI (zero radius), incrementing `#` column, XSS escaping, theme toggle, and chart/table wiring.
