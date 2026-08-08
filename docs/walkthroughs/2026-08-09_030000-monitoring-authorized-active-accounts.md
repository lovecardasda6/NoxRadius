# Walkthrough — Monitoring Authorized Tab: Active Accounts with Polled ONU Mapping

- **Timestamp:** 2026-08-09 03:00:00 (UTC+8)
- **Change ID:** NXR-20260809-030000
- **Type:** Feature (Networks / Monitoring)

## Summary

The Monitoring page's **Authorized tab now lists only `active` subscriber
accounts** (suspended / disconnected accounts are routed to the Unauthorized
tab), and each active subscriber is displayed with the **polled ONU list mapped
onto the profile**. The mapping keys on the **ONT serial** (`subscriber_onu.ont_serial`
→ `onu_link_status.ont_serial`, serial-first) with the **ONU serial** (PON port /
ONU index) as fallback when no serial is stored. Each mapped row carries the
**live state**, the **optical info** (`ONU_Rx` / `OLT_Rx` dBm) and the **Dying
Gasp** deregist reason.

## Purpose

- Show every active subscriber account in the Authorized tab first, regardless
  of whether an ONU is currently polled.
- Map each account to its polled ONU by the fixed ONT serial (falling back to
  PON/ONU slot), so the subscriber profile reflects the real OLT state.
- Surface the state badge, optical readings, and the dying-gasp / power-off
  deregist reason in the row.

## Scope

- `pages/main/monitoring.php` — Authorized query restricted to active accounts;
  Unauthorized routing keeps only active-account ONUs out of the Authorized tab.

## Technical Details

- The Authorized query now filters `s.status = "active"` (previously
  `s.status IN ("active", "suspended")`).
- ONU mapping keeps the serial-first join: `subscriber_onu` is resolved to its
  current polled `onu_link_status` row by `ont_serial`, with a PON/ONU slot
  fallback for serial-less rows (unchanged from NXR-20260809-014000).
- The Unauthorized tab's authorized-account filter now accepts only
  `subscriber_status === 'active'`; ONUs mapped to suspended or disconnected
  subscribers appear in the Unauthorized tab so no polled device is lost.
- Rendered columns already carry state (colored badge via `olt_state_color`),
  optical info (`onu_rx` / `olt_rx`), and the deregist reason (`Dying Gasp` /
  `Power Off`).

## Files Modified

- `pages/main/monitoring.php` — active-only Authorized query, active-only
  Unauthorized routing, updated comments/empty-state text.

## Database Impact

- None (read-only change; no schema or data migration).

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. Suspended accounts no longer appear in the Authorized tab; their ONUs
  appear in the Unauthorized tab with the subscriber name + suspended badge.

## Rollback Considerations

- Restore `s.status IN ("active", "suspended")` in the Authorized query and the
  `in_array(... ['active','suspended'])` routing check in the Unauthorized loop.

## Testing Performed

- `php -l` clean on `pages/main/monitoring.php`.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — **41 passed,
  0 failed** (now asserts active-only filter and active-only Unauthorized
  routing, plus the serial-first mapping, state/optical/dying-gasp columns).
- Regression: `tests/test_onu_map_by_serial_20260808_212500.php` — 26 passed,
  0 failed.

## Compatibility Notes

- MySQL/SQLite portable (`s.status = "active"` is standard SQL).

## Future Considerations

- Optionally add a status filter (active / suspended / all) to the Authorized
  tab header for operators who want suspended accounts back in the main view.
