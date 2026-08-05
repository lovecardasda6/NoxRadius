# Change — Authorize Page Subscriber Search by Account ID

- **Date:** 2026-08-05
- **Change ID:** NXR-20260805-140000
- **Type:** Enhancement (Networks)
- **References:** NXR-20260805-100000

## Summary

The Subscriber field on the ONU Authorize page can now be searched and selected by subscriber name or Account ID (`100000 + id`), matching the Account ID displayed on the Subscriber profile.

## Files

- **Modified:** `ajax/subscribers/search.php` (Account ID matching + returns `account_id`), `pages/networks/onu-authorize.php` (datalist shows Account ID, selection matches name or Account ID), `tests/test_onu_authorize_20260805100000.php`

## Details

- Search endpoint matches `s.id = <numeric term> - 100000` when the term looks like an Account ID, and returns `account_id` per result.
- Page datalist options display the Account ID and the selection readout shows `ACCT-<id>`; resolution works for name or Account ID input.
- Only untagged subscribers are still returned.

## Verification

- `php -l` clean on both changed PHP files.
- `tests/test_onu_authorize_20260805100000.php` — 37 passed, 0 failed.
- Regression: subscribers (175), vlans (37) all green.