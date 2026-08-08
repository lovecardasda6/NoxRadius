# Walkthrough — OLT ONU Status Alerts

## Summary

A cron job polls the ONU status of all active OLTs every **5 minutes** (default,
configurable). When an ONU is found **offline due to LOS** (`offline_los` state,
or a deregist reason matching `Onu Los`), NoxRadius raises a new alert that is
sent to an admin-configured **webhook** (Telegram / messaging API / any script),
optionally via **SMS**, and stored in an in-app alert log with resolve tracking.

## Purpose

The operator asked for automatic monitoring: "cron job to pull OLT ONU Status
every 5 minutes; if any Offline Session like LOS Detected, send an alert." The
previous workflow required manual polling and manual eyeballing of the
Monitoring page. This feature automates detection and notification for LOS
outages, which are the most common fiber dropout cause.

## Scope

- New `onu_alerts` + `onu_alert_config` tables.
- New alert engine helper (`helpers/onu_alert.php`).
- New cron script `cron/olt_onu_status.php`, registered in the Cron Jobs module.
- Admin settings card + alert log table on the Cron Jobs page.
- Webhook (Bearer-secret JSON POST) and optional SMS delivery, plus in-app log.

## Technical Details

### Schema

- `onu_alerts`: one row per alert, FK to `olt_devices`/`subscribers`, stores
  `pon_port`, `onu_index`, `ont_serial`, `state`, `raw_state`,
  `deregist_reason`, `message`, `status` (`open`/`resolved`), `sent_at`,
  `resolved_at`, `resolve_reason`, plus record-audit/soft-delete columns.
- `onu_alert_config`: single-row settings table (`webhook_url`,
  `webhook_secret`, `webhook_enabled`, `sms_enabled`, `alert_recipients`,
  `trigger_states`, `poll_interval_minutes`, `message_prefix`), seeded with one
  default row via the migration.

### Alert engine (`helpers/onu_alert.php`)

- `onu_alert_config()` — loads settings; missing rows fall back to defaults.
- `onu_alert_offenders()` — joins `onu_link_status` → `olt_devices` (active,
  non-deleted) and reports ONUs whose state is in `trigger_states` or whose
  `last_deregist_reason` matches `%los%`. Excludes rows already open for that
  ONU, and excludes states that are not "offline" categories.
- `onu_alert_open_for_onu()` / `onu_alert_create()` — dedup: at most **one open
  alert per ONU**. Creating an alert when one is open returns `0`.
- `onu_alert_resolve_recovered()` — auto-resolves open alerts when the ONU is
  `online` or no longer present in `onu_link_status`.
- `onu_alert_tick()` — one run: polls every `is_active = 1` OLT via
  `olt_refresh_device()`, evaluates offenders, creates new alerts (and sends
  webhook/SMS), then resolves recovered alerts. Returns a summary array
  (`olts_polled`, `alerts_created`, `alerts_resolved`).
- `onu_alert_list()` / `onu_alert_open_count()` — power the alert log table and
  the open-alert badge.

### Delivery

- **Webhook** — JSON POST to `webhook_url` with
  `Authorization: Bearer <webhook_secret>` (when set). Payload: event
  `onu_offline`, severity `critical`, `message`, `olt`, `onu`, `subscriber`,
  `detected_at`. Fails gracefully (logged, non-fatal) if sending fails or no URL
  is configured.
- **SMS** — via existing `helpers/sms_gateway.php`
  (`sms_gateway_send()`), logged to `sms_logs`. Recipients come from
  `alert_recipients`, validated with `sms_parse_recipients()`. SMS text is capped
  at 160 characters.
- **In-app log** — the alert row is always created; delivery failures do not
  prevent the alert from being recorded.

### Cron job

- `cron/olt_onu_status.php` runs `onu_alert_tick()` in a loop, sleeping
  `poll_interval_minutes * 60` seconds between runs; supports `--once`.
- Registered in `helpers/cron_jobs.php` as `olt_onu_status` (schedule
  "Every 5 minutes"), so it appears in the Cron Jobs registry and the Run Now
  button (`ajax/cron-jobs/run.php`) works.

