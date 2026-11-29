# Implementation history — 2026-11-29_145123 — Database sanitation and demo data

## Timeline

1. The user asked to clean the live database and all saved/backup databases,
   retain the admin login and information, and insert dummy data.
2. Read-only inspection identified MySQL `noxradius` as the live database, 10
   backup SQL files under `resources/uploads/backups/`, two SQL dumps under
   `database/`, five users, two personal SOA PDFs, and no log file content.
3. The user confirmed: keep only admin id 1, clean the live DB plus all SQL
   dumps, use a small realistic demo dataset, and sanitize uploads/documents and
   logs.
4. The user then stated the repository will be deployed publicly to GitHub.
5. The agent flagged the real admin password hash as unsafe for a public repo;
   the user chose to keep the admin profile but reset the password hash.
6. A recovery dump and file snapshot were created outside the project and
   verified before destructive work.
7. A new timestamped migration was authored to remove all operational data,
   preserve admin id 1, replace its password hash, and insert a fictional demo
   dataset.
8. The migration was tested against a temporary copy of the live database. A
   JSON-column mistake in `transactions.created_by` was corrected and the test
   was rerun successfully.
9. The migration was applied to the live database and registered in the
   `migrations` table. The admin profile fields were verified unchanged and the
   demo password hash was verified against `admin123`.
10. Every saved SQL dump was regenerated from the sanitized live database, and
    `database/schema.sql` was regenerated schema-only.
11. The two personal SOA PDFs were deleted, and four PHP tests with old personal
    seed names were updated.
12. Append-only documentation and guidelines Section 36 were created.

## Lineage

- Follows the same-day CRM Monitoring filter, Unauthorized ONU NAP fields, and
  hidden sidebar menu work. This change addresses data hygiene for public
  release rather than application behaviour.
- No prior public-release data sanitation record existed.

## Notes

- The historical migration containing the original seed names was not edited
  because migration files are immutable. The new migration removes those rows at
  runtime, but the old text remains in the repository and is disclosed in the
  walkthrough.
- PHP CLI was not available in the current shell, so PHP tests were not run
  during this change. The destructive SQL was validated on a temporary database
  copy before being applied live.
