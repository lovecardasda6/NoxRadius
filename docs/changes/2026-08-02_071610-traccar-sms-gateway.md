# Change — Traccar SMS Gateway Integration

- **Date:** 2026-08-02
- **Change ID:** NXR-20260802-071610
- **Type:** New feature (System / SMS Gateway)

## Summary

Integrated the Traccar SMS Gateway HTTP API. Added a new **SMS Gateway** menu under the **System** category with gateway configuration, SMS compose/send, and a message log.

## Files

- **New:** `database/migrations/20260802071610_create_sms_gateway_tables.sql`, `helpers/sms_gateway.php`, `pages/sms-gateway/index.php`, `ajax/sms-gateway/config_save.php`, `ajax/sms-gateway/send.php`, test, docs
- **Modified:** `helpers/auth.php`, `templates/partials/sidebar.php`, `assets/js/crud.js`, `project-init/structure.md`

## Database

- New `sms_gateway_config` and `sms_logs` tables (migration applied; additive, non-destructive)

## Verification

- `php -l` clean on all touched files
- `tests/test_sms_gateway_20260802_071610.php` — 72 assertions passing (DB, helper, HTTP request assembly via mock stream wrapper, permission/CSRF guards)
- Full suite re-run: no regressions (pre-existing `BASE_URL` env test failures unrelated)
