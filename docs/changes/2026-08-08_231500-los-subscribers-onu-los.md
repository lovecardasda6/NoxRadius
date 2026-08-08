# Change — LOS Subscribers: Onu Los Detection, Sidebar Badge, and NAP Map

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-231500
- **Type:** Feature (Networks / CRM)
- **References:** NXR-20260808-230000 (OLT ONU alerts), NXR-20260801-103000 (Live Map)

## Summary

The **LOS Subscribers** page (`pages/networks/los-subscribers.php`) now lists
**every subscriber whose ONU is currently offline caused by Onu LOS** — not just
rows whose normalized state is exactly `offline_los`. The detection also matches
offline ONUs whose `last_deregist_reason` indicates LOS (e.g. `Onu Los`). Two
additions help the operator spot wide-area outages:

1. A **red count badge** next to the "LOS Subscribers" menu in the sidebar.
2. A **Leaflet map (LOS Map by NAP)** showing NAP (Network Access Point)
   locations, their coverage areas, and every LOS subscriber's location —
   including a per-NAP "Wide Area" indicator when a NAP has 2+ LOS subscribers.

## Files Created

- `assets/js/los-map.js` — Leaflet map renderer for the LOS page.
- `tests/test_los_subscribers_map_20260808233000.php` — feature test.
- `docs/feature/changelog/networks/change_log_20260808_231500.md`
- `docs/walkthroughs/2026-08-08_231500-los-subscribers-onu-los.md`

## Files Modified

- `pages/networks/los-subscribers.php` — broadened detection query (offline
  states + LOS deregist reason), joined `nodes` for NAP context, added `Reason`
  column, built `$losMapPoints` / `$napLosSummary` / `$losNaps`, and rendered the
  NAP impact card + Leaflet map card.
- `templates/partials/sidebar.php` — computes the live LOS subscriber count and
  renders a `nav-item-badge` next to the LOS Subscribers menu item.
- `assets/css/dashboard.css` — `.sidebar .nav-link .nav-item-badge` style.

## Migrations Added

- None (code + runtime status only; `onu_link_status` is refreshed by the poller).

## Config Changes

- None.

## Dependencies Changed

- The LOS page now loads Leaflet 1.9.4 (already used by Live Map pages).

## Breaking Changes

- None.

## Security Implications

- The page stays behind `auth_require_permission('networks.view')`; the sidebar
  badge is only computed/rendered for users with `networks.view`. All output is
  escaped with `htmlspecialchars()`.

## Rollback Requirements

- Revert the sidebar badge (remove the count query + badge markup), remove the
  map card + `los-map.js`, and restore the `state = "offline_los"` WHERE clause.

## Verification

- `php -l` clean on modified PHP files.
- `php tests/test_los_subscribers_map_20260808233000.php` — 30 passed, 0 failed
  (source wiring for page/map JS/sidebar/CSS; transactional data semantics:
  `offline_los` detected, `offline_unknown` + `Onu Los` reason detected, `online`
  with past `Onu Los` reason excluded, `offline_unknown` without reason excluded;
  sidebar badge count matches).
- Regressions: sidebar 90/90, OLT 74/74, link-status tests 16/16 and 10/10.

## Follow-ups

- None.

## Change Log

See `docs/feature/changelog/networks/change_log_20260808_231500.md`.
