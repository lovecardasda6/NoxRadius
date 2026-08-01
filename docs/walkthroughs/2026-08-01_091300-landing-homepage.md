# Technical Walkthrough: Landing/Showcase Homepage

**Timestamp:** 2026-08-01 09:13:00 UTC
**Module:** Homepage / Showcase

## Summary

Public landing page for NoxRadius showcasing the project: hero, stats, overview, features, architecture flow, tech stack, CTA, and footer. Tile UI with zero border radius and dark/light toggle.

## Purpose

Provide a professional first impression and describe the FreeRadius + Mikrotik + OLT centralized management system before visitors log in.

## Scope

- `index.php` (root) — landing layout and demo content
- `assets/css/style.css` — landing styles (hero, terminal, feature tiles, arch flow, stack badges, footer)
- `assets/js/main.js` — theme toggle, scroll-spy, auto-close mobile nav

## Technical Details

### Tile UI (zero radius)
- `*` selector forces `border-radius: var(--nx-radius) !important` (0px)
- Applies to cards, buttons, badges, terminal, feature tiles, stack badges

### Layout sections
1. **Navbar** — sticky, brand, section links, theme toggle, Login button; collapse-to-hamburger on mobile
2. **Hero** — badge, headline with accent, lead text, CTA buttons, mock terminal showing sample network commands/output
3. **Stat strip** — 4 KPI numbers (subscribers, RADIUS uptime, OLTs, Mikrotik routers)
4. **Overview** — project description + check list, plus a project-structure table
5. **Features** — 6 feature tiles (RADIUS AAA, Mikrotik integration, OLT/GPON monitoring, subscriber mgmt, ticketing, reports)
6. **Architecture** — 4-step flow (ONU/ONT → OLT → Mikrotik BRAS → FreeRadius) with arrows on desktop, vertical on mobile
7. **Tech stack** — badge chips (PHP 8, MySQL/SQLite, FreeRadius, RouterOS API, OLT/GPON, Bootstrap 5, DataTables, Chart.js)
8. **CTA band** — Login + Read the Docs buttons
9. **Footer** — brand blurb, platform/resource link columns, copyright

### Behavior (main.js)
- Theme: `data-theme-toggle` buttons set `data-bs-theme` on `<html>`, persist `nx-theme` in localStorage, fall back to `prefers-color-scheme`; icon swaps sun/moon
- Scroll-spy: highlights active nav link by section offset
- Auto-closes Bootstrap collapse nav on link click (mobile)

### Data
- All content from PHP arrays (`$features`, `$stats`, `$architecture`, `$stack`, `$footerLinks`) rendered with `htmlspecialchars()`

## Files Modified

- Created: `tests/test_landing_homepage_20260801_091300.php`
- Rewritten: `index.php`, `assets/css/style.css`, `assets/js/main.js`

## Database Impact

None. No schema changes, no migrations.

## API Impact

None. No AJAX endpoints introduced.

## Infrastructure Impact

- CDN assets only (Bootstrap 5.3.3, Bootstrap Icons, Google Fonts Inter). No local vendor files.
- Prior dashboard markup removed from `index.php`; dashboard test/docs retained as immutable history.

## Risks

- CDN outage would break styling; offline environments need local vendor copies
- Landing is public (no auth) by design; it exposes no sensitive data, only project marketing content
- Scroll-spy depends on section layout; anchor offsets may need tuning on future layout changes

## Rollback Considerations

Restore prior dashboard `index.php`, `style.css`, `main.js` from version history. No DB or migration history touched. Dashboard implementation remains documented in earlier timestamped docs.

## Testing Performed

- `php -l index.php` — no syntax errors
- `tests/test_landing_homepage_20260801_091300.php` — 34 assertions, all passing (sections present, zero-radius, no leftover dashboard widgets, XSS escaping, theme + nav wiring)

## Compatibility Notes

- Bootstrap 5.3, Bootstrap Icons 1.11, Google Fonts Inter
- Responsive: stat strip and arch flow stack below 992px; mobile hamburger nav

## Future Considerations

- Extract navbar/footer into `templates/partials/` for reuse
- Add actual login flow (login.php currently placeholder)
- Wire stats to live network data via `db_helper.php` when back end is ready
- Consider local vendoring of CDN assets
