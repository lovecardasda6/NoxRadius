# Technical Walkthrough — Graphical System Blueprint (2026-11-28)

## Summary

The user asked for a graphical blueprint of the whole project, including connections between modules and
services. The deliverable is a self-contained interactive HTML page with five SVG views, a Mermaid Markdown
edition, and five PNG snapshots.

## Purpose

Make the architecture legible without running the application: show which module uses which shared helper,
where business data flows, which database domains exist, and how the Python tooling loops back into PHP
implementation.

## Scope

- All PHP modules under `pages/` and `ajax/`, root entry points, `cron/`, `scripts/`, `helpers/`, `config/`,
  `templates/`, `assets/`, `database/migrations/`, `blueprint/`, `blueprint_app/`, `project-init/`.
- Read-only; no runtime service was started and no database was queried.

## Technical details

### Data sources

1. `blueprint/project.json` — counts, 27 modules, 85 pages, 106 AJAX endpoints, 27 helpers, 123 migrations,
   74 tables, conventions, known gaps.
2. Static analysis of every PHP file (excluding vendor/cache/docs): detected `require` of helper files, calls
   to helper functions, table identifiers appearing in SQL, and integration markers (MikroTik, FreeRADIUS,
   OLT/ONU, SMS/email, maps, PDF, webhooks).
3. Manual source review of `bootstrap.php`, auth/permission/session helpers, migration/seeder runners,
   UI partials, cron entry points and Blueprint Studio.

### Diagram views

| View | What it shows |
| --- | --- |
| System layers | Clients → entry points → bootstrap core → modules → helpers → persistence/external systems |
| Module ↔ services | Weighted bipartite graph; click a node to isolate its connections and read details |
| Business flows | Subscriber provisioning, ONU authorization, ticket lifecycle, cron alerts, payments/SOA, identity/audit |
| Data model | 74 tables grouped into six domains with migration/soft-delete notes |
| Blueprint Studio | Scanner → manifest → spec → AI brief → PHP implementation loop |

### Rendering approach

The generator is a temporary Python script outside the repository. It reads the manifest and the derived edge
data, emits plain SVG primitives (boxes, bezier arrows, labels) and embeds them in one HTML file with vanilla
JavaScript for tabs, filtering and node highlighting. No CDN dependency means the artifact works offline.

### Verification

- All five views opened in the in-app browser; console error count 0.
- SVG `getBBox()` checks found no text outside any viewBox after the corrected edition.
- Clicking `mod_subscribers` highlighted four service edges and populated the details panel with its pages,
  AJAX endpoints, permissions, services and top tables.
- One full-page PNG captured per view (`docs/screenshots/2026-11-28_202500_blueprint-*.png`).

## Files modified

None (documentation-only change). Created files are listed in
`docs/changes/2026-11-28_202600_noxradius-system-blueprint.md`.

## Database impact

None. No migration, seeder or destructive command was used.

## API impact

None.

## Infrastructure impact

None. Generated files are inert documentation assets.

## Risks

- The manifest was generated on 2026-11-27; files added since then may not be reflected in its counts.
- Static analysis approximates runtime behaviour: a helper call in a file does not prove a request always
  reaches that code path.
- Internal paths and table names in the diagrams should not be shared publicly.

## Rollback considerations

No code state changed. Do not delete historical records; append a correction file if the blueprint needs
updating.

## Testing performed

Browser console check, SVG bounds check, interaction check, and PNG capture as described above.

## Compatibility notes

HTML/SVG opens directly in modern browsers with JavaScript enabled. Markdown diagrams need Mermaid support.
Print/PDF is available from the HTML toolbar.

## Future considerations

Re-run `python -m blueprint_app scan` after structural code changes, then append a new timestamped blueprint
edition rather than editing an existing one.
