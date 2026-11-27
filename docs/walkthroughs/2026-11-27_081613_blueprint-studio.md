# Technical Walkthrough — Blueprint Studio

Timestamp: `2026-11-27_081613`
Change ID: `BLUEPRINT-STUDIO-20261127-081613`

## Summary

NoxRadius Blueprint Studio is a new Python desktop and CLI application that turns the repository into a project blueprint and a feature specification into an AI implementation brief. The UI uses card tables with arrow navigation so users can inspect the project, specs, gaps, and generated briefs quickly.

## Purpose

The project needed an open-source-friendly way for contributors to implement new features consistently. The existing PHP blueprint kit already scanned the project and generated briefs, but it was CLI-only. This change adds a Python application with a discoverable UI while preserving the PHP kit.

## Scope

Affected areas:

- New Python package `blueprint_app/`
- New Windows launcher `blueprint_studio.pyw`
- Generated blueprint artifacts under `blueprint/`
- New Python and PHP regression tests
- Append-only documentation set
- Append-only guideline note re-enabling documentation for this request

Not affected:

- Application database
- Database migrations or seeders
- PHP pages and AJAX endpoints
- Existing PHP blueprint kit behavior

## Technical Details

### Architecture

| Module | Responsibility |
| --- | --- |
| `config.py` | Fixed project root and shared paths |
| `scanner.py` | PHP/project scanner, guards, permissions, tables, gaps |
| `specs.py` | Markdown feature-spec parsing, validation, and file handling |
| `renderer.py` | Human project blueprint and AI brief rendering |
| `cards.py` | Card models, numbered rows, arrow navigation state |
| `service.py` | Shared filesystem workflow for GUI and CLI |
| `gui.py` | Tkinter desktop UI with card tables and arrows |
| `cli.py` | Command-line interface |
| `__main__.py` | `python -m blueprint_app` entry point |

### Safety design

- `config.resolve_project_root()` rejects any root other than the NoxRadius repository.
- `specs.resolve_spec_path()` rejects specs outside `blueprint/features/`.
- `blueprint_app/.htaccess` denies web access.
- The app writes only Markdown, JSON, and generated briefs. It never connects to the database.
- Generated briefs may contain internal paths and table names and should be treated as internal documents.

### Card tables

`cards.build_cards()` produces five cards from the current manifest and spec list. `cards.CardTableNavigator` owns the current index and wraps with `next()` / `previous()`. The GUI renders each card as a `ttk.Treeview` with a sequential `#` first column, following the project DataTable convention.

### Generated workflow

1. Scan project into `blueprint/project.json` and `blueprint/project.md`.
2. Create or edit `blueprint/features/<slug>.md`.
3. Validate required Markdown sections.
4. Render `blueprint/output/<slug>-ai-prompt.md`.

## Files Modified

See `docs/feature/changelog/blueprint-studio/change_log_2026-11-27_081613.md` for the exact file list.

## Database Impact

None. No migrations, seeders, schema files, or database records were changed.

## API Impact

None. No PHP endpoint or web route changed.

## Infrastructure Impact

- Requires Python 3.x with Tkinter for the GUI.
- No package installation is required.
- CLI works without Tkinter.
- Apache users are protected by a deny-all `.htaccess` inside `blueprint_app/`.

## Risks

- Tkinter may not be installed on minimal Python builds; CLI commands remain available.
- Generated briefs contain internal repository details.
- The scanner is regex-based and conservative; unusual guard/helper names may not be detected.
- Refreshing the project blueprint overwrites generated `project.json` and `project.md`.

## Rollback Considerations

Remove only the new Python application files, launcher, tests, and documentation created for this change. Regenerate blueprint artifacts using the PHP kit if the repository should return to PHP-only tooling. Never revert migration files.

## Testing Performed

- `python tests/test_blueprint_card_tables_20261127_080116.py` — 7 passed / 0 failed
- `php tests/test_python_blueprint_card_tables_20261127_080116.php` — 6 passed / 0 failed
- `python tests/test_blueprint_python_app_20261127_075427.py` — 17 passed / 0 failed
- `php tests/test_python_blueprint_app_20261127_075427.php` — 15 passed / 0 failed
- `php tests/test_blueprint_kit_20261127_074657.php` — 67 passed / 0 failed
- `php tests/test_bootstrap_security_20261127_074657.php` — 46 passed / 0 failed
- GUI create/destroy smoke test — ok
- CLI scan and AI brief generation — ok

## Compatibility Notes

- The existing PHP blueprint kit still works and shares the same `blueprint/` feature and output folders.
- The Python app accepts spec filenames, paths, and title slugs.
- No existing user data is migrated or rewritten.
- The app is locked to this project only.

## Future Considerations

- Add optional export of a feature brief to clipboard from the CLI.
- Add more card types for routes, permissions, and migrations.
- Add an optional lightweight detector registry for non-standard guard names.
- Add packaging metadata if the app should be distributed outside the repository.
