# Walkthrough — Fix Subscriber Search (dropdown) & BASE_URL

- **Timestamp:** 2026-08-05 15:00:00 UTC
- **Change ID:** NXR-20260805-150000
- **Author/Agent:** AI assistant (opencode)
- **References:** NXR-20260805-140000

## Summary

Fixed the Subscriber search on the ONU Authorize page. Two problems caused "Search subscriber is not working": (1) the endpoint used a bound `LIMIT :limit` placeholder which fails in MySQL (`LIMIT '20'` → SQL syntax error), so the AJAX search returned an error and nothing rendered; (2) the page used the flaky HTML `<datalist>` widget and referenced `BASE_URL` in JavaScript without defining it, raising `ReferenceError: BASE_URL is not defined`.

## What was done

1. **`ajax/subscribers/search.php`** — fixed `LIMIT :limit` (bound param) to inline `LIMIT n` with an integer cast (the value is a hardcoded int). This is the root cause of the search failing.
2. **`pages/networks/onu-authorize.php`**:
   - Defines `window.BASE_URL` in the inline script (was missing).
   - Replaced the `<datalist>` Subscriber widget with the codebase's proven searchable-dropdown pattern (an absolutely-positioned `ul#authSubscriberList` fed by `ajax/subscribers/search.php`), with type-to-search (debounced), click-to-select, Escape to close, and outside-click to dismiss. Selection sets the hidden `subscriber_id`, and the readout shows the subscriber's Account ID.
3. **`pages/networks/waiting-auth.php`** — also defined `window.BASE_URL` (it referenced `BASE_URL` in JS for search/tag but never defined it — a latent bug).
4. Tests: `tests/test_onu_authorize_20260805100000.php` (client dropdown + BASE_URL assertions; 39 total) and `tests/test_waiting_auth_20260804120000.php` (BASE_URL assertion; 25 total) updated.

## Verification

- `php -l` clean on `onu-authorize.php`, `waiting-auth.php`, and `subscribers/search.php`.
- Functional endpoint check (name search, Account ID search, tagged exclusion) all return YES.
- `tests/test_onu_authorize_20260805100000.php` — 39 passed, 0 failed.
- `tests/test_waiting_auth_20260804120000.php` — 25 passed, 0 failed.
- Regression: subscribers (175), vlans (37) all green.

## Notes

- Inlining the LIMIT value is safe here because it is a hardcoded constant; do not reintroduce a bound placeholder for `LIMIT`/`OFFSET`.