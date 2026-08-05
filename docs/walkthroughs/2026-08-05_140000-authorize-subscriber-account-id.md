# Walkthrough — Authorize Page Subscriber Search by Account ID

- **Timestamp:** 2026-08-05 14:00:00 UTC
- **Change ID:** NXR-20260805-140000
- **Author/Agent:** AI assistant (opencode)

## Summary

Enhanced the Subscriber field on the ONU Authorize page so the operator can search and select a subscriber by name **or** Account ID. The Account ID is `100000 + subscriber.id`, matching the Account ID shown on the Subscriber profile. The field remains a searchable datalist dropdown and now surfaces the Account ID in both options and the selection readout.

## What was done

1. **`ajax/subscribers/search.php`**:
   - Added Account ID (`100000 + id`) matching: when the search term is numeric and greater than 100000, it also matches `s.id = term - 100000`.
   - Each result now includes `account_id = 100000 + id`.
2. **`pages/networks/onu-authorize.php`**:
   - Datalist options now display `name (ACCT-<id>)` and use `<account_id> - <name>` as the option value.
   - `subscriberMap` keys on the lowercased name, the Account ID string, and the full option value, so `resolveSubscriber()` resolves whether the user typed a name or an Account ID.
   - Selection readout shows the Account ID, and the placeholder now reads "Search subscriber name or account ID...".
3. **`tests/test_onu_authorize_20260805100000.php`** — added checks that the page search mentions Account ID and that the search endpoint matches by `termId`/Account ID.

## Verification

- `php -l` clean on `onu-authorize.php` and `subscribers/search.php`.
- `tests/test_onu_authorize_20260805100000.php` — 37 passed, 0 failed.
- Regression: `tests/test_subscribers_20260803122703.php` (175) and `tests/test_vlans_20260805130000.php` (37) all green.

## Notes

- The Account ID scheme (`100000 + id`) matches the Subscriber profile; keep this in sync if it ever changes.
- The search still only returns untagged subscribers (subscribers already mapped to an ONU are excluded), preserving the intended "tag an ONU to a subscriber" flow.