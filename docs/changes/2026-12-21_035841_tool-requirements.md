# Change - Tool requirements document

- Timestamp: 2026-12-21_035841
- Change ID: tool-requirements
- Module: Documentation / Developer setup

## What changed

- Added `docs/technical/2026-12-21_035841_tool-requirements.md`: required
  software, PHP extensions, database, web server, permissions, optional
  Python/scheduler tooling, network integrations, `.env` keys, first-run
  checklist and verification commands for running NoxRadius.

## Not changed

- No application code, migration, seeder, config or database changes.
- No existing documentation was edited or removed.

## Verification

- Requirements cross-checked against `README.md`, `composer.json`,
  `config/config.php`, `config/database.php`, `migration.php`, `seeder.php`,
  `bootstrap.php`, `.htaccess`, `helpers/tr069.php`, `helpers/olt.php`,
  `helpers/mikrotik.php` and `module_map_app/`.
- Local toolchain inspected: PHP 8.1.10, Composer 2.9.7, Python 3.12.10,
  extensions including `pdo_mysql`, `mbstring`, `curl`, `snmp`, `ssh2`, `gd`.

## Rollback

Delete the added documentation files. Historical records stay append-only.
