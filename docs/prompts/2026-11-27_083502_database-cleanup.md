# Full Prompt Conversation — Safe Database Cleanup

Timestamp: `2026-11-27_083502`

## User requests

1. `can you delete the record subscribers`
2. Clarification answer: `Delete subscriber DB records`
3. Final scope answer: `please clean the project of records, except for the admin login`
4. Final confirmation: `Safe cleanup (Recommended)`

## Safety process

- The destructive scope was confirmed twice before execution.
- A full pre-cleanup SQL backup was created first.
- Foreign key checks were disabled only for the cleanup transaction, then restored.
- No migration file was edited, deleted, or rewritten.
- Only the `admin` user was preserved; non-admin users were removed.

## Result

- 24 data tables were cleared.
- 4 non-admin users were deleted.
- Admin login (`admin`, id `1`) remains active.
- Core master/config data, roles, permissions, migrations, and backup records were preserved.
- A cleanup audit entry was recorded with a valid enum action.

## Backup

```text
resources/uploads/backups/noxradius_20261127_003522_mysql.sql
```

## Note

The dashboard still displays hardcoded demo KPIs and subscriber names because those values are not database-backed. This cleanup did not change application code or screenshots.