### UI (`pages/cron-jobs/index.php` + `assets/js/crud.js`)

- **OLT ONU Alert** card below the Ping Monitor card:
  - Config form `#onuAlertConfigForm`: webhook URL + secret + enabled switch,
    SMS enabled switch, recipients textarea, poll interval (minutes), trigger
    state checkboxes, message prefix.
  - Open-alert badge (`onu_alert_open_count()`).
  - `#onuAlertsTable` DataTable with incrementing `#` column (first column):
    status badge, OLT (code/IP), PON / SNU, subscriber (link to subscriber
    view), ONU state (`olt_state_label`/`olt_state_color`), deregist reason,
    detected/resolved timestamps, and actions (message detail + resolve with
    reason).
- `CRUD.initOnuAlert()` handles the config form submit, the alert detail
  SweetAlert, and the resolve confirm (reason prompt) — all through the new AJAX
  endpoints with `NX_CSRF`.

## Files Modified

- New: `helpers/onu_alert.php`, `cron/olt_onu_status.php`,
  `ajax/cron-jobs/onu_alert_config_save.php`,
  `ajax/cron-jobs/onu_alert_resolve.php`,
  `tests/test_olt_onu_status_20260808230000.php`,
  `database/migrations/20260808230000_create_onu_alerts_and_config.sql`.
- Modified: `helpers/cron_jobs.php`, `pages/cron-jobs/index.php`,
  `assets/js/crud.js`.

## Database Impact

- One append-only migration creating two tables + a default config row. No
  existing table is altered. All alert writes go through the new tables only.

## API Impact

- New AJAX endpoints: `ajax/cron-jobs/onu_alert_config_save.php` (POST,
  `cron_jobs.manage`, CSRF) and `ajax/cron-jobs/onu_alert_resolve.php` (POST,
  `cron_jobs.manage`, CSRF). Both use `json_response()` and `audit_log()`.
- Outbound webhook: HTTPS/HTTP POST JSON, Bearer auth when secret configured.

## Infrastructure Impact

- A scheduler/OS service should run `cron/olt_onu_status.php` (or the CLI with
  `--once`) every N minutes; the script itself can also be run as a long-running
  daemon since it self-sleeps per `poll_interval_minutes`.

## Risks

- Low. Polling reuses the existing telnet refresh path (`olt_refresh_device`);
  failures are caught and do not crash the loop.
- Webhook URL validation on save (`FILTER_VALIDATE_URL`, max 500 chars); SMS
  recipients validated; trigger states intersect with the canonical state list.

## Rollback Considerations

- Remove the card/JS/registry entries and the new files; the migration file must
  stay (append-only) but the tables can be left in place.

## Testing Performed

- `php -l` clean on all new/modified PHP files.
- `php tests/test_olt_onu_status_20260808230000.php` — **95 passed, 0 failed**,
  covering: migration + tables/columns, helper function presence, cron registry
  entry + script wiring, transactional scenario (fake OLT/subscriber + an
  `offline_los` ONU row) → offender detection, subscriber resolution, message +
  SMS (≤160 chars) + webhook payload build, webhook-without-URL graceful
  failure, dedup (second create returns 0), auto-resolve on recovery, manual
  resolve, config save persistence, `onu_alert_tick()` summary, list/open count,
  and page/AJAX/crud.js source assertions.
- Regression: cron-jobs 56/56, ping monitor 82/82, sidebar 90/90.

## Compatibility Notes

- Uses only the generic `db_helper.php` API (portable); the `%los%` match uses a
  double-quoted SQL string for portability.
- Works with MySQL; the SQL used is simple and portable to SQLite with minor
  tweaks (e.g. `DATE`/`LIKE` semantics are already compatible).

## Future Considerations

- Per-subscriber notification routing (currently admin-only recipients).
- Alert acknowledgement workflow with assignment.
- Webhook retry/backoff queue for delivery failures.
- Option to alert on other offline causes (e.g. `Onu Power Off`, `Onu Loss of
  Signal`) via the trigger-state checkboxes, already supported.
