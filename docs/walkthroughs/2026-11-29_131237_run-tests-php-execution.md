# Technical walkthrough — 2026-11-29_131237 — Run Tests executes PHP tests

## Summary

The Module Mapper **Run Tests** button now discovers both `tests/test_*.py` and
`tests/test_*.php`. It detects a PHP CLI from `PATH` or Laragon installations,
runs the PHP tests, and reports Python and PHP results separately.

## Purpose

The user supplied the Laragon PHP directory after the earlier implementation
skipped PHP tests. The requested follow-up was to run tests through the in-app
path, so the button now includes PHP execution when a CLI is available.

## Scope

- Updated `module_map_app/gui.py`.
- Added Python and PHP regression tests.
- Appended guidelines Section 29 only.
- Did not change map data, PHP application source, migrations, seeders, config
  or database records.

## Technical Details

- Added `find_php_cli()` with `PHP_SEARCH_ROOTS` and `PHP_CLI_NAMES`.
- Detection order: `php` from `PATH`, then `php.exe`, `php-back.exe` and
  `php-win.exe` under known Laragon PHP version folders.
- `php-cgi.exe` and `phpdbg.exe` are intentionally excluded.
- `action_run_tests()` now runs each Python file with `sys.executable` and each
  PHP file with the detected CLI.
- The result message reports:
  - `Python tests: X/Y file(s) passed.`
  - `PHP tests: X/Y file(s) passed.` or a skip message
  - the detected `PHP CLI:` path
- Failures from either language are included in the error dialog.

## Files Modified

- `module_map_app/gui.py` — PHP CLI detection, PHP test discovery/execution,
  updated Help text.
- `project-init/_appendable_guidelines.md` — appended Section 29 only.

## Files Created

- `tests/test_php_run_tests_20261129_131237.py`
- `tests/test_php_run_tests_20261129_131237.php`
- Timestamped prompt, walkthrough, change, history and usage records.

## Database Impact

None. No migration was created, edited or executed.

## API Impact

None in the PHP application. This changes only the mapper GUI test runner.

## Infrastructure Impact

None. No dependency, service or deployment configuration changed.

## Risks

- Running every PHP test file surfaces pre-existing legacy failures unrelated
  to the mapper. This is reported honestly rather than hidden.
- Some legacy PHP tests call `php` from `PATH` internally, so those specific
  checks can still fail even though the mapper runner found `php-back.exe`.

## Rollback Considerations

Restore the previous `module_map_app/gui.py`, remove the new tests/docs and
remove guidelines Section 29. No database or map restore is required.

## Testing Performed

- `python -m py_compile` on changed Python files → pass.
- `python tests/test_php_run_tests_20261129_131237.py` → 4/4 pass.
- `python -m unittest discover -s tests -p "test_*.py"` → 37/37 pass.
- `php-back.exe -l tests/test_php_run_tests_20261129_131237.php` → no syntax
  errors.
- `php-back.exe tests/test_php_run_tests_20261129_131237.php` → all checks pass.
- Actual `Run Tests` handler → Python 7/7 files passed; PHP 67/111 files passed.
  The mapper-specific PHP tests passed; the 44 failing PHP files are pre-existing
  legacy failures (missing tables, stale sidebar expectations, and internal
  `php` calls).
- `python -m module_map_app validate` → 0 problems.

## Compatibility Notes

- The map JSON format is unchanged.
- The live map remains 384 modules, 5 entries and 25 connections.
- PHP tests are now executed by the button when a CLI is found.

## Future Considerations

- Optionally add a mapper-only filter so **Run Tests** runs only mapper-related
  PHP tests.
- Optionally set the detected PHP path in the environment for child PHP tests
  that shell out to `php`.
