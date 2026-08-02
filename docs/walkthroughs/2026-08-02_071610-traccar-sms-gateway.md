# Technical Walkthrough: Traccar SMS Gateway

**Timestamp:** 2026-08-02 07:16:10 UTC
**Module:** System / SMS Gateway

## Summary

Added a System-level **SMS Gateway** module that integrates the Traccar SMS Gateway HTTP API. Admins and staff can store the gateway connection settings, send SMS messages to any number through the gateway, and review a message log. A new menu item **SMS Gateway** appears under the **System** category in the sidebar.

## Purpose

Let NoxRadius users send SMS notifications through a Traccar SMS Gateway (the Android gateway app, or any provider exposing the same HTTP API: `POST {url}` with an `Authorization` header and a JSON body containing `to` and `message`).

## Scope

- Database: new `sms_gateway_config` and `sms_logs` tables (migration `20260802071610_create_sms_gateway_tables.sql`)
- Helper: `helpers/sms_gateway.php`
- Auth: `helpers/auth.php` (new permissions `sms_gateway.view`, `sms_gateway.manage`)
- Layout: `templates/partials/sidebar.php`
- Page: `pages/sms-gateway/index.php`
- AJAX: `ajax/sms-gateway/config_save.php`, `ajax/sms-gateway/send.php`
- JS: `assets/js/crud.js` (`CRUD.initSmsGateway`)
- Test: `tests/test_sms_gateway_20260802_071610.php`

## Technical Details

### Schema
- `sms_gateway_config`: singleton configuration row — `gateway_name`, `gateway_url`, `auth_token`, `username`, `password`, `sms_template` (optional JSON body with `{phone}` / `{message}` placeholders), `is_active`; includes the full audit + soft-delete column set (Section 17).
- `sms_logs`: append-oriented log — `recipient`, `message`, `status ENUM('sent','failed')`, `response`, `error_message`, `sent_by`; includes audit + soft-delete columns.

### Helper (`helpers/sms_gateway.php`)
- `sms_gateway_config()`: loads the active config row.
- `sms_gateway_config_save($data)`: inserts when absent, updates in place otherwise (singleton semantics); applies `audit_add_columns` / `audit_update_columns`.
- `sms_gateway_send(array $config, string $to, string $message)`: POSTs to `gateway_url` with `Content-Type: application/json`, `Authorization: <auth_token>`, optional HTTP Basic auth (`username`/`password`), and the request body built by the template or a default `{"to":"...","message":"..."}` JSON payload. Returns `{success, response, error}`. Uses `file_get_contents` with an `http` stream context (`ignore_errors` + timeout) so it works without the cURL extension.
- `sms_gateway_build_payload($template, $to, $message)`: replaces `{phone}` / `{message}` in the configured template, or builds the default JSON body.

### Page (`pages/sms-gateway/index.php`)
- Guarded by `auth_require_permission('sms_gateway.view')`; `$canManage = auth_can('sms_gateway.manage')`.
- **Gateway Configuration** card: gateway name, URL (required), auth token (show/hide toggle), optional username/password, optional SMS template, enable/disable switch.
- **Compose Message** card: recipient phone number (required) and message (required, max 160 chars, live counter). Hidden for read-only users.
- **Message Log**: DataTable with the incremental `#` first column (Section 13), recipient, message, status badge (sent=success, failed=danger), sent-by, timestamp, and a details modal showing the gateway response / error.

### AJAX endpoints
- `ajax/sms-gateway/config_save.php`: `auth_require_permission('sms_gateway.manage')`, `csrf_require()`, validates URL, saves config, writes an audit entry (`update`).
- `ajax/sms-gateway/send.php`: `auth_require_permission('sms_gateway.manage')`, `csrf_require()`, validates recipient/message/160-char limit, refuses when unconfigured or disabled, calls `sms_gateway_send`, records an `sms_logs` row and an audit entry (`add`), and returns a JSON result.

### Permissions
- `staff`: `sms_gateway.view`, `sms_gateway.manage`
- `viewer`: `sms_gateway.view` (read-only — compose form hidden, config save / send blocked server-side)
- `admin`: wildcard

## Files Modified

- Created: migration, `helpers/sms_gateway.php`, page, 2 AJAX endpoints, test, 5 docs, `docs/feature/changelog/sms-gateway/` folder
- Modified: `helpers/auth.php`, `templates/partials/sidebar.php`, `assets/js/crud.js`, `project-init/structure.md`

## Database Impact

- New tables `sms_gateway_config` and `sms_logs` (migration applied, non-destructive)
- No existing tables touched, no destructive operations

## API Impact

- New POST endpoints (JSON responses): `ajax/sms-gateway/config_save.php`, `ajax/sms-gateway/send.php`
- Outbound: HTTP POST to the configured Traccar SMS Gateway URL

## Infrastructure Impact

- CDN assets only (unchanged); requires outbound HTTP access from the web server to the gateway URL
- PHP 8.1, `file_get_contents` stream context (cURL optional)

## Risks

- `auth_token` and `password` are stored in plain text in the database (consistent with the existing NAS `secret` handling); a future hardening migration could encrypt them
- Gateway URL / token must be kept correct; failed sends are recorded in the log and surfaced in the UI
- SMS logs grow over time; no deletion UI is provided (append-only by convention)

## Rollback Considerations

- Revert application files via git; migration is additive and stays applied (immutable history)
- A future down-migration would be a new append-only file

## Testing Performed

- `php -l` clean on all touched PHP files
- `tests/test_sms_gateway_20260802_071610.php` — 72 assertions passing, including live DB checks (tables + audit columns), config insert/update singleton behavior, payload builder, HTTP request assembly via a mock stream wrapper (POST method, Authorization header, JSON body, template body), permission/CSRF guards on endpoints, sidebar + permission wiring
- Full suite re-run: no regressions (pre-existing `BASE_URL` env test failures unrelated)

## Compatibility Notes

- PHP 8.1, PDO MySQL, Bootstrap 5.3, DataTables 1.13, jQuery 3.7
- MySQL-first; migration uses MySQL syntax (SQLite translation layer remains a stub)

## Future Considerations

- Add a "Test Connection" button that sends a test SMS to the logged-in user's configured number
- Add multiple gateway profiles and per-module selection
- Encrypt stored secrets at rest
