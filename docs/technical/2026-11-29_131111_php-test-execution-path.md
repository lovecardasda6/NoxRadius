# Usage guide — 2026-11-29_131111 — PHP test execution path

## Corrected PHP command

The supplied PHP directory is:

```text
C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64
```

`php.exe` is not present. Use the working CLI binary:

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l tests\test_implementation_workflow_20261129_130357.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_implementation_workflow_20261129_130357.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l tests\test_mapper_action_buttons_20261129_125255.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_mapper_action_buttons_20261129_125255.php
```

## Result

- Both PHP files lint clean.
- Both PHP test scripts pass all checks.
- The implementation PHP test also runs the Python implementation workflow test
  suite successfully.

## Notes

- This corrects earlier records that said PHP was unavailable.
- Older documentation was not edited; this file is the current usage record.
- The in-app **Run Tests** button currently runs Python tests only.
