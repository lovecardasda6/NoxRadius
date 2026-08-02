# Prompt — SMS Bulk Send, Phone Formats & Message Templates

**Timestamp:** 2026-08-02 07:50:00 UTC
**Change ID:** NXR-20260802-075000

Extend the SMS Gateway module so messages can be sent to multiple recipients at once, accept local and international phone formats, and reuse predefined message bodies.

- Allow bulk SMS: compose once, send to many recipients. Accept one number per line, or separated by commas / semicolons.
- Accept both local (`09XXXXXXXXX`) and international (`+639XXXXXXXXX`) phone formats and normalize to a canonical international format before sending.
- Add predefined SMS templates that can be selected from the Compose Message form to pre-fill the message body, and managed (add / edit / delete) from the SMS Gateway page.
- Follow existing project conventions: permission-gated page (`sms_gateway.view`), manage-gated AJAX (`sms_gateway.manage`), CSRF on all POST endpoints, audit logging, incremental `#` column on DataTables, timestamped append-only migration, PHP test script, and immutable append-only documentation.

## Work Performed

1. Created and applied migration `database/migrations/20260802075000_create_sms_templates_table.sql` (additive, non-destructive).
2. Added phone normalization (`sms_normalize_phone`) and reworked `sms_parse_recipients` to normalize + dedupe recipients.
3. Updated `ajax/sms-gateway/send.php` to parse a recipient list and send per recipient, writing one `sms_logs` row per recipient plus a bulk audit summary; returns `total`/`sent`/`failed` and per-recipient failures.
4. Added template helpers (`sms_templates_list`, `sms_template_get`, `sms_template_save`, `sms_template_delete`) to `helpers/sms_gateway.php`.
5. Updated `pages/sms-gateway/index.php`: recipients textarea with live counter, template selector in Compose Message, new SMS Templates card + table, and an add/edit template modal.
6. Created `ajax/sms-gateway/template_save.php` and `ajax/sms-gateway/template_delete.php` (soft delete + audit).
7. Added template wiring to `CRUD.initSmsGateway()` in `assets/js/crud.js`.
8. Created and ran `tests/test_sms_gateway_bulk_20260802_074600.php` (34 assertions) and `tests/test_sms_gateway_templates_20260802_075000.php` (55 assertions).
