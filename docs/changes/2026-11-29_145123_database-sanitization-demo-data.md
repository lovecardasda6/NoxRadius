# Condensed change record — 2026-11-29_145123 — Database sanitation and demo data

**Change:** Removed personal/business records from the live MySQL database,
regenerated every saved SQL dump, removed personal SOA documents, and inserted a
small fictional demo dataset.

**Retained admin:** `users.id = 1` (`admin`) keeps its username, full name,
email, role, and active flag. Only its password hash was replaced with a demo
hash for `admin123`.

**Dummy data:** Fictional subscribers, employees, branches, plans, zones, poles,
nodes, OLT/ONU records, tickets, transactions, RADIUS records, and log entries
use `example.test`, documentation IP ranges, and obvious `Demo` identifiers.

**Backups:** All 10 files in `resources/uploads/backups/`, plus
`database/noxradius_20260808_050111_mysql.sql`, were rewritten from the
sanitized live database. `database/schema.sql` was regenerated schema-only.

**Uploads:** The two personal SOA PDFs were deleted. Only `.gitkeep` and
`.htaccess` files remain in the upload folders.

**Migration:** Added append-only
`database/migrations/20261129144700_sanitize_personal_data_and_seed_demo_dataset.sql`
and registered it in the `migrations` table. No existing migration was edited.

**Tests:** Updated four PHP tests that asserted old personal seed names so they
now assert the fictional demo names.

**Limitation:** The historical migration
`database/migrations/20260811090000_create_teams_technician_role.sql` still
contains the original seed names. Existing migrations are immutable, so it was
not edited; the new migration overwrites those rows at runtime. See the
walkthrough for the public-repository disclosure.

**Recovery:** A verified recovery dump and file snapshot were created outside
the project before any destructive operation.

**Docs:** New append-only prompt, walkthrough, change record, and history;
guidelines Section 36 appended.
