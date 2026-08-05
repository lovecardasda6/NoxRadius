# Change — Fix Subscriber Search (dropdown) & BASE_URL

- **Date:** 2026-08-05
- **Change ID:** NXR-20260805-150000
- **Type:** Bug fix (Networks)
- **References:** NXR-20260805-140000, NXR-20260805-100000

## Summary

Fixed the non-functional Subscriber search on the ONU Authorize page: corrected a `LIMIT :limit` SQL error in the search endpoint, replaced the flaky datalist with the proven searchable dropdown, and added the missing `window.BASE_URL` so the AJAX calls resolve.

## Files

- **Modified:** `ajax/subscribers/search.php` (fixed `LIMIT` bound param), `pages/networks/onu-authorize.php` (BASE_URL + dropdown subscriber picker), `pages/networks/waiting-auth.php` (BASE_URL), `tests/test_onu_authorize_20260805100000.php`, `tests/test_waiting_auth_20260804120000.php`

## Details

- Search endpoint inline `LIMIT n` (integer) instead of `:limit`, fixing the MySQL SQL syntax error.
- Authorize page now uses a searchable dropdown (type-to-search via `ajax/subscribers/search.php`, click-to-select, hidden `subscriber_id`), and defines `window.BASE_URL`.
- Waiting Auth page defines `window.BASE_URL` too (previously referenced it without definition).
- Search by name or Account ID retained from NXR-20260805-140000.

## Verification

- `php -l` clean on changed PHP files.
- Functional search check (name, Account ID, tagged exclusion) returns YES for all.
- `tests/test_onu_authorize_20260805100000.php` — 39 passed, 0 failed.
- `tests/test_waiting_auth_20260804120000.php` — 25 passed, 0 failed.
- Regression: subscribers (175), vlans (37) all green.