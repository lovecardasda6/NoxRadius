# Condensed change record — 2026-11-29_131237 — Run Tests executes PHP tests

**Change:** The Module Mapper **Run Tests** button now runs PHP test files in
addition to Python test files.

**Detection:** Prefers `php` on `PATH`, then checks Laragon folders for
`php.exe`, `php-back.exe` and `php-win.exe`. The supplied installation resolved
to `php-back.exe`.

**Verification:** Python 7/7 files passed. PHP 67/111 files passed; mapper PHP
tests passed and the remaining failures are pre-existing legacy tests.

**Tests:** New Python regression suite 4/4 pass; new PHP regression test passes;
full Python discovery 37/37 pass; validation 0 problems.

**Data:** Live map untouched at 384 modules, 5 entries and 25 links.

**Database:** None. No migration, seeder, schema or record change.

**Docs:** New append-only records only; guidelines Section 29 appended.
