# Walkthrough — FreeRADIUS 3.2 Database Schema

- **Timestamp:** 2026-08-01 11:05:57 UTC
- **Change ID:** NXR-20260801-110557
- **Author/Agent:** AI assistant (opencode)

## Summary

Added the standard FreeRADIUS 3.2 MySQL schema to the `noxradius` database so the application can integrate with a FreeRADIUS 3.2 server. The schema mirrors FreeRADIUS's official `mods-config/sql/main/mysql/schema.sql` and was applied through the project's append-only migration system.

## Tables created

| Table | Purpose |
| --- | --- |
| `radacct` | RADIUS accounting records (sessions, octets, start/stop times, NAS IP, framing) |
| `radcheck` | Per-user check items (e.g. `Cleartext-Password`, `Auth-Type`) |
| `radreply` | Per-user reply items (e.g. `Framed-IP-Address`) |
| `radgroupcheck` | Per-group check items |
| `radgroupreply` | Per-group reply items (e.g. pool assignment, bandwidth) |
| `radusergroup` | Maps users to groups with priority |
| `radgroupmember` | Group membership (alternative/legacy group mapping) |
| `radpostauth` | Post-authentication log (user, pass, reply, timestamp, class) |
| `radippool` | IP address pool for dynamic Framed-IP assignment |
| `nas` | NAS/RADIUS client definitions (name, shortname, type, secret, description) |

## What was done

1. Created `database/migrations/20260801110557_create_freeradius_schema.sql` following the project migration format (timestamped, Safe header, engine InnoDB, MySQL dialect per the FreeRADIUS reference schema).
2. Applied it via `migration.php` (recorded in the `migrations` table).
3. Added `tests/test_freeradius_schema_20260801_110557.php` verifying all 10 tables exist plus key columns.

## Verification

- `migration.php` — `APPLIED: 20260801110557_create_freeradius_schema.sql`.
- `SHOW TABLES` confirms all 10 tables in `noxradius`.
- `tests/test_freeradius_schema_20260801_110557.php` — 16 passed, 0 failed.

## Notes / next steps for integration

- Point FreeRADIUS `mods-available/sql` at the `noxradius` database and set dialect to `mysql`.
- Configure `raddb/sites-available/default` and `inner-tunnel` to use the SQL module.
- Populate the `nas` table with your RADIUS client secret(s) and replace the default `secret` value.
- User credentials can be inserted into `radcheck` (`Cleartext-Password`) or mapped to existing `users` records; the application may manage this in a future module.
