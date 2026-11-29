# Technical walkthrough — 2026-11-29_145123 — Database sanitation and demo data

## Summary

Cleaned the live MySQL database and every saved SQL dump, removed personal
uploaded documents, and inserted a small fictional demo dataset in preparation
for a public GitHub release. Administrator account id 1 was retained with its
profile fields; only its password hash was replaced with a demo hash.

## Purpose

The user asked for a project free of personal records while retaining the admin
login and information, then confirmed the repository would be public. A public
repository must not contain real password hashes, subscriber records, employee
details, SOA documents, or historical log text.

## Explicit decisions

| Topic | Decision |
|---|---|
| Admin retention | Keep `users.id = 1` username `admin` and all profile fields |
| Admin password | Replace hash with demo hash for `admin123` |
| Other users | Replace with fictional demo users |
| Live database | Clean MySQL `noxradius` |
| Saved SQL | Rewrite all 10 backup dumps and `database/noxradius_20260808_050111_mysql.sql`; regenerate `database/schema.sql` |
| Dummy volume | Small realistic sample dataset |
| Uploads/logs | Delete personal SOA PDFs; scrub free-text log tables |
| `.env` | Left unchanged per user instruction |

## Preflight and recovery

1. Confirmed `DB_DRIVER=mysql`, `DB_DATABASE=noxradius`, and no SQLite files.
2. Confirmed 10 backup SQL files, two project SQL dumps, five users, four
   employees, eight subscribers, five tickets, 15 transactions, and two SOA
   PDFs.
3. Created a verified recovery folder outside the project containing:
   - full `mysqldump` of the live database,
   - copies of `database/`,
   - copies of `resources/uploads/`,
   - a copy of `.env`.
4. Verified the dump header, size, and presence of all 10 backup files before
   destructive work.

## New migration

Created
`database/migrations/20261129144700_sanitize_personal_data_and_seed_demo_dataset.sql`.

The migration:

- disables foreign key checks for the atomic cleanup,
- deletes all operational tables,
- deletes all users except id 1,
- replaces only the id 1 password hash,
- inserts a consistent fictional dataset across users, branches, employees,
  plans, zones, poles, spans, cables, NAP nodes/ports, OLT/ONU records,
  subscribers, tickets, transactions, RADIUS records, audit/message/SMS/email
  logs, gateway configuration, and backup metadata,
- re-enables foreign key checks.

No existing migration file was edited, and no schema change was made.

## Validation

The migration was first applied to a temporary database restored from the
recovery dump. The first run exposed an invalid value for the JSON column
`transactions.created_by`; the column was removed from the insert and the test
was rerun successfully. Verified temporary results: 5 users, 3 subscribers,
2 tickets, 3 transactions.

The migration was then applied to the live database and registered in the
`migrations` table. Verified live results:

- admin id 1 profile unchanged: `admin`, `Administrator`,
  `admin@noxradius.local`, role `admin`, active.
- password hash replaced with the demo hash for `admin123`.
- 5 users, 3 subscribers, 2 tickets, 3 transactions, 127 registered migrations.

## SQL dump regeneration

Generated a fresh full dump from the sanitized live database and wrote it to:

- all 10 files in `resources/uploads/backups/`,
- `database/noxradius_20260808_050111_mysql.sql`.

Generated a fresh schema-only dump to `database/schema.sql`. Updated the four
`db_backups` rows with the new file sizes and a sanitation note.

The full sanitized dump is 166,805 bytes; the schema dump is 110,072 bytes.

## Upload and log sanitation

- Deleted `SOA-ACCT-100001-20260820.pdf` and
  `SOA-ACCT-100001-P13-OFF-20260820.pdf`.
- Confirmed `logs/access`, `logs/changes`, and `logs/errors` contain only
  `.htaccess` and `.gitkeep`.
- Confirmed free-text log tables now contain only fictional demo values.

## Test updates

Updated these PHP tests to use `Demo Leader` / `Demo Staff` instead of the old
personal seed names:

- `tests/test_teams_technician_role_20260811090000.php`
- `tests/test_technician_payments_20260814160000.php`
- `tests/test_technician_portal_20260813130000.php`
- `tests/test_technician_roster_20260813140000.php`

PHP CLI was not available in the current shell, so PHP tests were not executed.
The destructive SQL itself was validated on a temporary database copy.

## Public-repository limitation

The historical migration
`database/migrations/20260811090000_create_teams_technician_role.sql` contains
the original seed names and contact numbers. Migration files are immutable under
the project rules, so it was not edited. The new migration overwrites those
records whenever migrations are applied from scratch, and the live/demo database
is clean, but the old text still exists in the public source history.

If the user requires zero occurrence of those names anywhere in the repository
files, they must explicitly authorize an exception to the immutable-migration
rule or rewrite repository history after publishing is handled separately.

## Files created

- `database/migrations/20261129144700_sanitize_personal_data_and_seed_demo_dataset.sql`
- This prompt, walkthrough, change record, and history document.

## Files modified

- `database/schema.sql`
- `database/noxradius_20260808_050111_mysql.sql`
- `resources/uploads/backups/*.sql` (10 files)
- Four PHP test files listed above
- `project-init/_appendable_guidelines.md` (Section 36)

## Files deleted

- `resources/uploads/soa/SOA-ACCT-100001-20260820.pdf`
- `resources/uploads/soa/SOA-ACCT-100001-P13-OFF-20260820.pdf`

## Database impact

Data only. No table, column, index, or constraint was changed. Migration lineage
was appended, not rewritten.

## Security implications

- No real admin password hash remains in the live database or regenerated SQL
  dumps.
- Demo password for `admin` and all demo accounts is `admin123`. Change it
  after deployment if this is not intended to be a public demo credential.
- `.env` still contains local development settings because the user explicitly
  chose to leave it unchanged. Review it before public deployment if the values
  are no longer appropriate.
- The immutable historical migration still contains original seed names, as
  disclosed above.

## Rollback considerations

Restore the pre-change live database from the verified recovery dump outside the
project, restore the original `database/` and `resources/uploads/` folders, and
revert the four test-file edits. Do not delete the new migration file unless the
user explicitly authorizes migration-history changes.
