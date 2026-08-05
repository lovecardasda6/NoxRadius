# Change — ONU Authorize Page

- **Date:** 2026-08-05
- **Change ID:** NXR-20260805-100000
- **Type:** New feature (Networks)
- **References:** NXR-20260804-120000

## Summary

Added an "Authorize" action to the Waiting Auth page that opens a new authorization page, letting the user tag the detected ONU to a subscriber and set zone, VLAN, internet plan, NAP, NAP port, and remarks/notes.

## Files

- **Created:** `database/migrations/20260805100000_add_vlan_and_authorization_to_subscriber_onu.sql`, `pages/networks/onu-authorize.php`, `ajax/networks/onu_authorize.php`, `tests/test_onu_authorize_20260805100000.php`
- **Modified:** `pages/networks/waiting-auth.php` (added Action column with Authorize button; DataTables columnDefs and empty-state colspan updated)

## Details

- `subscriber_onu` gains `vlan`, `authorized_at`, `authorized_by` (new migration).
- Authorization page is guarded by `networks.view`; the AJAX endpoint by `subscribers.manage` + CSRF.
- Endpoint validates subscriber/OLT/ONU/zone/plan/NAP/VLAN range, rejects already-authorized ONUs and already-tagged subscribers, persists the mapping (with authorization timestamp/author), updates subscriber zone/plan/NAP/port, and writes an audit log.
- Waiting Auth page now shows an "Authorize" button (or "Authorized" label) per unmapped ONU, gated by `subscribers.manage`.

## Verification

- `php -l` clean on all three changed/created PHP files.
- Migration applied; `SHOW COLUMNS FROM subscriber_onu` confirms `vlan`, `authorized_at`, `authorized_by`.
- `tests/test_onu_authorize_20260805100000.php` — 34 passed, 0 failed.
- Regression suites green: waiting-auth (24), subscribers (175), olt (73).

## Notes

- Audit `action` ENUM has only `add`/`update`/`delete`; the endpoint logs `update` and carries the event in the description.
