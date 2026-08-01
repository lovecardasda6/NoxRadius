# Change: Landing/Showcase Homepage (index.php)

**Timestamp:** 2026-08-01 09:13:00 UTC
**Module:** Homepage / Showcase
**Author/Agent:** AI assistant (opencode)

## Summary

Rebuilt `index.php` as a public showcase/landing homepage describing the NoxRadius project (FreeRadius + Mikrotik + OLT Centralized Management). Replaces the earlier dashboard design. Keeps the tile UI (zero border radius) and dark/light theme toggle.

## What Changed

- `index.php` rewritten: navbar, hero, stats strip, overview, feature tiles, architecture flow, tech stack, CTA, footer
- `assets/css/style.css` rewritten for landing layout (hero, feature tiles, arch flow, stack badges, footer)
- `assets/js/main.js` rewritten: theme toggle, scroll-spy nav highlighting, auto-close mobile nav
- Prior dashboard version superseded; dashboard docs remain as immutable history
- Demo/static content driven by PHP arrays for easy maintenance

## Files

- `index.php`
- `assets/css/style.css`
- `assets/js/main.js`
- `tests/test_landing_homepage_20260801_091300.php`
- Documentation files under `docs/`

## Tests

`tests/test_landing_homepage_20260801_091300.php` — 34 checks, all passing. Verifies sections, tile-UI (zero radius), no leftover dashboard widgets, XSS escaping, and theme/nav wiring.
