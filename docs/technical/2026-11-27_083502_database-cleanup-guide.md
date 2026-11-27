# Safe Database Cleanup Guide

Timestamp: `2026-11-27_083502`
Change ID: `DB-CLEANUP-20261127-083502`

## Backup location

```text
resources/uploads/backups/noxradius_20261127_003522_mysql.sql
```

The backup is a complete SQL dump of all tables before cleanup. Keep it if the demo records may be needed again.

## What was removed

- All rows in these 24 tables:
  `audit_logs`, `cron_job_runs`, `email_logs`, `employees`, `internet_plan_reply`, `message_queue`, `onu_alerts`, `onu_link_status`, `radacct`, `radcheck`, `radpostauth`, `radreply`, `retention_interactions`, `sms_logs`, `subscriber_documents`, `subscriber_onu`, `subscriber_portal_accounts`, `subscriber_portal_users`, `subscribers`, `team_composition`, `team_members`, `team_compositions`, `tickets`, `transactions`.
- Non-admin users: `staff`, `viewer`, `ivan`, `jeffrey`.

## What was kept

- Admin user `admin` (id `1`)
- `roles`, `role_permissions`
- `migrations` (untouched)
- `db_backups`
- Core config/master data: branches, company info, internet plans, NAS, nodes, OLT devices, alert config, gateway config, zones, VLANs, and empty config tables

## Restore

To restore the pre-cleanup state, import the backup SQL file into the `noxradius` MySQL database. Do not restore by editing or deleting migration files.

## Important observation

The dashboard's KPI values and active-session names are hardcoded in the front-end demo data. They still appear after the database cleanup. The saved dashboard screenshots also still contain those names. Removing them requires a separate code/screenshot change.

## Safety notes

- No table schemas changed.
- No migration history changed.
- Foreign key checks were restored after cleanup.
- Auto-increment counters were reset for cleared tables.
- A cleanup audit entry was recorded using the valid `delete` action.
