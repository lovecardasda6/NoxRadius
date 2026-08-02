# Walkthrough — Live Map Blue Markers + Parent Lines

- **Timestamp:** 2026-08-01 10:58:24 UTC
- **Change ID:** NXR-20260801-105824
- **Author/Agent:** AI assistant (opencode)

## Summary

Updated the Networks Live Map rendering so that all node markers are colored blue regardless of the node's configured line color, and so a line is drawn from each node to its parent node when a parent exists, colored with the node's own `line_color`.

## What was done

1. **`pages/networks/live-map.php`**:
   - The node query now also selects the parent's coordinates via `p.latitude AS parent_latitude` and `p.longitude AS parent_longitude` so the client can draw lines to parents without extra requests.
2. **`assets/js/live-map.js`**:
   - Marker fill color is now hard-coded to `#2563eb` (blue) for all nodes; inactive nodes still render at reduced opacity.
   - When a node has a `parent_name` and the parent has valid coordinates, a `L.polyline` is drawn between the node and its parent using `lineColor` (the node's `line_color`), with opacity reduced for inactive nodes.
   - Parent coordinates are added to the map bounds so the map fits both nodes and their connection lines.
   - Coverage circles still use `line_color` as before.

## Verification

- `php -l` clean on `live-map.php` and `live-map.js`.
- `tests/test_networks_livemap_20260801_103000.php` — 23 passed, 0 failed.

## Notes

- Lines are only drawn when the parent record exists and has coordinates; otherwise the node renders without a line.
- No DB schema changes were required.
