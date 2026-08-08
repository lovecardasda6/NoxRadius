# Change — Subscriber Authentication Log

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-220000
- **Type:** Feature (Subscribers / Profile)
- **References:** NXR-20260801-110557 (FreeRADIUS schema)

## Summary

Added an **Authentication Log** tab to the subscriber profile page
(`pages/subscribers/view.php`). It lists the subscriber's RADIUS post-authentication
attempts from the `radpostauth` table (latest 100), showing date/time, username,
result (`Access-Accept` / `Access-Reject` badge), and class. The log is filtered by
the subscriber's PPPoE username.

## Files Created

- `docs/feature/changelog/subscribers/change_log_20260808_220000.md`

## Files Modified

- `pages/subscribers/view.php` — new `auth` tab (button + pane) and a `radpostauth`
  query keyed on `pppoe_username`; microsecond timestamps are truncated for display.
- `tests/test_subscribers_20260803122703.php` — added auth log assertions.

## Migrations Added

- None. `radpostauth` already exists (FreeRADIUS schema migration) with audit/soft
  delete columns.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None.

## Security Implications

- **Positive:** the page stays behind `subscribers.view`; the log never displays the
  `pass` field (credentials are not shown).

## Rollback Requirements

- Remove the `auth` tab and query from the view page and the test assertions.

## Verification

- `php -l` clean on `pages/subscribers/view.php`.
- `php tests/test_subscribers_20260803122703.php` — 181 passed, 0 failed.
- Regression: subscriber link status 27/27, auth type 44/44, internet plans 196/196,
  OLT 74/74.
- Note: `test_subscribers_radius_push_20260808000000.php` reports 2 pre-existing
  failures (IPoE `Calling-Station-Id` is expected but never written by
  `radius_push`); unrelated to this change.

## Follow-ups

- (Optional) fix the pre-existing IPoE `Calling-Station-Id` radcheck/radreply push.
