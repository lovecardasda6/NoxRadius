# Interpreted prompt — 2026-11-29_125255

## Request

Add in-app action buttons to the standalone NoxRadius Module Mapper for common
operations that previously required CLI commands.

## Required Buttons

- **Validate** — check the current map structure.
- **Export Report** — save the Markdown map snapshot.
- **Regenerate Map** — add newly discovered repository modules and reapply
  canonical project order without discarding existing user edits.
- **Run Tests** — execute the Python test files under `tests/`.

## Constraints

- Buttons belong inside `module_map_app/gui.py`, not in a desktop shortcut or
  launcher.
- Reuse existing report export logic rather than duplicating it.
- Regeneration must preserve existing nodes, entries and connections, and must
  not touch PHP source, migrations or the database.
- Tests must use temporary map copies so the live user-edited map is preserved.
- Append-only documentation and guidelines are required.
