# Prompt: Live-Map Fiber Cable Lines (add + move/bend + reposition ends)

**Timestamp:** 2026-12-15 00:43:15 (UTC+8)
**Module:** Networks / Live Map
**Change ID:** NXR-20261215-004315

## Conversation summary

### 1. Database-change audit (read-only)

The user asked whether there were any database changes. Findings reported:

- Working tree clean on `main` @ `bc29979`, up to date with `origin/main`; no
  uncommitted changes and no edited old migrations.
- Latest commit `bc29979` (2026-12-09) added one migration,
  `20261209123816_create_node_reports_tables.sql` (`node_reports` +
  `node_report_attachments`, non-destructive).
- Local MySQL DB (`noxradius` @ 127.0.0.1): 125 migration files on disk vs
  122 rows in `migrations`; last applied
  `20260824090000_create_subscriber_portal_tables.sql` (2026-08-24).
- Three pending migrations, including the destructive data-sanitization seed
  (`20261129144700_...`, deletes operational tables) — with an explicit
  warning not to run `php migration.php` blindly. This finding shaped the
  targeted migration apply used later in the session.

### 2. Fiber cable drawing feature

The user asked for a cable/line on the Networks live map with core-count
input, cable/core color, and the ability to move/bend the line. After
clarifying questions (both colors; free route with node snap; free core
number), the feature was implemented on the existing `cables` table:

- New migration for `line_color`, `route_json`, `core_colors_json`.
- `ajax/networks/cable_save.php` / `cable_delete.php` (CSRF,
  `networks.manage`, audit-logged, soft delete).
- Live-map toolbar, draw/edit bars, details modal with per-core color inputs
  and standard fiber-color palette.
- Leaflet interactions: click-to-add bend points, draggable points, midpoint
  bend insertion, drag-line-to-move-whole-cable, endpoint node snapping,
  midpoint core-count label, popup with length/endpoint/core-color dots.
- PHP regression test created and run: **56 passed, 0 failed**.
- CLI endpoint test: create → invalid-input rejection → bend/update → soft
  delete, all passed; test cable removed afterwards.
- Browser verification on `noxradius.test` (user signed in; credential
  redacted in the raw record): drew 3 points, snapped From-node, entered
  12 cores + standard per-core colors, saved, opened popup (141 m),
  midpoint-drag bend saved as a 4-point route, UI delete succeeded. Test
  cables were cleaned up; a user-created cable (`MainLine1`) appeared during
  testing and was left untouched.

### 3. Reposition ends/points follow-up

The user asked for a feature to reposition cable ends/points. Browser testing
showed the original Leaflet SVG vertex dragging was unreliable (Leaflet
drag errors; the end point did not move reliably), so dragging was rebuilt:

- All point/end dragging now uses one manual container-drag helper
  (`manualDragLatLng`) — the same proven mechanism already used for midpoint
  bends and whole-line moves.
- **Direct end dragging on the idle map:** white/red ring handles at both
  cable ends (managers only); drag to reposition, release saves immediately,
  snaps within 30 m of a node; double-click opens Edit Route.
- **Edit Route:** dark, larger start/end handles above node icons, live
  node snapping while dragging, and a live endpoint badge in the edit bar
  (e.g. `Start: POST1 / End: POST4`).
- Shared `saveCableRoute()` helper for Edit Route saves and direct end drags;
  updated regression test: **63 passed, 0 failed**.
- Browser-verified both flows (idle end drag saved + snapped to a node;
  Edit Route end drag updated the badge and saved). Test cable removed;
  `MainLine1` route verified unchanged.

### 4. Session documentation

The user asked to save the session for future documentation. This set of
append-only records was created at their explicit request (Documentation
Hold, guidelines Section 19, lifted for this session record):

- `docs/prompts/raw/2026-12-15_004315-live-map-fiber-cable-lines.md`
- `docs/prompts/2026-12-15_004315-live-map-fiber-cable-lines.md` (this file)
- `docs/walkthroughs/2026-12-15_004315-live-map-fiber-cable-lines.md`
- `docs/changes/2026-12-15_004315-live-map-fiber-cable-lines.md`
- `docs/history/2026-12-15_004315-live-map-fiber-cable-lines.md`
- `docs/feature/changelog/networks/change_log_20261215_004315.md`

## Design decisions recorded

- Reuse `cables.fiber_count` as the number of cores instead of a new table.
- `route_json` = ordered `[lat, lng]` bend/move points (same convention as
  `drop_cables.route_json`); endpoints within 30 m of a node snap to it and
  are stored in `from_node_id` / `to_node_id`.
- Per-core colors are optional; blank entries and short lists are padded
  with the cable color server-side; stored as a JSON array.
- The `cables` table is absent in migration-built databases (no migration
  ever created it), so the new migration creates it when missing and adds
  columns conditionally when present.
- Only the new migration was applied to the local DB (single-file apply +
  `migrations` record); the three older pending migrations were deliberately
  left pending.
