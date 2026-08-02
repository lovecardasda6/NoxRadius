# Change — SMS Bulk Send, Phone Formats & Message Templates

- **Date:** 2026-08-02
- **Change ID:** NXR-20260802-075000
- **Type:** Enhancement (System / SMS Gateway)

## Summary

Extended the SMS Gateway module: bulk sending to many recipients in one compose, automatic normalization of `09XXXXXXXXX` / `+639XXXXXXXXX` phone formats, and reusable predefined SMS templates (selectable in Compose Message, fully CRUD-managed).

## Files

- **New:** `database/migrations/20260802075000_create_sms_templates_table.sql`, `ajax/sms-gateway/template_save.php`, `ajax/sms-gateway/template_delete.php`, `tests/test_sms_gateway_bulk_20260802_074600.php`, `tests/test_sms_gateway_templates_20260802_075000.php`, 5 docs
- **Modified:** `helpers/sms_gateway.php`, `ajax/sms-gateway/send.php`, `pages/sms-gateway/index.php`, `assets/js/crud.js`, `tests/test_sms_gateway_20260802_071610.php`, `project-init/structure.md`

## Database

- New `sms_templates` table (migration applied; additive, non-destructive)

## Verification

- `php -l` clean on all touched files
- `tests/test_sms_gateway_20260802_071610.php` — 72 assertions passing
- `tests/test_sms_gateway_bulk_20260802_074600.php` — 34 assertions passing
- `tests/test_sms_gateway_templates_20260802_075000.php` — 55 assertions passing (DB round-trip, soft delete, audit columns, normalization matrix, endpoint/JS wiring)
- Page render smoke test via CLI: templates table, template select, modal, recipients textarea, format hint all present
- Full suite re-run: no regressions (pre-existing `BASE_URL` env test failures unrelated)
