# Walkthrough - Tool requirements

## Summary

Created a single reference document describing every tool needed to run the
NoxRadius web app, its CLI scripts and the optional Module Mapper, verified
against the current repository and local Laragon toolchain.

## Purpose

There was no consolidated requirements document; the information was spread
across `README.md`, `composer.json`, `.env`, `.htaccess` and the code that
uses optional extensions.

## Scope

Documentation only. Main file:
`docs/technical/2026-12-21_035841_tool-requirements.md`.

## Technical details

- **Core:** PHP 8.1+ (CLI + web SAPI), MySQL (SQLite runtime option),
  Apache 2.4 with `.htaccess`, Composer 2.x, Git, modern browser.
- **PHP extensions:** `pdo_mysql`/`pdo_sqlite`, `mbstring`, `dom`/`libxml`,
  `curl`, `openssl`; feature-specific `snmp` (OLT), `ssh2` (MikroTik SSH),
  `gd` (icons/PDF images), `zip`/`zlib` (dompdf).
- **Optional:** Python 3.x + Tkinter (stdlib only) for the Module Mapper,
  cron/Task Scheduler for `cron/` jobs, phpMyAdmin.
- **Network:** MikroTik TCP 23/22/8728, OLT UDP 161, inbound TR-069 ACS,
  outbound SMTP and SMS HTTP.
- **Verified locally:** PHP 8.1.10, Composer 2.9.7, Python 3.12.10.

## Files modified

- `docs/technical/2026-12-21_035841_tool-requirements.md` (new)
- `docs/changes/2026-12-21_035841_tool-requirements.md` (new)
- `docs/history/2026-12-21_035841_tool-requirements.md` (new)
- `docs/walkthroughs/2026-12-21_035841_tool-requirements.md` (new)

## Database impact

None.

## API impact

None.

## Infrastructure impact

None; the document records existing requirements only.

## Risks

- Version numbers can drift as the stack is upgraded; re-verify with the
  commands in section 11 of the technical document.
- SQLite is a runtime option only: `migration.php` targets MySQL.

## Rollback considerations

Delete the four new documentation files. No system state is affected.

## Testing performed

Cross-checked against project files and the installed toolchain on
2026-12-21; no executable change to test.

## Compatibility notes

Instructions are written for Windows/Laragon but the PHP stack is portable
to Linux (LAMP); `.htaccess` and the Laragon PHP path are platform-specific.

## Future considerations

Refresh the verified-environment section whenever PHP, MySQL, Composer or
Python are upgraded.
