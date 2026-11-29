# Interpreted prompt — 2026-11-29_131237

## Request

Update the Module Mapper **Run Tests** action so it detects the available PHP
CLI and executes PHP test files in addition to Python test files, then run the
handler end-to-end.

## Constraints

- Prefer `php` on `PATH`; otherwise check Laragon PHP directories for
  `php.exe`, `php-back.exe` and `php-win.exe`.
- Do not use `php-cgi.exe` or `phpdbg.exe` as the test CLI.
- Report Python and PHP results separately.
- Skip PHP with a clear message when no CLI is found.
- Preserve the live user-edited map; tests use temporary copies.
- Add Python and PHP regression tests and new append-only documentation.
