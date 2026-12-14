# Technical walkthrough — 2026-12-15_004315 — Live-map fiber cable lines with movable/bendable routes and repositionable ends

## Summary

Added drawable fiber cable lines to `pages/networks/live-map.php`. Managers
can draw a cable by clicking bend points, set its core count (free number,
1–999), main cable color, and optional per-core colors, then move/bend the
route by dragging points, midpoint dots, or the line itself. A follow-up in
the same session added direct repositioning of cable **ends**: draggable end
handles on the idle map (drag = save, snap-to-node within 30 m), distinct
dark end handles plus a live endpoint badge in Edit Route mode, and a shared
manual-drag implementation replacing Leaflet's unreliable SVG vertex drag.

## Purpose

Network plant (fiber routes between posts/nodes) existed only as unused
`cables`/`spans` schema with no map drawing. The user wanted to draw the
actual cable path on the live map, record cores and colors, and adjust the
route/ends by dragging.

## Scope

- Page: `pages/networks/live-map.php` — loads cable lines server-side into
  `window.NX_MAP_CABLES`, cable toolbar/draw/edit bars, details modal,
  end-handle styles, SweetAlert2 for manager toasts/confirms.
- JS: `assets/js/live-map.js` — cable rendering (polyline + midpoint
  `"<n>C"` label + manager end handles), drawing mode, Edit Route mode,
  details modal + per-core color builder, save/delete calls.
- API: new `ajax/networks/cable_save.php`, `ajax/networks/cable_delete.php`.
- DB: new migration `20261215002818_alter_cables_add_color_route_and_core_colors.sql`.
- Tests: `tests/test_live_map_fiber_cable_20261215_003201.php`.

Out of scope: cable inventory pages, span/pole linking, splice/core-usage
assignment, cable filtering by zone/type.

## Technical details

### Data model (existing `cables` table reused)

- `fiber_count` — number of cores (free input, validated 1–999 server-side).
- `line_color VARCHAR(9)` — main cable color (`#RRGGBB`), new column.
- `route_json TEXT` — ordered `[[lat, lng], ...]` route/bend points, new
  column (same convention as `drop_cables.route_json`).
- `core_colors_json TEXT` — optional JSON array of per-core `#RRGGBB` colors,
  new column. Blank/short lists are padded with the cable color; length is
  capped/padded to the core count server-side.
- `from_node_id` / `to_node_id` — set when the first/last point is within
  30 m of a node (snapped exactly onto it); otherwise `NULL` (free route).
- `code` — cable name/code (unique when set; auto-generated `FC-<id>-<n>C`
  when blank), `status` active/inactive, standard audit/soft-delete columns.

### Migration incident and resolution (important history)

The first draft of the migration was a plain `ALTER TABLE cables ...`, which
failed on the local DB: **the `cables` table does not exist there** (error
1146, nothing applied or recorded). Investigation showed no migration ever
created `cables`/`spans`/`poles` — they exist only in schema.sql-based
databases, while this local DB was migration-built (71 tables; the whole
plant/cable family absent). An empty `setup.php` confirms there is no
schema.sql bootstrap either.

The same-named, never-applied draft migration file was corrected before any
apply/commit to a dual-mode migration:

1. `CREATE TABLE IF NOT EXISTS cables (...)` with the full current definition
   including the new columns (so migration-built DBs gain the table), and
2. conditional `ALTER TABLE ... ADD COLUMN` checks via `information_schema`
   for databases that already have an older `cables` table.

Applied to the local DB in both modes (verified: first run creates, second
run is a no-op) and recorded in `migrations`. Only this one file was applied
(single-file apply), because `php migration.php` would also have applied the
three older pending migrations — including the destructive sanitize/seed
migration — which remain pending by design decision.

### API endpoints

`ajax/networks/cable_save.php` (`networks.manage` + CSRF, `trim_inputs`):

- Validates core count 1–999, `#RRGGBB` cable color, 2–500 route points with
  lat/lng ranges, optional per-core colors (each hex, padded to core count),
  From/To nodes exist and differ, name/code uniqueness (50-char max).
