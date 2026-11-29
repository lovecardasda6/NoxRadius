# Usage guide — 2026-11-29_131237 — Run Tests executes PHP tests

## What changed

The Module Mapper **Run Tests** button now runs both Python and PHP test files.

## PHP CLI detection

Detection order:

1. `php` on `PATH`
2. `php.exe` in known Laragon PHP version folders
3. `php-back.exe` in known Laragon PHP version folders
4. `php-win.exe` in known Laragon PHP version folders

For this machine the detected CLI is:

```text
C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe
```

## How to use

1. Launch the mapper:

   ```powershell
   python -m module_map_app
   ```

2. Click **Run Tests** in the ACTIONS panel.

3. The result dialog shows separate Python and PHP counts and the PHP CLI path.

## Latest run result

```text
Python tests: 7/7 file(s) passed. PHP tests: 67/111 file(s) passed.
PHP CLI: C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe
```

The mapper-specific PHP tests passed. The failing PHP files are pre-existing
legacy tests with unrelated causes such as missing database tables, stale
sidebar expectations and internal `php` shell calls.

## Tests

```powershell
python tests/test_php_run_tests_20261129_131237.py
python -m unittest discover -s tests -p "test_*.py"
php tests\test_php_run_tests_20261129_131237.php
python -m module_map_app validate
```

Use the detected `php-back.exe` full path when `php` is not on `PATH`.
