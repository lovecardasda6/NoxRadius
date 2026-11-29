# Technical walkthrough — 2026-11-29_125255 — Module Mapper in-app action buttons

## Summary

The Module Mapper GUI now has an **ACTIONS** panel with four buttons:
**Validate**, **Export Report**, **Regenerate Map** and **Run Tests**. These
buttons perform the common operations that previously required terminal
commands.

## Purpose

The user asked for buttons instead of running commands and clarified that the
buttons should be inside the application. This removes the need to type CLI
commands for validation, report export, regeneration and test execution.

## Scope

- Changed `module_map_app/gui.py` only for application behavior.
- Added Python and PHP regression tests.
- Did not change CLI behavior.
- Did not regenerate or overwrite the live map during implementation.
- Did not touch PHP source, migrations, seeders, config or database records.

## Technical Details

- Added module-level `PROJECT_ROOT` and imports for `contextlib`, `io`,
  `subprocess`, `sys` and `pathlib.Path`.
- Added an **ACTIONS** label and two button rows beneath the module tree
  controls.
- `action_validate()` calls `Store.validate()`, then reports counts and
  `Problems: 0` in the status bar and a dialog. Validation errors are shown as
  errors without modifying the map.
- `action_export_report()` refreshes the Report tab and calls the existing
  `export_report()` handler, so the Report tab and ACTIONS button share one
  export path.
- `action_regenerate()` asks for confirmation, lazily imports
  `build_full_module_map.build`, captures generator output and reloads the map
  into the running app. The generator preserves existing modules, entries and
  connections, adds newly discovered repository modules and reapplies
  `PROJECT_ORDERS`. The user's expanded tree branches are preserved through
  `refresh_all()`.
- `action_run_tests()` discovers `tests/test_*.py`, runs each file with
  `sys.executable` from the project root and reports per-file PASS/FAIL/ERROR
  results. Failures include stderr or stdout details. PHP tests are skipped;
  a PHP binary is not available in this environment.
- The Help tab documents the new action buttons.

## Files Modified

- `module_map_app/gui.py`
- `project-init/_appendable_guidelines.md` — appended Section 26 only.

## Files Created

- `tests/test_mapper_action_buttons_20261129_125255.py`
- `tests/test_mapper_action_buttons_20261129_125255.php`
- `docs/prompts/raw/2026-11-29_125255_in-app-action-buttons.md`
- `docs/prompts/2026-11-29_125255_in-app-action-buttons.md`
- `docs/walkthroughs/2026-11-29_125255_in-app-action-buttons.md`
- `docs/feature/changelog/module-mapper/change_log_2026-11-29_125255.md`
- `docs/changes/2026-11-29_125255_in-app-action-buttons.md`
- `docs/history/2026-11-29_125255_in-app-action-buttons.md`
- `docs/technical/2026-11-29_125255_in-app-action-buttons-usage.md`

## Database Impact

None. No migration was created, edited or executed. The migration directory
remains at 124 files.

## API Impact

None in the PHP application. The mapper GUI gained four internal handlers.

## Infrastructure Impact

None. No dependency, service or deployment configuration changed. Python
standard library modules only.

## Risks

- `Regenerate Map` reapplies canonical project order, so manual GUI reordering
  is intentionally normalized. Node, entry and connection data are preserved.
- `Run Tests` executes test files synchronously in a subprocess; a slow test
  suite will make the GUI appear busy until it finishes.
- PHP tests are not executed by the button when no PHP binary is available.

## Rollback Considerations

Restore the previous `module_map_app/gui.py` and remove the new tests/docs.
The live map does not need to be restored because this change did not
regenerate it.

## Testing Performed

- `python tests/test_module_map_app_20261129_115338.py` → 9/9 pass.
- `python tests/test_full_module_map_20261129_120151.py` → 2/2 pass.
- `python tests/test_menu_order_20261129_122025.py` → 5/5 pass.
- `python tests/test_tree_expansion_20261129_123838.py` → 4/4 pass.
- `python tests/test_mapper_action_buttons_20261129_125255.py` → 6/6 pass.
- `python -m module_map_app validate` → 0 problems.
- GUI smoke test → passed.
- PHP test created but not executed because no PHP binary is available.

## Compatibility Notes

- Map JSON format is unchanged.
- CLI commands remain available and unchanged.
- Existing user edits are preserved. The live map at verification was
  **384 modules, 5 entries and 25 connections**.

## Future Considerations

- Run tests asynchronously on a worker thread to keep the GUI responsive for
  larger suites.
- Add an optional "Run PHP Tests" button for environments with PHP installed.
- Show full test output in a scrollable dialog instead of a message box.
