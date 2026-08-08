# Change — Monitoring Authorized Tab: Active Accounts with Polled ONU Mapping

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-030000
- **Type:** Feature (Networks / Monitoring)
- **References:** NXR-20260809-014000 (ONU serial-first mapping), NXR-20260808-231500 (LOS Subscribers)

## Summary

The Monitoring **Authorized tab displays all `active` subscriber accounts** and
maps the **polled ONU list** onto each profile using the **ONT serial** (with the
ONU serial / PON index as fallback). Rows surface the **state**, **optical-info**
(ONU_Rx / OLT_Rx), and the **Dying Gasp** deregist reason. Suspended and
disconnected accounts are routed to the Unauthorized tab.

## Files Created

- `docs/feature/changelog/networks/change_log_20260809_030000.md`
- `docs/walkthroughs/2026-08-09_030000-monitoring-authorized-active-accounts.md`

## Files Modified

- `pages/main/monitoring.php` — Authorized query now filters `s.status = "active"`;
  Unauthorized routing accepts only `subscriber_status === 'active'`; comments and
  empty-state text updated.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — assertions updated
  to active-only behavior.

## Migrations Added

- None.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Suspended accounts are no longer shown in the Authorized tab; their ONUs
  appear in the Unauthorized tab.

## Security Implications

- Page remains behind `auth_require_permission('networks.view')`; no new inputs.

## Rollback Requirements

- Restore `s.status IN ("active", "suspended")` in the Authorized query and the
  `in_array(... ['active', 'suspended'])` routing check in the Unauthorized loop.

## Verification

- `tests/test_monitoring_authorized_tab_20260808_210000.php` — 41 passed, 0 failed.
- Regression: `tests/test_onu_map_by_serial_20260808_212500.php` — 26 passed, 0 failed.
- `php -l` clean on `pages/main/monitoring.php`.

## Compatibility Notes

- `s.status = "active"` is standard SQL (MySQL / SQLite portable).

## Change Log

See `docs/feature/changelog/networks/change_log_20260809_030000.md`.
