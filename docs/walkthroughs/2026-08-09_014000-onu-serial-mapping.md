# Walkthrough — ONU Subscriber Mapping is Serial-First (VSOL)

- **Timestamp:** 2026-08-09 01:40:00 (UTC+8)
- **Change ID:** NXR-20260809-014000
- **Type:** Feature / Fix (Networks / Subscribers)

## Summary

Subscriber-to-ONU mapping now keys on the **ONT serial number** as the stable
identity instead of `(pon_port, onu_index)`. On VSOL OLTs the PON port and ONU
index are dynamic — when an ONU is deleted from the OLT and re-added it lands on
a new index, so index-only joins scramble subscriber link status, alerts, and
live optical data. The ONT serial never changes, so serial-first matching is
correct even after slot changes.

The poller upsert was rewritten to be serial-aware so a serial that reappears at
a new slot is relocated (old row deleted, displaced occupant removed), keeping
exactly one `onu_link_status` row per serial at its current slot. Live optical
and timestamp data still use the index-based `fetchOnuInfo()` model, but the
serial is resolved to the ONU's current index first via a live poll.

## Purpose

- Prevent scrambled subscriber link status / alerts / live data when an ONU is
  deleted from the OLT and re-added at a different index.
- Keep `subscriber_onu` mapping valid across slot changes without manual
  re-tagging.
- Self-heal legacy rows that already carry duplicate/case-variant serials.

## Scope

- Mapping joins: LOS subscribers, waiting-auth, subscriber view, ONU alerts
  (offenders), sidebar LOS badge, monitoring page.
- Live optical/timestamp: `onu-info.php`, `onu-authorize.php`, `onu_live_fetch.php`.
- Poller data integrity: `olt_upsert_link_status()`.
- Database: new composite index on `onu_link_status (olt_id, ont_serial)`.

## Technical Details

- `olt_upsert_link_status()`: normalizes serials to uppercase; when a serial
  reappears at a new slot it is relocated (old row deleted, displaced occupant
  deleted) so exactly one row per serial exists at its current slot.
- `olt_link_status_by_serial()`: case-insensitive DB lookup of the current
  `onu_link_status` row by serial.
- `olt_resolve_live_onu_by_serial(array $olt, string $serial, ?object $driver)`: polls
  the OLT, finds the ONU row whose serial matches, returns current pon/index
  (driver injected for tests).
- Serial-first joins keep a PON/index fallback for serial-less rows.
- `onu_alert_resolve_recovered()` qualifies row lookup by serial first
  (`WHERE olt_id = :olt AND ont_serial = :serial ORDER BY id DESC LIMIT 1`).
- Live endpoints accept `ont_serial` and resolve to the current index before
  calling `fetchOnuInfo($ponPort, $onuIndex)`; `onu-info.php` exposes
  `window.NX_ONU_SERIAL` and sends `ont_serial` in the live-fetch POST.
- Mapping links (monitoring View/Map, waiting-auth authorize, onu-info) pass
  `&ont_serial=` so resolution never depends on a possibly-stale index.

## Files Modified

- `helpers/olt.php` — serial-aware upsert, `olt_link_status_by_serial`,
  `olt_resolve_live_onu_by_serial`.
- `ajax/networks/onu_live_fetch.php` — serial→index resolution before live fetch.
- `pages/networks/onu-info.php`, `pages/networks/onu-authorize.php` — serial-first
  row resolution + serial-aware tagging.
- `pages/main/monitoring.php` — serial-first join; View/Map/JS links pass
  `ont_serial`.
- `pages/networks/los-subscribers.php`, `pages/networks/waiting-auth.php`,
  `pages/subscribers/view.php` — serial-first joins.
- `helpers/onu_alert.php` — offender join + recovered resolve by serial.
- `templates/partials/sidebar.php` — LOS badge count serial-first join.
- `project-init/structure.md` — new test entry.

## Files Created

- `database/migrations/20260809010000_add_onu_link_status_serial_index.sql`
- `tests/test_serial_mapping_20260809013000.php`

## Database Impact

- Migration `20260809010000_add_onu_link_status_serial_index.sql` (applied):
  `ALTER TABLE onu_link_status ADD INDEX idx_link_serial (olt_id, ont_serial);`.
- No column/table changes; `subscriber_onu.ont_serial` was already UNIQUE +
  indexed (`uq_sub_onu_serial`, case-insensitive utf8mb4_unicode_ci).
- `onu_link_status` storage still records PON/index only in open `onu_alerts`
  rows (unchanged); recovery lookup is now serial-qualified.

## API Impact

- `ajax/networks/onu_live_fetch.php` accepts `ont_serial` in addition to the
  existing `olt_id`/`pon_port`/`onu_index` fields; when provided the serial is
  resolved to the current index first.
- `pages/networks/onu-info.php` accepts `?ont_serial=` for row resolution.
- No removed/renamed endpoints.

## Infrastructure Impact

- None (no deployment/environment changes; poller flow unchanged).

## Risks

- A serial present on the OLT but never polled has no `onu_link_status` row;
  resolution then falls back to supplied index or reports "not found" (existing
  behavior).
- Custom `subscriber_check`/`internet_plan_check` attributes still win over
  defaults in the radcheck merge (unchanged precedence).

## Rollback Considerations

- Revert the serial-first WHERE clauses in the listed pages/helpers, remove the
  serial-resolution calls in the live endpoints, and drop index
  `idx_link_serial`. No migration rollback for code-level changes (index is
  additive and safe to keep).

## Testing Performed

- `tests/test_serial_mapping_20260809013000.php` — 37 passed, 0 failed (serial
  move, displaced occupant, fallback join, alert resolve at new slot, live
  resolver).
- Regressions: `test_subscriber_onu_serial` 20/20, `test_los_subscribers_map`
  30/30, `test_waiting_auth` 25/25, `test_olt_onu_status` 95/95,
  `test_sms_blast_tracking` 51/51, `test_onu_authorize` 39/39, link-status
  time-fields 16/16, rx-power 10/10.
- Dry-run (transaction, rolled back) against the real seed OLT confirmed the
  legacy duplicate pair `FHTT99D176D0` (id 7) / `FHTT99d176d0` (id 8) collapses
  to a single uppercase row at the current slot after one upsert.

## Compatibility Notes

- Backward compatible: PON/index fallback retained for rows without a serial.
- `subscriber_onu.ont_serial` remains the mapping key; old rows with index-only
  data still resolve by PON/index.

## Future Considerations

- The seed OLT's legacy duplicate serial will self-heal on the next auto-poll.
- Consider adding `ont_serial` to `onu_alerts` open rows so alert history is
  serial-addressable end to end.
