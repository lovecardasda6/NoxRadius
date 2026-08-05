# Walkthrough — ONU Authorize Page

- **Timestamp:** 2026-08-05 10:00:00 UTC
- **Change ID:** NXR-20260805-100000
- **Author/Agent:** AI assistant (opencode)

## Summary

Added an "Authorize" action to the Waiting Auth page (`pages/networks/waiting-auth.php`). Clicking it opens a dedicated authorization page (`pages/networks/onu-authorize.php`) that lets the user tag the detected (unmapped) ONU to a subscriber and set zone, VLAN, internet plan, NAP, NAP port, and remarks/notes. The authorization is persisted by a new AJAX endpoint and recorded in the audit log.

## What was done

1. **`database/migrations/20260805100000_add_vlan_and_authorization_to_subscriber_onu.sql`** — adds `vlan INT UNSIGNED NULL`, `authorized_at DATETIME NULL`, `authorized_by INT NULL` to `subscriber_onu` so VLAN and the authorization timestamp/author can be stored (previously the table had no VLAN column).
2. **`pages/networks/onu-authorize.php`** — new page:
   - Guards with `auth_require_permission('networks.view')`.
   - Reads `olt_id`, `pon_port`, `onu_index` from the query string; validates the OLT and connected ONU and redirects back to Waiting Auth if invalid.
   - Stat tiles: OLT model, PON / ONU, ONT Serial, Detected time.
   - Shows an info banner if the ONU is already tagged to a subscriber.
   - Form posts to `ajax/networks/onu_authorize.php` with subscriber (search via `ajax/subscribers/search.php` datalist), zone, VLAN, internet plan, NAP, NAP port, and remarks/notes.
3. **`ajax/networks/onu_authorize.php`** — new endpoint:
   - Guards with `auth_require_permission('subscribers.manage')` + `csrf_require()`.
   - Trims inputs, validates subscriber/OLT/ONU existence, zone, plan, NAP, and VLAN range (1–4094).
   - Rejects ONUs already authorized and subscribers already tagged to another ONU.
   - Inserts `subscriber_onu` (subscriber, OLT, PON, ONU, serial, VLAN, note, `authorized_at`, `authorized_by`, `created_by`) and updates the subscriber's zone/plan/NAP/port when provided.
   - Writes an audit log entry and returns a `json_response()`.
4. **`pages/networks/waiting-auth.php`** — added an `Action` column with an "Authorize" button for unmapped ONUs (only when the user has `subscribers.manage`); mapped rows show "Authorized". Column added to the DataTables `columnDefs` (non-orderable) and the empty-state colspan bumped to 8.
5. Added `tests/test_onu_authorize_20260805100000.php` (34 assertions) covering migration contents, page guards/fields, endpoint guards/validation/audit, the Waiting Auth action column, and a functional authorize flow exercised through the real endpoint in a subprocess (transaction-wrapped, non-destructive).

## Verification

- `php -l` clean on `waiting-auth.php`, `onu-authorize.php`, and `ajax/networks/onu_authorize.php`.
- `php migration.php` applied the new migration (plus the previously-pending `20260804123000_make_subscribers_plan_id_nullable.sql`).
- `tests/test_onu_authorize_20260805100000.php` — 34 passed, 0 failed.
- Regression: `tests/test_waiting_auth_20260804120000.php` (24/24), `tests/test_subscribers_20260803122703.php` (175/175), `tests/test_olt_20260804092820.php` (73/73) all green.

## Notes

- The audit `action` column is an `ENUM('add','update','delete')`, so the endpoint logs the action as `update` (the event type is carried in the description and new_record).
- `json_response()` calls `exit()`, so the functional test invokes the real endpoint inside a subprocess and captures DB state via a state file written by a shutdown handler (transaction rolled back afterwards).
