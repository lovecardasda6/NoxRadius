# Walkthrough — LOS Subscribers: Onu Los Detection, Sidebar Badge, and NAP Map

## Summary

The LOS Subscribers page now shows every subscriber whose ONU is currently
**offline caused by Onu Los**, with a **red count badge** in the sidebar and a
**Leaflet map** that plots NAP locations and LOS subscribers so the operator can
instantly see whether an outage is wide-area.

## Purpose

The operator asked two things:

1. "In the CRM Category there is a LOS Subscribers menu, fetch all the Offline
   caused by Onu Los in there." — The previous query only matched the normalized
   state `offline_los`, so it missed offline ONUs whose vendor deregist reason
   is `Onu Los`.
2. Add a count badge next to the menu, and a map with NAPs so the operator can
   determine if an outage is **wide-area Onu Los** for easy fixing and
   traceability.

## Scope

- Broader LOS detection (state-based OR deregist-reason-based).
- Sidebar LOS count badge.
- NAP + LOS subscriber map with per-NAP wide-area indicator.
- New `Reason` column in the LOS table.

## Technical Details

### Detection query

Shared semantics between the page table and the sidebar badge. A subscriber
counts when its ONU is **offline** (`offline_los`, `offline_po`, or
`offline_unknown`) **and** the cause is LOS:

```sql
WHERE ol.state IN ("offline_los", "offline_po", "offline_unknown")
  AND (ol.state = "offline_los"
       OR LOWER(COALESCE(ol.last_deregist_reason, "")) LIKE "%los%")
```

Rationale:
- `online` ONUs with a *past* `Onu Los` deregist reason are excluded (they
  recovered).
- `offline_unknown` rows without any deregist reason are excluded (cause
  unknown, cannot be confirmed as LOS).
- The state check catches LOS ONUs even when the OLT did not record a reason.

### Sidebar badge (`templates/partials/sidebar.php`)

- Runs one `COUNT(DISTINCT s.id)` query (guarded by `networks.view`) using the
  shared detection conditions, joined through `subscriber_onu` and `subscribers`.
- Renders `<span class="nav-item-badge">N</span>` inside the LOS Subscribers
  `nav-link` (only when the count is > 0).
- Styled by `.sidebar .nav-link .nav-item-badge` in `assets/css/dashboard.css`
  (right-aligned red pill).

### Page data (`pages/networks/los-subscribers.php`)

- The main query now also joins `nodes n ON n.id = s.node_id` and selects the
  subscriber's own coordinates plus the NAP's name/coordinates/coverage/color.
- `$losMapPoints` — one entry per LOS subscriber that has usable coordinates
  (subscriber lat/lng, falling back to its NAP's coords).
- `$napLosSummary` — LOS subscriber counts grouped by NAP, sorted descending;
  NAPs with `count >= 2` are flagged **Wide Area**.
- `$losNaps` — all NAPs that have coordinates (same data as the Live Map page).

### Map (`assets/js/los-map.js`)

- Initializes a Leaflet map in `#losMap` (OpenStreetMap tiles).
- Draws each NAP as a blue circle marker with a coverage circle and a popup that
  includes the current LOS count for that NAP (and a "Possible wide-area outage"
  warning when `count >= 2`).
- Draws each LOS subscriber as a red circle marker (dashed red line to its NAP
  when linked) with a popup: subscriber, NAP, zone, OLT, PON/ONU, serial,
  reason, and a link to the subscriber view page.
- Data bridges: `window.NX_LOS_NAPS`, `window.NX_LOS_POINTS`,
  `window.NX_LOS_SUMMARY` before `los-map.js` loads.
- `fitBounds` centers on all plotted points (falls back to a default view).

### Table

- New `Reason` column shows a "Onu Los" badge (from state or deregist reason).

## Files Modified

- Modified: `pages/networks/los-subscribers.php`,
  `templates/partials/sidebar.php`, `assets/css/dashboard.css`.
- New: `assets/js/los-map.js`,
  `tests/test_los_subscribers_map_20260808233000.php`.

## Database Impact

- None (no schema change; `onu_link_status` is a status snapshot refreshed by
  the OLT poller). A demo ONU row was updated to `offline_los` / `Onu Los` in
  the development database so the feature is visible immediately.

## API Impact

- None.

## Infrastructure Impact

- None (Leaflet is loaded from CDN, already used elsewhere).

## Risks

- Low. The detection query is read-only; the map renders server-side data via a
  small JSON bridge. If a subscriber has neither coordinates nor a linked NAP,
  it is simply omitted from the map (still listed in the table).
- The sidebar badge adds one COUNT query per page render for users with
  `networks.view`; acceptable for this app's scale.

## Rollback Considerations

- Remove the badge markup/query from the sidebar, the map card + `los-map.js`
  include from the LOS page, and restore the original WHERE clause.

## Testing Performed

- `php -l` clean on `pages/networks/los-subscribers.php` and
  `templates/partials/sidebar.php`.
- `php tests/test_los_subscribers_map_20260808233000.php` — **30 passed,
  0 failed**: page guard + detection SQL + NAP join + map container/Leaflet +
  data bridges + Reason column + wide-area markup; `los-map.js` (Leaflet init,
  coverage circles, LOS markers, polylines, wide-area flag); sidebar badge
  markup/style; transactional data semantics (offline_los → detected,
  offline_unknown + `Onu Los` → detected, online + past `Onu Los` → excluded,
  offline_unknown no reason → excluded); sidebar badge count matches the DB.
- Regression: sidebar 90/90, OLT 74/74, link-status time-fields 16/16, rx-power
  10/10.

## Compatibility Notes

- MySQL/SQLite portable: `IN`, `LOWER`, `COALESCE`, and `LIKE '%los%'` are
  standard SQL.
- Leaflet 1.9.4 matches the existing Live Map pages.

## Future Considerations

- Assign subscribers to NAPs (`node_id`) to populate the wide-area summary and
  map polylines automatically (currently depends on subscriber NAP assignments).
- Auto-refresh the map via the OLT poller (poll, then reload data) instead of a
  manual Refresh.
- Color NAP markers by LOS ratio for at-a-glance hotspots.
