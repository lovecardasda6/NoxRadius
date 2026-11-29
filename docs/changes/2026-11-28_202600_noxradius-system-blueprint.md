# Change Log — NoxRadius Graphical System Blueprint

- **Timestamp:** 2026-11-28 20:26:00 (Asia/Manila)
- **Change ID:** `2026-11-28_202600_noxradius-system-blueprint`
- **Author/Agent:** OpenCode agent (user-requested documentation task)
- **Type:** Documentation-only (no application code changes)

## Summary

Created a graphical blueprint of the entire NoxRadius project: layered architecture, module ↔ shared-service
dependency map, end-to-end business flows, database domain map, and Blueprint Studio workflow. A corrected
edition supersedes the initial draft while both are retained for append-only history.

## Files created

- `docs/architecture/2026-11-28_202126_noxradius-system-blueprint.html` — initial draft (superseded)
- `docs/architecture/2026-11-28_202126_noxradius-system-blueprint.md` — initial draft (superseded)
- `docs/architecture/2026-11-28_202500_noxradius-system-blueprint.html` — corrected interactive HTML/SVG blueprint
- `docs/architecture/2026-11-28_202500_noxradius-system-blueprint.md` — corrected Mermaid + reference blueprint
- `docs/screenshots/2026-11-28_202500_blueprint-overview.png`
- `docs/screenshots/2026-11-28_202500_blueprint-graph.png`
- `docs/screenshots/2026-11-28_202500_blueprint-flows.png`
- `docs/screenshots/2026-11-28_202500_blueprint-data.png`
- `docs/screenshots/2026-11-28_202500_blueprint-studio.png`

## Files modified

None. Application code, configuration, tests, migrations and seeders were not touched.

## Operations performed

1. Read the permanent project rules (`project-init/_safety_guidelines.md`,
   `project-init/_documentation_guidelines.md`, `project-init/_appendable_guidelines.md`,
   `project-init/structure.md`).
2. Read `README.md`, `blueprint/project.json`, `blueprint/project.md`, `bootstrap.php` and relevant
   helpers/pages/cron entry points; ran read-only static analysis over all PHP sources.
3. Generated vector diagrams from the manifest and source-derived edge weights.
4. Validated all five HTML/SVG views in the in-app browser: no console errors, no out-of-bounds SVG text,
   module/service click filtering works.
5. Captured one PNG per view.

## Database changes

None. No migration was added; no database command was executed.

## API / configuration changes

None. The blueprint documents existing endpoints and configuration only.

## Dependencies changed

None. The generated HTML is self-contained (no CDN or external JavaScript required).

## Security implications

None introduced. The blueprint notes existing hardening (dotfile/SQL/log deny rules, CLI-only migration and
seeder, CSRF, permission guards). Generated documents contain internal paths and table names; treat them as
internal records.

## Rollback considerations

No code rollback is applicable. Per the immutable-documentation policy, do not delete or rewrite these
records; corrections must be appended as new timestamped files. The draft was superseded rather than edited.

## Compatibility notes

Markdown views require a Mermaid-capable renderer. The HTML view opens directly in any modern browser and
includes a print/PDF button.

## Known gaps documented

- Empty `setup.php`.
- Empty `MySQLToSQLitePDO` translation class; MySQL-only migration runner and residual MySQL SQL.
- Eight placeholder pages.
- Inactive `django_app/` scaffold and empty `blueprint/output/`.
