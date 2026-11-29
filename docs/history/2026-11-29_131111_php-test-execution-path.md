# Implementation history — 2026-11-29_131111 — PHP test execution path correction

## Timeline

1. Previous records stated PHP tests were not run because PHP was not on `PATH`.
2. User supplied `C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64`.
3. `php.exe` was found missing; `php-back.exe` was confirmed as PHP 8.1.10 CLI.
4. Both PHP regression tests were linted and executed successfully.
5. New append-only correction records were created; older docs were untouched.

## Lineage

- Corrects the verification note in
  `docs/walkthroughs/2026-11-29_130357-implementation-workflow.md`.
- Corrects the verification note in
  `docs/walkthroughs/2026-11-29_125255_in-app-action-buttons.md`.
- Current usage: `docs/technical/2026-11-29_131111_php-test-execution-path.md`.

## Notes

- No source code, data or configuration changed.
- Both PHP tests passed with no syntax errors.
