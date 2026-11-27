# Dashboard Screenshot With Menu Open — Condensed Change Log

Timestamp: `2026-11-27_083919`
Change ID: `WEB-SCREENSHOT-MENU-20261127-083919`

## Summary

Added full dashboard screenshots with the sidebar navigation menu expanded.

## Assets

```text
docs/screenshots/2026-11-27_083919_web-dashboard-menu-open.png        (1653 × 1254, viewport)
docs/screenshots/2026-11-27_083919_web-dashboard-menu-open-full.png   (1653 × 2065, full page)
```

## What is shown

- Expanded sidebar groups: Main, Masterfile, CRM, Finance, Networks, Ticket, and System
- Full dashboard KPI cards and charts
- Active RADIUS sessions table with numbered rows and pagination
- Recent alerts panel

## Files created

- `docs/screenshots/2026-11-27_083919_web-dashboard-menu-open.png`
- `docs/screenshots/2026-11-27_083919_web-dashboard-menu-open-full.png`
- `docs/prompts/raw/2026-11-27_083919_web-screenshot-menu.md`
- `docs/prompts/2026-11-27_083919_web-screenshot-menu.md`
- `docs/walkthroughs/2026-11-27_083919_web-screenshot-menu.md`
- `docs/changes/2026-11-27_083919_web-screenshot-menu.md`
- `docs/feature/changelog/web-screenshot-menu/change_log_2026-11-27_083919.md`
- `docs/history/2026-11-27_083919_web-screenshot-menu.md`

## Database and API impact

None. No database, migration, endpoint, or application code was changed.

## Verification

- PNG files opened successfully with Pillow.
- Viewport dimensions: 1653 × 1254.
- Full-page dimensions: 1653 × 2065.
- Non-blank content verified by distinct-color counts: 7,600 and 9,330 colors.

## Publication note

The dashboard still renders hardcoded sample subscriber names and KPIs from front-end demo data. The recent database cleanup did not remove those values. Review before publishing.

## Rollback

Remove the two PNGs and the append-only documentation records created for this change.
