# Walkthrough — Networks Live Map

- **Timestamp:** 2026-08-01 10:30:00 UTC
- **Change ID:** NXR-20260801-103000
- **Author/Agent:** AI assistant (opencode)

## Summary

The Networks > Live Map page (previously a placeholder) is now a functional Leaflet map that displays all NAP locations. It renders every node in the `nodes` table that has latitude/longitude coordinates as a color-coded circle marker on an OpenStreetMap base layer.

## What was done

1. Replaced the placeholder `pages/networks/live-map.php` with a real page:
   - Guards access with `auth_require_permission('networks.view')`.
   - Queries all nodes with `latitude IS NOT NULL AND longitude IS NOT NULL`, joining the parent node name.
   - Renders four summary stat tiles (NAP Locations, Active, Inactive, Nodes Mapped).
   - Adds a full-height Leaflet map container and passes the dataset to JS via `window.NX_NAPS` and an empty flag via `window.NX_LIVE_MAP_EMPTY`.
   - Loads Leaflet 1.9.4 CSS/JS from CDN (no API key required; OpenStreetMap tiles).
2. Created `assets/js/live-map.js`:
   - Initializes the Leaflet map with an OSM tile layer.
   - When there are no mapped points, centers on the Philippines default view.
   - Otherwise renders one `L.circleMarker` per NAP, colored by the node's `line_color`, with inactive nodes shown semi-transparent.
   - Each marker has a popup with name, type, parent, coverage, status badge, coordinates, and note (all user content HTML-escaped).
   - Fits the map bounds to all markers (or zooms to a single point).
3. Updated `templates/partials/sidebar.php`: added `Live Map` (map icon) under Networks immediately after `Topology Tree`, gated by `networks.view`.
4. Updated `tests/test_sidebar_categories_20260801_095435.php` so Live Map is no longer treated as a placeholder, and added `tests/test_networks_livemap_20260801_103000.php` (17 assertions).

## Verification

- `php -l pages/networks/live-map.php` — no syntax errors.
- `php -l assets/js/live-map.js` — no syntax errors.
- `tests/test_networks_livemap_20260801_103000.php` — 17 passed, 0 failed.
- `tests/test_sidebar_categories_20260801_095435.php` — 108 passed, 0 failed.

## Notes

- Markers are colored by `line_color`; inactive nodes are rendered at 40% fill opacity.
- No DB schema or migration changes were required; the feature reads existing `nodes` lat/lng data.
- Leaflet tiles require internet access to render; the page degrades to a blank map + empty-state default view otherwise.
