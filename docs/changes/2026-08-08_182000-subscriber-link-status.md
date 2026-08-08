# Change — Subscriber Link Status on Subscribers Page

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-182000
- **Type:** Feature (Subscribers)
- **References:** NXR-20260808-005054 (all-onus monitoring walkthrough)

## Summary

The Subscribers list page now shows each subscriber's live ONT link status — Online or
Offline, and for offline the reason (power outage / LOS / unknown). The mapping is done
by **ONT Serial**: the subscriber's `subscriber_onu.ont_serial` is matched against the
latest `onu_link_status` row carrying that serial.

## Files Modified

- `pages/subscribers/index.php` — query now left-joins `subscriber_onu` and the latest
  `onu_link_status` row per serial; new `Link Status` column renders the colored state
  badge (reusing `olt_state_label` / `olt_state_color`), a muted ONT serial, and a
  tooltip with raw state and last-seen.

## Files Created

- `tests/test_subscriber_link_status_20260808_182000.php`

## Migrations Added

- None. Reuses the existing `subscriber_onu` and `onu_link_status` tables.

## Config Changes

- None.

## Dependencies Changed

- `pages/subscribers/index.php` now requires `helpers/olt.php` for the state label/color
  helpers.

## Breaking Changes

- None. Purely additive read-only column.

## Security Implications

- None. Page remains guarded by `subscribers.view`; no new input surface.

## Rollback Requirements

- Remove the Link Status column and the serial joins from the page query.

## Verification

- `php -l` clean on `pages/subscribers/index.php`.
- `php tests/test_subscriber_link_status_20260808_182000.php` — 27 passed, 0 failed
  (includes a DB test proving the latest-per-serial mapping and the power/LOS reason
  labels).
- `php tests/test_subscribers_20260803122703.php` — 175 passed, 0 failed (regression).

## Follow-ups

- Link the badge to the subscriber view page's Network Mapping card.
- Add summary counts (online / power / LOS) to the page header.