- Insert/update with `audit_add_columns`/`audit_update_columns`,
  `audit_log('cables', ...)`, returns normalized cable fields for instant
  re-render.

`ajax/networks/cable_delete.php` — soft delete via `soft_delete('cables')`
plus audit log.

### Map interactions

- **Draw:** Add Fiber Cable → click map adds bend points (dashed preview,
  draggable draft points, node snap for endpoints); Undo Point, double-click
  point to remove, Esc cancels; Done opens the details modal.
- **Details modal:** name/code, free core-count number (rebuilds one color
  input per core, scrollable), cable color picker + hex sync, per-core
  colors with **Standard fiber colors** (12-color TIA-style palette, cycled)
  and **Use cable color for all cores** / **Clear per-core colors**, endpoint
  readout, notes, active switch.
- **Render:** colored polyline (weight 5), midpoint `"<n>C"` label marker,
  hover tooltip, popup with cores/color swatch/length/endpoints/per-core
  dots (first 48 + "+N more"). For managers, two end handles (see below).
- **Edit Route:** dragging points bends/moves them; white midpoint dots
  insert a bend at that segment; dragging the line body moves the whole
  cable; double-click removes a point (minimum 2 kept); Save Position /
  Cancel / Esc.
- **Repositioning ends (follow-up):** dragging originally relied on
  Leaflet's SVG `draggable` for circle markers. Browser testing showed
  errors (`Cannot read properties of undefined (reading 'baseVal')` in
  leaflet.js) and the end point did not move reliably. All point/end
  dragging now uses one manual helper, `manualDragLatLng` (container
  mousemove + container/document mouseup), already proven for midpoint and
  whole-line drags:
  - Idle map: white ring end handles (divIcon markers above node icons,
    `zIndexOffset` 600) — drag to reposition, release saves immediately via
    the shared `saveCableRoute()`; unchanged position = no save; failure
    restores the original rendering. Double-click opens Edit Route.
  - Edit Route: start/end points are larger dark handles
    (`.fiber-cable-end-marker.is-edit`), bend points stay cable-colored;
    endpoints snap live to a node within 30 m; the edit bar badge
    (`#cableEditEndpointInfo`) shows `Start: <node|free point> / End: ...`
    and updates during drags.
  - Draft drawing points use the same manual drag and tooltips
    (start/end vs bend).
- Node-add and cable modes are mutually exclusive (starting one cancels the
  other; map clicks are guarded).

## Files modified

- `pages/networks/live-map.php`
- `assets/js/live-map.js`

## Files created

- `database/migrations/20261215002818_alter_cables_add_color_route_and_core_colors.sql`
- `ajax/networks/cable_save.php`
- `ajax/networks/cable_delete.php`
- `tests/test_live_map_fiber_cable_20261215_003201.php`
- This documentation set (prompt, raw prompt, walkthrough, change record,
  history, feature changelog)

## Database impact

- New migration (additive, non-destructive): creates `cables` when missing
  (full definition incl. FKs to `nodes`) or conditionally adds `line_color`,
  `route_json`, `core_colors_json`.
- Applied to the local dev DB only (single-file apply + `migrations` row);
  verified idempotent on re-run.
- No other schema/data changes. Test cables created during verification were
  removed (soft-deleted through the UI/endpoints, then test rows hard-deleted
  from the dev DB; append-only `audit_logs` entries for those tests remain).
- Pre-existing pending migrations were **not** applied: audit enum extension
  (safe), `node_reports` tables (safe), and the destructive
  sanitize/demo-seed migration. See Risks.

## API impact

- Two new POST endpoints under `ajax/networks/` (above). No existing endpoint
  changed. Page requires `networks.view` (unchanged); all cable mutations
  require `networks.manage` + CSRF. Read-only users see cables/labels/popups
  without edit controls.

## Infrastructure impact

None. No new dependencies (Leaflet 1.9.4, Bootstrap, jQuery already loaded;
SweetAlert2 CDN added to this page only, following other Networks pages).
`live-map.js` remains cache-busted by `filemtime`.

## Risks

- **Do not run `php migration.php` blindly on this DB:** it would apply the
  pending destructive sanitize migration (deletes operational data and
  reseeds demo data) along with the two safe pending ones. Apply migrations
  selectively or back up first and get explicit approval.
