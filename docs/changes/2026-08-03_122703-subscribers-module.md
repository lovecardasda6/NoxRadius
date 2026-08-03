# Change — Subscribers Module (Add New Subscriber)

- **Date:** 2026-08-03
- **Change ID:** NXR-20260803-122703
- **Type:** New feature (CRM / Subscribers)
- **References:** NXR-20260801-111752, NXR-20260801-102507

## Summary

Built the CRM Subscribers module. "Add New Subscriber" now opens a dedicated page with Primary Details, Contact Information, Installation Address, Additional Information & Location, Account Details, and Network/Radius Credentials sections. Subscribers are stored with auto-generated PPPoE username + 10-digit PIN; internet plans come from a new seeded table. Status is restricted to Pending on creation.

## Files

- **Created:** `database/migrations/20260803122703_create_internet_plans_and_subscribers.sql`, `helpers/subscribers.php`, `pages/subscribers/add.php`, `pages/subscribers/edit.php`, `pages/subscribers/_form.php`, `ajax/subscribers/save.php`, `ajax/subscribers/delete.php`, `tests/test_subscribers_20260803122703.php`
- **Modified:** `pages/subscribers/index.php` (placeholder → real list), `helpers/auth.php`, `templates/partials/sidebar.php`, `assets/js/crud.js`, `tests/test_sidebar_categories_20260801_095435.php`, `tests/test_auth_audit_20260801_093649.php`, `project-init/structure.md`

## Details

- New `internet_plans` table (seeded Fiber 25/50/100/200) and `subscribers` table with record-audit/soft-delete columns and UNIQUE `pppoe_username`.
- Permissions `subscribers.view`/`subscribers.manage` added (staff: both; viewer: view). Sidebar gated.
- Auto-generated username (name-based, lowercase) and 10-digit PIN (first digit 1-9) with regenerate buttons; `subscriber_parse_dob` accepts dd/mm/yyyy.
- Save endpoint: trims inputs, validates required fields/email/DOB/lat-lng pair, checks branch/plan existence and username uniqueness, forces `status=pending` on create, writes audit add/update logs. Delete endpoint soft-deletes with remarks + audit.
- RADIUS credentials stored on the subscriber only; FreeRADIUS sync deferred (per user decision).

## Verification

- `tests/test_subscribers_20260803122703.php` — 89 assertions passing (transaction-wrapped, non-destructive).
- End-to-end `save.php` harness: valid create succeeds; missing last name, bad DOB, and duplicate username all rejected; everything rolled back after the run.
- Full suite green except the pre-existing `test_env_config` failure.
- `test_auth_audit` was also wrapped in a transaction (it had been committing 3 audit rows per run).
