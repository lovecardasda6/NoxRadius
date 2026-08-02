# Technical Walkthrough: SMS Bulk Send, Phone Formats & Message Templates

**Timestamp:** 2026-08-02 07:50:00 UTC
**Module:** System / SMS Gateway

## Summary

Extended the SMS Gateway module with three capabilities: **bulk sending** (one compose, many recipients), **phone format normalization** (local `09XXXXXXXXX` and international `+639XXXXXXXXX` inputs normalize to a canonical `+639XXXXXXXXX` before sending), and **reusable SMS templates** (saved message bodies selectable from the Compose Message form and manageable with full CRUD).

## Purpose

Make the SMS module practical for real broadcast use: send a single notice to many subscribers at once, accept whichever phone format staff are used to typing, and let teams standardize message wording through reusable templates.

## Scope

- Database: new `sms_templates` table (migration `20260802075000_create_sms_templates_table.sql`)
- Helper: `helpers/sms_gateway.php` (phone normalization + template CRUD helpers)
- Page: `pages/sms-gateway/index.php`
- AJAX: `ajax/sms-gateway/send.php` (bulk), `ajax/sms-gateway/template_save.php`, `ajax/sms-gateway/template_delete.php`
- JS: `assets/js/crud.js` (`CRUD.initSmsGateway`)
- Tests: `tests/test_sms_gateway_bulk_20260802_074600.php`, `tests/test_sms_gateway_templates_20260802_075000.php`

## Technical Details

### Phone normalization (`sms_normalize_phone`)
- Strips spaces, dashes, parentheses and dots.
- `09XXXXXXXXX` (11 digits) → `+639XXXXXXXXX` (drop the leading `0`, prepend `+63`).
- `9XXXXXXXXX` (10 digits) → `+639XXXXXXXXX`.
- `639XXXXXXXXX` (12 digits) → `+639XXXXXXXXX`.
- `+639XXXXXXXXX` and other valid `+?[0-9]{7,15}` numbers pass through unchanged.
- `sms_parse_recipients` now normalizes each line before validating, so `09171234567`, `+639171234567`, `+63 917 123 4567` and `9171234567` all collapse to the same recipient (deduplicated).

### Bulk sending (`ajax/sms-gateway/send.php`)
- Reads a `recipients` field (with a backward-compatible `recipient` fallback), splits on newlines/commas/semicolons, normalizes, validates (`+?[0-9]{7,15}`), and requires at least one valid number.
- Loops `sms_gateway_send()` per recipient, writing one `sms_logs` row and aggregating sent/failed counts and per-recipient failure details.
- Writes a single bulk audit entry; returns `{success, message, total, sent, failed, failures}`.
- Keeps the existing guards: `sms_gateway.manage`, CSRF, 160-char message limit, gateway configured + enabled.

### Templates
- Schema: `sms_templates` (`template_name` VARCHAR(100), `body` VARCHAR(160), `is_active`, full audit + soft-delete column set per Section 17).
- Helpers: `sms_templates_list()`, `sms_template_get($id)`, `sms_template_save($data, $id = 0)`, `sms_template_delete($id, $remarks)`.
- Page: a **SMS Templates** card (DataTable with incremental `#` column, name, body, status badge, Use / Edit / Delete actions gated by `$canManage`) and an add/edit modal (name, body with live 160-char counter, active switch). The Compose Message card has a **Use Template** dropdown and per-row Use buttons that pre-fill the message box.
- AJAX: `template_save.php` and `template_delete.php` both require `sms_gateway.manage` + CSRF, validate input, enforce the 160-char body limit, perform soft delete, and write audit entries (`add` / `update` / `delete`).

### JS (`CRUD.initSmsGateway`)
- `#recipients` live counter, `#templateSelect` change → fill message, `.btn-use-template` → fill message, `#template_body` counter, add/edit modal fill, `#smsTemplateForm` submit via `crudPost` to `template_save.php`, `.btn-delete` soft-delete via `template_delete.php`, partial-failure results shown with a warning toast.

### Permissions
- Unchanged: `sms_gateway.view` gates the page, `sms_gateway.manage` gates compose, config save, send, and all template CRUD. Read-only users see templates but no compose form or management actions.

## Files Modified

- Created: migration, `ajax/sms-gateway/template_save.php`, `ajax/sms-gateway/template_delete.php`, 2 tests, 5 docs
- Modified: `helpers/sms_gateway.php`, `ajax/sms-gateway/send.php`, `pages/sms-gateway/index.php`, `assets/js/crud.js`, `tests/test_sms_gateway_20260802_071610.php` (assertions updated for the new field/validation text), `project-init/structure.md`

## Database Impact

- New table `sms_templates` (migration applied, non-destructive)
- `sms_logs` now records one row per recipient for bulk sends (append-only by convention)

## API Impact

- Extended `ajax/sms-gateway/send.php` to accept a recipient list and return bulk counts/failures
- New POST endpoints (JSON): `ajax/sms-gateway/template_save.php`, `ajax/sms-gateway/template_delete.php`

## Infrastructure Impact

- CDN assets only (unchanged); outbound HTTP to the gateway URL; PHP 8.1 `file_get_contents` stream context

## Risks

- Bulk sends loop sequentially per recipient (no queue); large batches are sent in one request — a future enhancement could batch or queue
- Duplicate phone numbers within one compose are deduplicated to avoid double-sending
- Template bodies share the 160-char SMS limit

## Rollback Considerations

- Revert application files via git; the migration is additive and stays applied (immutable history)

## Testing Performed

- `php -l` clean on all touched PHP files
- `tests/test_sms_gateway_bulk_20260802_074600.php` — 34 assertions (parsing/normalization/dedupe, failures summary, mock gateway sends, endpoint guards)
- `tests/test_sms_gateway_templates_20260802_075000.php` — 55 assertions (normalization matrix, template DB round-trip incl. soft delete + audit columns, page/AJAX/JS wiring, migration contents)
- `tests/test_sms_gateway_20260802_071610.php` — 72 assertions, updated for the new recipients field/validation text, all passing
- Full suite re-run: no regressions (pre-existing `BASE_URL` env test failures unrelated)

## Compatibility Notes

- PHP 8.1, PDO MySQL, Bootstrap 5.3, DataTables 1.13, jQuery 3.7
- MySQL-first; migration uses MySQL syntax (SQLite translation layer remains a stub)

## Future Considerations

- Test-connection button, per-module gateway selection, encrypted stored secrets
- Template variables/placeholders (e.g., `{name}`, `{due_date}`) resolved per recipient
- Queued/async bulk delivery with progress reporting
