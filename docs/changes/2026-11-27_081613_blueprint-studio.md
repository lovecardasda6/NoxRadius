# Blueprint Studio — Condensed Change Log

Timestamp: `2026-11-27_081613`
Change ID: `BLUEPRINT-STUDIO-20261127-081613`

## Summary

Added **NoxRadius Blueprint Studio**, a dependency-free Python application that scans this repository, manages Markdown feature specs, and generates self-contained AI implementation briefs. The desktop UI now presents the project as card tables with arrow navigation.

## Why this matters for the open-source project

Contributors can now describe a feature once in a structured Markdown spec and generate a complete implementation brief containing:

- the current project snapshot,
- non-negotiable NoxRadius rules,
- relevant modules, helpers, tables, and tests,
- an implementation protocol,
- an output contract,
- and a definition of done.

This makes it much easier for outside contributors to implement features consistently without needing deep prior knowledge of the codebase.

## What shipped

- Python GUI app: `python -m blueprint_app` or `blueprint_studio.pyw`
- CLI commands: `scan`, `new-feature`, `list-features`, `show-feature`, `save-feature`, `generate`
- Card tables with arrows:
  - Project snapshot
  - Module map
  - Known gaps
  - Feature specs
  - AI brief
- Feature-spec rail with `‹` / `›` navigation
- Fixed project-root guard and spec path traversal protection
- Shared generated artifacts with the PHP kit:
  - `blueprint/project.json`
  - `blueprint/project.md`
  - `blueprint/output/<slug>-ai-prompt.md`

## Quick start for users

```powershell
cd C:\laragon\www\NoxRadius
python -m blueprint_app
```

Then:

1. Click **New spec** and enter a feature name.
2. Fill in every required section in the **Feature spec** tab.
3. Click **Save spec**.
4. Click **Generate AI brief**.
5. Copy or open the brief from the **AI brief** tab.

## Verification

- Card table unit tests: 7 passed / 0 failed
- Card table PHP regression test: 6 passed / 0 failed
- Core app unit tests: 17 passed / 0 failed
- Core app PHP bridge test: 15 passed / 0 failed
- Existing blueprint kit: 67 passed / 0 failed
- Bootstrap/security regression suite: 46 passed / 0 failed
- GUI smoke test: ok

## Files

Created:

- `blueprint_app/__init__.py`
- `blueprint_app/__main__.py`
- `blueprint_app/cards.py`
- `blueprint_app/cli.py`
- `blueprint_app/config.py`
- `blueprint_app/gui.py`
- `blueprint_app/renderer.py`
- `blueprint_app/scanner.py`
- `blueprint_app/service.py`
- `blueprint_app/specs.py`
- `blueprint_app/.htaccess`
- `blueprint_studio.pyw`
- `tests/test_blueprint_python_app_20261127_075427.py`
- `tests/test_python_blueprint_app_20261127_075427.php`
- `tests/test_blueprint_card_tables_20261127_080116.py`
- `tests/test_python_blueprint_card_tables_20261127_080116.php`

Refreshed generated artifacts:

- `blueprint/project.json`
- `blueprint/project.md`
- `blueprint/output/subscriber-bulk-sms-ai-prompt.md`

## Database and compatibility

- No database migrations were added.
- No schema or data changes were made.
- No API endpoints were changed.
- No dependencies were added; the app uses Python standard library + Tkinter.
- Existing PHP blueprint kit remains usable.

## Rollback

Remove the new `blueprint_app/` package, `blueprint_studio.pyw`, and the four new test files. Regenerate `blueprint/project.json` and `blueprint/project.md` with `php blueprint/import.php` if desired. Do not revert or delete any migration files.
