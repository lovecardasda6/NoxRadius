# Condensed change record — 2026-11-29_133502 — Long-offline wait-auth exclusion

**Change:** `monitoring_is_long_offline()` now returns `false` for the
`wait_auth` link state.

**Why:** ONUs waiting for authentication are reachable on the PON but not
authenticated; counting them as 7+ day offline mixed two conditions and inflated
the Long Offline filter.

**Files modified:**

- `helpers/monitoring.php`
- `tests/test_crm_subscriber_monitoring_20261129_132823.php`

**Tests:** PHP lint clean; CRM monitoring test all checks passed (54 checks);
Python discovery 37/37; mapper validation 0 problems.

**Data:** No migration, schema, index, seeder, or database record changed.

**Docs:** New append-only walkthrough, change record, history, and change log.
