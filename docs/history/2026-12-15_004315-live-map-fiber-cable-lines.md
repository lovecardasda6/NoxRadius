# Implementation history — 2026-12-15_004315 — Live-map fiber cable lines with repositionable ends

## Timeline

1. **DB audit (read-only).** User asked if there were database changes.
   Verified: clean working tree on `main` @ `bc29979` (up to date with
   origin); HEAD commit added
   `20261209123816_create_node_reports_tables.sql`; local DB had 125
   migration files vs 122 applied, last applied 2026-08-24. Three pending:
   audit-enum extension, sanitize/demo-seed (destructive), node-reports
   tables (confirmed missing locally). Warned against blind
   `php migration.php`.
2. **Clarification.** Asked three design questions; user chose: both color
   kinds (main + per-core), free-route drawing with node snap, and a free
   core-count number.
3. **Design.** Reuse `cables` (`fiber_count` = cores); add `line_color`,
   `route_json`, `core_colors_json` via a new migration. Endpoints snap to
   nodes within 30 m into `from_node_id`/`to_node_id`.
4. **Migration correction.** First draft (plain ALTER) failed locally:
   `cables` table missing (1146) — nothing applied/recorded. Root cause:
   no migration ever created the plant/cable family; it exists only in
   schema.sql-based DBs. The same unapplied draft file was corrected to
   CREATE-if-missing + conditional column adds, then applied alone to the
   local DB (other pending migrations untouched) and verified idempotent.
5. **Endpoints + UI.** Added `cable_save.php`/`cable_delete.php` (auth,
   CSRF, validation, audit, soft delete), live-map toolbar/bars/modal,
   per-core color inputs with standard palette, polyline rendering with
   midpoint core label and popup. Drawing: click bend points, drag points,
   midpoint insertion, drag line to move whole cable, double-click removes
   a point.
6. **Verification round 1.** PHP test 56/56; CLI subprocess endpoint test
   (create/pad/reject/update/delete) passed; CLI page render passed;
   browser E2E passed for draw → details (12 cores, standard colors) →
   save → popup (141 m, POST5 snap) → midpoint bend save (4 points) →
   UI delete. Test rows cleaned from the dev DB.
7. **End/point repositioning follow-up.** User asked to reposition cable
   ends/points. Browser test of the original Leaflet SVG vertex drag failed
   (Leaflet `baseVal` TypeError; end point unmoved). Refactored all cable
   dragging to one manual container-drag helper; added idle-map end handles
   (direct drag-and-save with node snap, double-click opens Edit Route),
   distinct dark end handles in Edit Route, live endpoint badge, and a
   shared `saveCableRoute()` helper. Test updated to 63/63.
8. **Verification round 2.** Browser: idle end drag saved and snapped the
   end exactly onto a node (To-node recorded); Edit Route end drag updated
   the badge live and saved onto the snapped node; no console errors. A
   user-created cable (`MainLine1`) present during testing was verified
   unchanged; test cable removed.
9. **Session documentation.** At the user's explicit request, this
   append-only documentation set was created (prompt, raw prompt with the
   sign-in credential redacted, walkthrough, condensed change record,
   history, feature changelog).

## Lineage

- Follows the live-map node work in commit `bc29979` (node types, zone
  filter, node reports) — its migration and code are preserved; this
  session's targeted apply did not touch its pending local state.
- Reuses project conventions: audit columns + soft delete (Section 17),
  audit logging (Section 15), `networks.manage` gating, node color-input
  sync pattern, and `route_json` precedent from `drop_cables`.

## Notes

- Pre-existing pending migrations remain pending, above all the destructive
  sanitize/demo-seed migration. Running `migration.php` without review
  would apply it.
- The missing plant-family baseline migrations (`poles`, `spans`, etc.)
  remain a pre-existing gap; this session only made `cables` self-creating.
- Test artifacts: endpoint/browser test cables were soft-deleted via the UI
  or endpoints and then hard-deleted as test rows in the dev DB;
  append-only `audit_logs` entries from testing remain by design.
