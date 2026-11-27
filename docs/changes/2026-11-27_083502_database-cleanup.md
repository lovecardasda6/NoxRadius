# Safe Database Cleanup — Condensed Change Log

Timestamp: `2026-11-27_083502`
Change ID: `DB-CLEANUP-20261127-083502`

## Summary

Cleared operational and demo records from the NoxRadius database while preserving the admin login, roles/permissions, migrations, backup records, and core master/config data.

## Safety

A full backup was created before any deletion:

```text
resources/uploads/backups/noxradius_20261127_003522_mysql.sql
```

Size: 3,082,594 bytes.

## Cleared tables (24)

`audit_logs`, `cron_job_runs`, `email_logs`, `employees`, `internet_plan_reply`, `message_queue`, `onu_alerts`, `onu_link_status`, `radacct`, `radcheck`, `radpostauth`, `radreply`, `retention_interactions`, `sms_logs`, `subscriber_documents`, `subscriber_onu`, `subscriber_portal_accounts`, `subscriber_portal_users`, `subscribers`, `team_composition`, `team_members`, `team_compositions`, `tickets`, `transactions`.

Also deleted 4 non-admin users: `staff`, `viewer`, `ivan`, `jeffrey`.

## Preserved

- `users`: admin only, id `1`
- `roles`, `role_permissions`
- `migrations` (never modified)
- `db_backups`, including the new pre-cleanup backup
- Core config/master data: `branches`, `company_info`, `internet_plans`, `nas`, `nas_ppp_profiles`, `nodes`, `olt_devices`, `onu_alert_config`, `email_gateway_config`, `zones`, `vlans`, and empty config tables

## Verification

- `subscribers`: 6 → 0
- `users`: 5 → 1
- Dashboard remained authenticated and reachable after cleanup.
- Cleanup audit entry recorded.

## Important note

The dashboard still shows hardcoded sample KPIs and subscriber names because those values are rendered from front-end demo data, not the database. This cleanup did not modify application code or the previously saved screenshots.

## Files created

- `docs/prompts/raw/2026-11-27_083502_database-cleanup.md`
- `docs/prompts/2026-11-27_083502_database-cleanup.md`
- `docs/walkthroughs/2026-11-27_083502_database-cleanup.md`
- `docs/changes/2026-11-27_083502_database-cleanup.md`
- `docs/feature/changelog/database-cleanup/change_log_2026-11-27_083502.md`
- `docs/history/2026-11-27_083502_database-cleanup.md`
- `docs/technical/2026-11-27_083502_database-cleanup-guide.md`

## Database impact

Destructive data deletion; schema unchanged. No migrations were added, edited, or deleted.

## Rollback

Restore the pre-cleanup backup SQL file. Do not revert migration files.
