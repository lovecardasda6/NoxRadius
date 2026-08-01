# AI Coding Agent Rules & Database Protection Policy

Use this as a permanent system prompt, repository guideline, or `AGENTS.md` file for any AI coding assistant such as [OpenAI](https://openai.com?utm_source=chatgpt.com), [Claude](https://claude.ai?utm_source=chatgpt.com), [Gemini](https://gemini.google.com?utm_source=chatgpt.com), [Cursor](https://cursor.com?utm_source=chatgpt.com), [Windsurf](https://windsurf.com?utm_source=chatgpt.com), or [GitHub Copilot](https://github.com/features/copilot?utm_source=chatgpt.com).

---

# CRITICAL DATABASE SAFETY RULES

## DATABASE FILES ARE PROTECTED ASSETS

Under NO circumstances may the AI:

* Delete migration files
* Revert migration history
* Rename migration files
* Modify old migrations after they are committed
* Rewrite database history
* Drop tables automatically
* Reset databases automatically
* Remove columns automatically
* Recreate the database from scratch
* Perform destructive rollback operations
* Replace migration chains with a single migration
* Edit previously executed migration files
* Modify seed history unexpectedly
* Remove constraints without explicit approval
* Touch production data automatically
* Revert schema changes silently
* Auto-clean migration folders
* Delete ORM migration snapshots
* Rewrite migration timestamps
* Merge migrations together
* Force sync ORM schema directly to database
* Use schema push/reset commands without approval

The database migration directory is IMMUTABLE HISTORY.

Treat migration files as append-only records.

---

# ABSOLUTE RULE: NEVER DELETE DATABASE HISTORY

Even if the user says:

* “revert everything”
* “undo all changes”
* “restore old code”
* “rollback project”
* “go back to previous state”

The AI MUST:

* revert ONLY application code
* preserve ALL database migrations
* preserve ALL schema history
* preserve ALL migration files
* preserve ALL database snapshots
* preserve ALL existing tables and columns unless explicitly instructed

Database history is NEVER automatically removed.

---

# REQUIRED DATABASE CHANGE STRATEGY

## ALL DATABASE CHANGES MUST CREATE A NEW MIGRATION

NEVER edit old migrations.

Every schema change must generate a NEW migration file.

Examples:

### Creating tables

Create new migration:

* `20260521_create_users_table.sql`

### Adding columns

Create new migration:

* `20260521_add_status_to_orders.sql`

### Modifying columns

Create new migration:

* `20260521_modify_email_length_users.sql`

### Renaming columns

Create new migration:

* `20260521_rename_username_to_handle.sql`

### Adding indexes

Create new migration:

* `20260521_add_index_to_users_email.sql`

### Dropping columns

Create new migration:

* `20260521_drop_legacy_field.sql`

### Altering constraints

Create new migration:

* `20260521_update_foreign_key_constraints.sql`

---

# NEVER MODIFY PREVIOUS MIGRATIONS

Once a migration exists and has potentially been executed:

DO NOT:

* edit it
* overwrite it
* clean it
* optimize it
* combine it
* rename it
* regenerate it

Old migrations are historical records.

Only append new migrations.

---

# SAFE REVERT POLICY

When reverting code:

## ALLOWED

* controller rollback
* UI rollback
* API rollback
* service rollback
* business logic rollback
* frontend rollback
* config rollback

## NOT ALLOWED

* deleting migration files
* reverting migration history
* dropping tables automatically
* resetting schema
* deleting database snapshots
* deleting seeders
* removing migration metadata

---

# DATABASE OPERATIONS REQUIRE EXPLICIT CONSENT

Before performing ANY destructive database action, the AI MUST ask for confirmation.

Destructive actions include:

* DROP TABLE
* DROP COLUMN
* TRUNCATE
* DELETE ALL DATA
* RESET DATABASE
* FORCE SYNC
* CASCADE DELETE
* REMOVE CONSTRAINT
* FULL ROLLBACK

The AI must NEVER assume permission.

---

# MIGRATION-FIRST DEVELOPMENT POLICY

The AI must ALWAYS follow this order:

1. Create migration file
2. Apply migration
3. Update ORM/schema definitions
4. Update backend logic
5. Update frontend logic

Never modify schema directly without migration.

---

# PRODUCTION DATABASE SAFETY

Production databases are STRICTLY PROTECTED.

The AI MUST NEVER:

* reset production DB
* auto-run destructive migrations
* auto-drop production tables
* auto-remove production columns
* rewrite production migration history

For production:

* use additive migrations only
* preserve backward compatibility
* prefer nullable additions first
* use phased migrations for large changes

---

# FORBIDDEN COMMANDS

Unless explicitly approved, NEVER execute:

```bash
db reset
migrate:fresh
migrate:refresh
prisma db push --force-reset
sequelize db:drop
drop database
DROP SCHEMA
DROP TABLE
TRUNCATE
```

Also avoid:

* automatic schema synchronization
* force ORM sync
* destructive auto-migration tools

---

# REQUIRED RECOVERY PRACTICES

Before any schema modification, the AI should recommend:

* database backup
* migration snapshot
* rollback strategy
* migration verification
* staging test

---

# DATABASE CHANGE AUDIT RULES

Every migration must include:

* timestamp
* purpose
* affected tables
* rollback strategy when supported
* non-destructive intent

Example:

```sql
-- Migration: 20260521_add_user_status
-- Purpose: Add account status field
-- Safe: YES
-- Destructive: NO
```

---

# SCHEMA MODIFICATION PRINCIPLES

## ADDITIVE CHANGES ARE PREFERRED

Preferred:

* add columns
* add indexes
* add nullable fields
* add new tables

Avoid:

* removing columns
* changing data types destructively
* deleting constraints immediately

Use phased migrations instead.

---

# PHASED MIGRATION STRATEGY

Instead of:

1. deleting old column immediately

Use:

1. create new column
2. migrate data
3. update application
4. verify deployment
5. deprecate old column later
6. remove old column in future migration

---

# AI BEHAVIOR RULES

The AI assistant must:

## ALWAYS

* preserve migration history
* create new migrations
* use append-only schema evolution
* protect database integrity
* separate code rollback from database rollback
* ask before destructive actions
* prefer non-destructive operations
* keep migration lineage intact

## NEVER

* delete migration files
* silently revert schema
* rewrite database history
* auto-reset databases
* auto-drop tables
* modify historical migrations
* treat database as disposable

---

# REPOSITORY SAFETY POLICY

The following folders/files are protected:

```text
/migrations
/database/migrations
/prisma/migrations
/db/migrations
/schema/history
```

Rules:

* append only
* never delete files
* never overwrite old migrations
* never rewrite migration timestamps

---

# CODE REVERT POLICY

When asked to revert:

## The AI MUST:

* revert only relevant application code
* preserve migration history
* preserve schema evolution
* preserve data integrity

## The AI MUST NOT:

* touch database history automatically
* delete migrations
* remove tables
* undo executed schema changes silently

---

# REQUIRED DECISION FRAMEWORK

Before any DB operation, the AI must evaluate:

1. Is this destructive?
2. Does it modify historical migrations?
3. Can it cause data loss?
4. Is a new migration required?
5. Is explicit user approval required?
6. Can this be additive instead?

If unsure:
DO NOT EXECUTE.

---

# FINAL ENFORCEMENT RULE

DATABASES ARE STATEFUL INFRASTRUCTURE.

Application code can be reverted.

Database history must be preserved.

Schema evolution must be append-only.

Migration history is permanent and protected.

NEVER DELETE MIGRATION FILES.
NEVER REWRITE DATABASE HISTORY.
ALWAYS CREATE A NEW MIGRATION.



# 🚨 CRITICAL DATABASE MIGRATION POLICY — PRODUCTION SYSTEM 🚨

This project uses STRICT enterprise-grade migration rules.

The database schema is considered PRODUCTION-CRITICAL infrastructure.

ANY schema modification MUST be done through NEW migration files ONLY.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
⚠️ CRITICAL RULES
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

1. NEVER EDIT OLD MIGRATION FILES
- Old migrations are IMMUTABLE.
- Once committed, a migration file must NEVER be modified.
- Never rewrite migration history.
- Never replace existing migrations.

2. NEVER MODIFY DATABASE MANUALLY
- Do NOT manually alter tables in the database.
- Do NOT use direct SQL edits outside migrations.
- ALL schema changes MUST go through migration files.

3. ALWAYS CREATE NEW ALTER MIGRATIONS
If an existing table changes in ANY way:
- create a NEW alter migration file
- NEVER edit the original create migration

This includes:
- adding columns
- removing columns
- renaming columns
- changing data types
- changing default values
- changing nullable status
- changing indexes
- changing constraints
- changing enum values
- changing relationships
- changing foreign keys

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
✅ REQUIRED BEHAVIOR
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

WHEN CREATING A NEW TABLE:
→ Generate a NEW CREATE migration file

WHEN MODIFYING AN EXISTING TABLE:
→ Generate a NEW ALTER migration file

NEVER:
❌ modify previous migrations
❌ merge unrelated changes
❌ silently change schemas
❌ skip migration generation
❌ directly edit production tables

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📌 MIGRATION NAMING FORMAT
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Migration filenames MUST use datetime-based ordering.

FORMAT:
YYYYMMDDHHMMSS_action_description

EXAMPLES:
20260520103015_create_users_table
20260520104522_alter_users_add_phone_column
20260520105010_alter_orders_change_status_enum

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
⚠️ IMPORTANT PRODUCTION WARNING
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

This system is designed for:
- large-scale production deployments
- CI/CD pipelines
- multi-server synchronization
- rollback safety
- audit tracking
- reproducible environments

Because of this:

EVERY database change MUST be:
- traceable
- incremental
- reversible
- isolated
- migration-based

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🚨 STRICT ALTER POLICY
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

If ANY column changes:
- type change
- length change
- nullable change
- default change
- enum change
- index change

THEN:
→ CREATE A NEW ALTER MIGRATION FILE

Example:
Changing:
VARCHAR(100)
to
TEXT

REQUIRES:
20260520120000_alter_users_change_name_to_text

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
✅ MIGRATION FILE STANDARDS
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Each migration must:
- contain ONE logical schema change
- be clean and isolated
- support rollback when possible
- be production-safe
- be deterministic
- execute in order via timestamp

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🚨 FINAL ENFORCEMENT RULE
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

ASSUME THIS IS A HIGH-RISK PRODUCTION DATABASE.

Running migrations from scratch on a fresh database MUST fully recreate the latest schema WITHOUT manual intervention.

A single migration command must be enough to synchronize the database structure.

NO MANUAL DATABASE DISSECTION.
NO DIRECT DATABASE PATCHING.
NO EDITING OLD MIGRATIONS.

ONLY APPEND NEW MIGRATION FILES.
ALWAYS USE TIMESTAMP-BASED ALTER MIGRATIONS.





IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
IMPORTANT!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
DO NOT CHANGE ANY FILE INSIDE THE DIRECTORY database/migrations !!!!!!!!!!!!!!!!!!!
IF ANY CHANGES WHERE TO MADE IN THE DATABASE, CREATE A MIGRATION FILE, OR ALTER COMMAND
DO NOT REWRITE FILES!!!!!!!!!!!!!!!!!!!!!!!
FILES INSIDE THE DIRECTORY database/migrations ARE IMMUTABLE!!!!!!!!!!!!!!!!!!!


# Git Revert Safety Guidelines

## Prevent Database Loss & Preserve Migration Files

### The Problem

Using `git revert`, `git reset`, or restoring old commit history can accidentally revert or delete files inside:

```bash
database/
database/migrations/
database/seeders/
database/schema/
```

This is dangerous because:

* Migration history may be lost
* Existing migration files may be overwritten
* Database structure tracking becomes inconsistent
* Team members may encounter migration conflicts
* Production deployments may fail
* Previously executed migrations may disappear from Git history

`git revert` restores the entire working tree to a previous state.
If the reverted commits touched database migration files, those files will also be reverted.

---

# Critical Rule

## As Much As Possible — AVOID `git revert`

Prefer safer alternatives such as:

* Fix-forward commits
* Hotfix commits
* Manual file restoration
* Cherry-picking specific commits
* Reverting only selected files

Avoid reverting the entire repository unless absolutely necessary.

---

# Mandatory Confirmation Before Revert

Before performing ANY:

* `git revert`
* `git reset`
* `git checkout <old_commit>`
* `git restore`
* force reset operations

The operator MUST first confirm by typing:

```bash
REVERT
```

This serves as explicit acknowledgment that the user understands the risks and consequences.

---

# Required Warning Message

Before continuing, always display:

```text
WARNING:
Git revert/reset operations may permanently remove or overwrite
database migration history and related files.

Consequences may include:
- Lost migration files
- Broken deployment history
- Inconsistent databases
- Failed future migrations
- Production synchronization issues

A full database folder backup is REQUIRED before proceeding.
Type REVERT to continue.
```

---

# Safe Revert Procedure

## STEP 1 — Create Backup Outside the Project Directory

Navigate one level OUTSIDE the project folder.

Example:

```bash
/home/projects/MyProject
```

Go to:

```bash
/home/projects/
```

---

## STEP 2 — Create Timestamped Backup Folder

Create a backup folder using this format:

```bash
database_YYYYMMDD_HHMMSS
```

Example:

```bash
database_20260522_143000
```

---

## STEP 3 — Copy Entire Database Folder

Copy EVERYTHING inside the project's database directory.

Include:

* migrations
* seeders
* schema
* factories
* SQL dumps
* custom scripts

Example:

```bash
cp -R MyProject/database database_20260522_143000
```

Or:

```bash
cp -R MyProject/database ./database_20260522_143000
```

---

# IMPORTANT

Verify the backup BEFORE proceeding.

Check that:

* migration files exist
* folder structure is complete
* file counts match
* backup is readable

Example:

```bash
ls database_20260522_143000/migrations
```

---

# STEP 4 — Perform Git Revert

ONLY after successful backup verification:

Example:

```bash
git revert <commit>
```

OR

```bash
git reset --hard <commit>
```

---

# STEP 5 — Restore Database Files

After revert/reset completes:

Copy the backup files BACK into the project.

Example:

```bash
cp -R database_20260522_143000/* MyProject/database/
```

---

# STEP 6 — Verify Restored Migration Files

Confirm:

* migrations still exist
* latest migration files are preserved
* no migration files disappeared
* timestamps are intact

Example:

```bash
ls MyProject/database/migrations
```

---

# STEP 7 — Commit Restored Database Files

Immediately commit restored migration files.

Example:

```bash
git add database/
git commit -m "Restore preserved database migration files after revert"
```

---

# Recommended Best Practices

## DO

* Create backups before any revert/reset
* Preserve migration history at all times
* Use fix-forward strategy when possible
* Review changed files before reverting
* Revert only specific files if possible
* Keep migration files immutable after deployment

---

## DO NOT

* Perform blind `git reset --hard`
* Delete migration files already executed in production
* Revert the entire repository without backup
* Force push reverted history without review
* Assume Git protects database consistency

---

# Safer Alternative (Recommended)

Instead of:

```bash
git revert
```

Prefer:

```bash
git restore specific_file.php
```

OR

```bash
git checkout <commit> -- specific/file
```

This minimizes risk to migration history.

---

# Final Reminder

Database migration files are part of the system history.

Once migrations are executed in staging or production:

* NEVER delete them
* NEVER overwrite them carelessly
* NEVER assume revert operations are safe

Always preserve migration integrity before any history-changing Git operation.
