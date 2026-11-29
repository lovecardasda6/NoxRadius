# Implementation history — 2026-11-29_131237 — Run Tests executes PHP tests

## Timeline

1. User supplied the Laragon PHP directory.
2. PHP tests were run manually with `php-back.exe` and recorded.
3. User asked to proceed with the offered in-app PHP execution change.
4. Added PHP CLI detection to `module_map_app/gui.py`.
5. Updated `action_run_tests()` to discover and execute PHP tests.
6. Added Python and PHP regression tests.
7. Ran the actual handler: Python 7/7 files passed; PHP 67/111 files passed.
8. Created new append-only documentation and appended guidelines Section 29.

## Lineage

- Extends `docs/walkthroughs/2026-11-29_130357-implementation-workflow.md`.
- Corrects the scope note in
  `docs/technical/2026-11-29_131111_php-test-execution-path.md` that Run Tests
  was Python-only.
- Current usage: `docs/technical/2026-11-29_131237_run-tests-php-execution-usage.md`.

## Notes

- No source outside the mapper GUI test runner changed.
- No map data or database record changed.
- Previous documentation files remain immutable history.
