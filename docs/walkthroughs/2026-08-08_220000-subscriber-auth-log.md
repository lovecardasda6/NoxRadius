# Walkthrough — Subscriber Authentication Log

## Summary

Added an **Authentication Log** tab to the subscriber profile page
(`pages/subscribers/view.php?id=<id>`). The tab shows the subscriber's recent RADIUS
post-authentication attempts sourced from the `radpostauth` table.

## Purpose

When a subscriber cannot connect or credentials fail, support staff need to see the
raw RADIUS authentication attempts — whether `Access-Accept` (login succeeded) or
`Access-Reject` (login failed) — and when they happened. This gives a quick, factual
answer instead of guessing from the ONT link state alone.

## Scope

- New `auth` tab in the subscriber profile tab set.
- `radpostauth` query filtered by the subscriber's PPPoE username (latest 100 rows).
- Table with date/time, username, result badge, and class.

## Technical Details

- **Data source:** the FreeRADIUS `radpostauth` table (created by
  `20260801110557_create_freeradius_schema.sql` and aligned by
  `20260808150000_align_freeradius_schema.sql`), which records one row per auth
  attempt: `username`, `reply`, `authdate`, `class`. The row also carries the
  audit/soft-delete columns added by `20260801111752_add_record_audit_columns.sql`,
  so the query filters `deleted_at IS NULL`.
- **Query** (in `pages/subscribers/view.php`, next to the existing `radacct` query):
  ```sql
  SELECT id, username, reply, authdate, class
  FROM radpostauth
  WHERE username = :u AND deleted_at IS NULL
  ORDER BY id DESC
  LIMIT 100
  ```
- **Tab wiring:** `$profileTabs` now includes `'auth'`; a nav button `#tab-auth`
  points to `#pane-auth`. The existing `reloadWithTab()` keeps the tab after saves.
- **Display:** rows show `#` (1-based position), date/time formatted `d/m/Y H:i:s`
  (fractional seconds truncated), the username, a badge (`success` when the reply
  contains "Accept", otherwise `danger`), and the optional class. The `pass` column is
  intentionally never selected or displayed.
- Empty state: "No authentication attempts recorded for this subscriber yet."

## Files Modified

- Modified: `pages/subscribers/view.php`
- Test maintenance: `tests/test_subscribers_20260803122703.php`

## Database Impact

- None (read-only feature).

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. Read-only display; credentials are not exposed.

## Rollback Considerations

- Remove the `auth` tab button, pane, query, and test assertions.

## Testing Performed

- `php -l` clean on `pages/subscribers/view.php`.
- `php tests/test_subscribers_20260803122703.php` — 181/181 assertions pass.
- Regression: subscriber link status 27/27, subscriber auth type 44/44, internet
  plans 196/196, OLT 74/74.
- Known unrelated: `test_subscribers_radius_push_20260808000000.php` has 2 pre-existing
  failures (IPoE `Calling-Station-Id` never written by `radius_push`).

## Compatibility Notes

- Tabs are still server-rendered; deep links such as
  `view.php?id=43&tab=auth` open the Authentication Log directly.

## Future Considerations

- Session-level detail (pair auth attempts with `radacct` sessions by time/username).
- Optional date range filter for large logs.
