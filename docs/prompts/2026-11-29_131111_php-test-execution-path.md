# Interpreted prompt — 2026-11-29_131111

## Request

Use the PHP installation at
`C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64` to run the PHP regression tests
that were previously skipped.

## Findings

- `php.exe` is not present in that directory.
- `php-back.exe` reports `PHP 8.1.10 (cli)` and was used as the CLI interpreter.
- `php-cgi.exe`, `php-win.exe` and `phpdbg.exe` also exist.

## Required outcome

- Lint and run `tests/test_implementation_workflow_20261129_130357.php`.
- Lint and run `tests/test_mapper_action_buttons_20261129_125255.php`.
- Preserve all previous documentation unchanged and create a new append-only
  correction record with the actual results.
