# Technical Walkthrough — Safe Database Cleanup

Timestamp: `2026-11-27_083502`
Change ID: `DB-CLEANUP-20261127-083502`

## Summary

Operational and demo records were deleted from the MySQL database while preserving the admin login and core configuration needed for the application to function.

## Purpose

The user wanted the project cleaned of records, keeping only the admin login. Because this is destructive, the scope was confirmed twice and a full backup was created before deletion.

## Scope

Affected:

- Database rows in 24 operational/content tables
- Non-admin user rows
- Auto-increment counters for cleared tables

Not affected:

- Table schemas
- Migration files or history
- Application code
- Screenshot assets
- Core master/config tables

## Backup

```text
resources/uploads/backups/noxradius_20261127_003522_mysql.sql
```

Generated with the project's `db_backup_create()` helper. It contains a full SQL dump of all tables before cleanup.

## Execution

1. Loaded database and audit helpers.
2. Verified the `admin` user exists (id `1`).
3. Created the pre-cleanup backup.
4. Disabled `FOREIGN_KEY_CHECKS` for the cleanup session.
5. Deleted non-admin users inside a transaction.
6. Deleted rows from 24 target tables.
7. Restored `FOREIGN_KEY_CHECKS`.
8. Reset auto-increment counters for cleared tables.
9. Recorded an audit entry using the valid `delete` action.
10. Verified row counts and dashboard access.

## Cleared tables

`audit_logs`, `cron_job_runs`, `email_logs`, `employees`, `internet_plan_reply`, `message_queue`, `onu_alerts`, `onu_link_status`, `radacct`, `radcheck`, `radpostauth`, `radreply`, `retention_interactions`, `sms_logs`, `subscriber_documents`, `subscriber_onu`, `subscriber_portal_accounts`, `subscriber_portal_users`, `subscribers`, `team_composition`, `team_members`, `team_compositions`, `tickets`, `transactions`.

## Preserved tables with rows

`branches`, `company_info`, `db_backups`, `internet_plans`, `migrations`, `nas`, `nas_ppp_profiles`, `nodes`, `olt_devices`, `onu_alert_config`, `role_permissions`, `roles`, `users` (admin only), `zones`, and the new cleanup `audit_logs` entry.

## Database impact

Destructive row deletion. No schema changes. No migration files changed.

## API impact

None.

## Risks

- The dashboard still displays hardcoded sample subscribers and KPIs because they are not database-backed.
- Previously saved screenshots still contain the old sample names.
- Restoring the backup would bring back all deleted records.

## Rollback considerations

Import `resources/uploads/backups/noxradius_20261127_003522_mysql.sql` to restore the pre-cleanup state. Do not delete or rewrite migration history.

## Testing performed

- Row counts verified after cleanup.
- Admin login preserved and session still valid.
- Dashboard page loaded successfully after cleanup.
- Cleanup audit entry confirmed.

## Compatibility notes

No code or dependency changes. The database driver remains MySQL.
