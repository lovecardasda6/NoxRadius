# Change — Editable PPPoE credentials in Network / Radius tab

- **Date:** 2026-08-05
- **Change ID:** NXR-20260805-170000
- **Type:** Feature (Subscribers)
- **References:** NXR-20260805-160000

## Summary

The Subscriber profile's Network / Radius tab previously showed PPPoE Username, Radius Password, and Simultaneous Use as read-only values. Users with `subscribers.manage` can now create/edit these credentials in place, with regenerate buttons for the username and password.

## Files

- **Modified:** `pages/subscribers/view.php`, `ajax/subscribers/quick_update.php`

## Details

- Replaced the read-only rows with editable inputs (username, password, simultaneous use), read-only when the user lacks `subscribers.manage`.
- Added regenerated username (based on name) and 10-digit PIN buttons.
- `quick_update.php` now validates the username (regex + uniqueness), validates simultaneous use >= 0 (default 1), and captures all three in the audit diff.
- No schema change required.

## Verification

- `php -l` clean.
- Functional subprocess test of the endpoint — 9 passed, 0 failed (save, persistence, short/invalid username rejection, auto-generation).
- DB verified intact; subscriber id=70 unchanged after the test.
- Regression: onu_authorize (39), vlans (37), olt_vlan (13) green.

## Docs

- `docs/walkthroughs/2026-08-05_170000-editable-pppoe-credentials.md`
- `docs/feature/changelog/networks/change_log_2026-08-05_170000.md`