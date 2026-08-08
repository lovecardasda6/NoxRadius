# Change — OLT ONU Status Alerts

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-230000
- **Type:** Feature (System / Cron Jobs)
- **References:** NXR-20260808-181500 (Ping Monitor), NXR-20260808-161500 (Cron Jobs module)

## Summary

Added an **OLT ONU Status Poller** cron job (every 5 minutes by default) that
polls all active OLTs, detects ONUs that went **offline due to LOS**
(`offline_los` state / `Onu Los` deregist reason), and raises an **alert** that is
sent via **webhook** (Telegram / messaging API / custom script), optionally via
**SMS**, and recorded in an **in-app alert log**. Alerts fire only on a new
offline transition (one open alert per ONU), and auto-resolve when the ONU
recovers (`online`) or is removed.

## Files Created

- `database/migrations/20260808230000_create_onu_alerts_and_config.sql` — the
  `onu_alerts` log table + `onu_alert_config` settings table (seeded with one
  default config row).
- `helpers/onu_alert.php` — alert engine (config, offender detection, message
  building, webhook/SMS sending, create/dedup/resolve/tick/list/count).
- `cron/olt_onu_status.php` — cron daemon (supports `--once`), interval from
  `onu_alert_config.poll_interval_minutes`.
- `ajax/cron-jobs/onu_alert_config_save.php` — saves alert settings.
- `ajax/cron-jobs/onu_alert_resolve.php` — manually resolves an open alert.
- `tests/test_olt_onu_status_20260808230000.php` — feature test.
- `docs/feature/changelog/cron-jobs/change_log_20260808_230000.md`
- `docs/walkthroughs/2026-08-08_230000-olt-onu-status-alerts.md`

## Files Modified

- `helpers/cron_jobs.php` — registered the `olt_onu_status` cron job (schedule
  "Every 5 minutes"), so it shows on the Cron Jobs page and supports Run Now.
- `pages/cron-jobs/index.php` — added the **OLT ONU Alert** card: settings form
  (webhook URL/secret/switch, SMS switch, recipients, poll interval, trigger
  states, message prefix), open-alert badge, and `#onuAlertsTable` DataTable
  (status, OLT, PON/SNU, subscriber, state, deregist reason, detected/resolved,
  resolve + message actions). Page now also calls `initCrud('onuAlert')`.
- `assets/js/crud.js` — added `CRUD.initOnuAlert` (config form submit, alert
  detail modal, resolve confirm with reason, `NX_CSRF`).

## Migrations Added

- `20260808230000_create_onu_alerts_and_config.sql` — creates tables + seeds the
  default config row. Safe, non-destructive.

## Config Changes

- `onu_alert_config` row: webhook/SMS disabled by default, `trigger_states`
  default `offline_los`, `poll_interval_minutes` default `5`, empty prefix.
  Recipients default to admin-only list.

## Dependencies Changed

- Reuses existing `helpers/olt.php` (`olt_refresh_device`,
  `olt_state_label`/`olt_state_color`), `helpers/sms_gateway.php`
  (`sms_gateway_config`, `sms_gateway_send`, `sms_parse_recipients`), and
  `helpers/audit.php`. No new third-party libraries.

## Breaking Changes

- None.

## Security Implications

- **Positive:** admin-only (`cron_jobs.manage`); webhook secret is sent only as
  a Bearer token in outgoing requests (never logged in plain form output); SMS
  recipients are validated with `sms_parse_recipients`; alert messages contain
  no credentials; CSRF-protected AJAX; audit logged on config save/resolve.

## Rollback Requirements

- Delete the OLT ONU Alert card + `initCrud('onuAlert')` from
  `pages/cron-jobs/index.php`, the `CRUD.initOnuAlert` block from
  `assets/js/crud.js`, the cron registry entry from `helpers/cron_jobs.php`, and
  remove the helper/cron/ajax/test files. The migration is append-only and
  should not be deleted/edited.

## Verification

- `php -l` clean on all new/modified PHP files.
- `php tests/test_olt_onu_status_20260808230000.php` — 95 passed, 0 failed
  (migration, tables/columns, helper functions, cron registry + script, offender
  detection, dedup, auto-resolve on recovery, manual resolve, config save,
  `onu_alert_tick()`, page/AJAX/crud.js wiring).
- Regression: cron-jobs 56/56, ping monitor 82/82, sidebar 90/90.

## Follow-ups

- None.

## Change Log

See `docs/feature/changelog/cron-jobs/change_log_20260808_230000.md`.