- **Migration-chain gap (pre-existing):** `cables`, `spans`, `poles`,
  `cable_spans`, `drop_cables` etc. have no creating migrations; this feature
  worked around it for `cables` only. Fresh migration-built installs still
  lack the rest of the plant family.
- Endpoint snap radius (30 m) in dense node areas can attach an end to a
  nearby node unexpectedly; the popup/badge always names the snapped node.
- Per-core color inputs for very large core counts (up to 999) render in a
  scrollable box; standard-colors fill keeps this practical.
- Manual drag listens on the map container; releasing the pointer far
  outside the window relies on the document-level mouseup fallback.

## Rollback considerations

- Code: revert `pages/networks/live-map.php` and `assets/js/live-map.js`
  changes; delete the two new endpoints and the test. No other code depends
  on them.
- Database: the migration is additive (`cables` table/columns) and can safely
  remain unused. Dropping the columns/table would be a destructive operation
  requiring a NEW migration and explicit approval — do not edit the applied
  migration file.
- Local DB note: the migration is recorded as applied locally; other
  environments apply it via their normal migration process.

## Testing performed

```powershell
php -l pages\networks\live-map.php
php -l ajax\networks\cable_save.php
php -l ajax\networks\cable_delete.php
node --check assets\js\live-map.js
php tests\test_live_map_fiber_cable_20261215_003201.php
```

- PHP regression test: **63 passed, 0 failed** (56 at first implementation,
  +7 for the end-repositioning follow-up), including a rolled-back DB
  round-trip storing cores/color/route/core-colors.
- CLI endpoint subprocess test (real endpoints, admin session):
  create with per-core padding (2 colors for 3 cores → padded with cable
  color), zero-core rejection, bent-route update + recolor, soft delete —
  all passed; test row cleaned up.
- CLI page-render check: page renders with `NX_MAP_CABLES`, toolbar, modals.
- Browser verification on `https://noxradius.test/pages/networks/live-map.php`
  (admin session provided by the user in-browser):
  - Drew a 3-point cable (start snapped to node POST5), entered 12 cores,
    standard per-core colors assigned (12 inputs), saved; popup showed
    12C, color, 141 m length, endpoint, core dots; midpoint label rendered.
  - Midpoint drag inserted a bend; Save Position persisted a 4-point route.
  - UI delete (SweetAlert confirm) soft-deleted the cable.
  - Original Leaflet vertex dragging failed the end-drag check (Leaflet
    `baseVal` errors, point unmoved) — this motivated the manual-drag
    refactor.
  - After the refactor: idle end-handle drag saved and snapped the end
    exactly onto a node (To-node recorded); Edit Route dark end-handle drag
    updated the endpoint badge live and saved onto the snapped node.
  - A user-created cable `MainLine1` present during testing was verified
    byte-identical afterwards (route untouched).
- Screenshots from the browser checks are session artifacts, not committed.

## Compatibility notes

- Existing node markers, parent lines, type/zone filters, focus handling,
  and add/edit-node flows are unchanged (cable mode guards were added to
  the node map-click handler).
- `cables` rows from schema.sql-based DBs without `route_json` are excluded
  from the map query (no route to draw) and remain valid inventory rows.
- MySQL syntax follows existing migrations (e.g. `node_reports`); the
  conditional-column SQL uses `information_schema`, which is MySQL-specific
  like the rest of the migration chain.

## Future considerations

- Decide/apply the three pre-existing pending migrations (especially whether
  the destructive sanitize seed should ever run outside a demo reset), with
  backup + approval.
- Add baseline CREATE migrations for the missing plant family
  (`poles`, `spans`, `cable_spans`, `drop_cables`, `node_ports`, ...) so a
  fresh migration-only install matches schema.sql.
- Cable inventory/planning pages over the same `cables` table (diameter,
  weight, spans), zone/type filtering for cable lines, and per-core
  assignment/splice tracking using `core_colors_json`.
- Route length is computed client-side for display (Leaflet distance);
  consider persisting slack/sag from `cable_spans` when spans are linked.
