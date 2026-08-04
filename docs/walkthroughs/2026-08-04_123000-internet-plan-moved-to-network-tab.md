# Walkthrough — Internet Plan Moved to Subscriber Profile (Network Tab)

- **Timestamp:** 2026-08-04 12:30:00 UTC
- **Change ID:** NXR-20260804-123000
- **Author/Agent:** AI assistant (opencode)

## Summary

The "Internet Plan" field was removed from the add/edit subscriber form. A new subscriber can now be created without a plan. Internet plan assignment is performed on the subscriber profile under the **Network / Radius** tab, next to the NAP / port and ONU mapping controls.

## Why

Subscribers are often provisioned before their internet plan is decided (e.g. pre-sales or pending installation). Forcing a plan at creation time was premature. Plan assignment now belongs to the network provisioning step on the profile.

## What was done

1. **Migration `20260804123000_make_subscribers_plan_id_nullable.sql`**
   - `ALTER TABLE subscribers MODIFY plan_id INT UNSIGNED NULL DEFAULT NULL` (idempotent via `information_schema` guard).
   - Applied via `php migration.php`.
2. **`pages/subscribers/_form.php`**
   - Removed the Internet Plan select from the Account Details card; kept Client Type, Branch, and Initial Status.
   - Added a form hint: "Internet plan is assigned on the subscriber profile under the Network / Radius tab."
3. **`pages/subscribers/add.php` / `edit.php`**
   - Removed the now-unused `$plans = db_fetch_all(...)` query.
4. **`ajax/subscribers/save.php`**
   - Plan no longer required: the `$planId <= 0` hard failure became `$planId < 0` (never triggered by the form).
   - Removed `plan_id` from the shared `$data` array so updates never overwrite the existing plan.
   - On create only: `$data['plan_id'] = $planId > 0 ? $planId : null;`.
   - Plan-existence check now only runs when a plan id is supplied.
5. **`pages/subscribers/view.php` (Network / Radius tab)**
   - Added an "Internet Plan" select (`network_plan_id`, name `plan_id`) inside the existing `networkForm`, plus a badge showing the current plan name (or "No plan assigned").
6. **`ajax/subscribers/quick_update.php`**
   - The `network` case now reads optional `plan_id`, validates it against `internet_plans`, and persists it in `$after['plan_id']` (audited as part of network details).

## Verification

- `php -l` clean on all changed files.
- `tests/test_subscribers_20260803122703.php` — 175 passed, 0 failed (updated: form has no plan select, network tab has plan select, save allows planless create, save keeps plan on update, quick_update network handles plan).
- Full suite re-run: all other suites green (only pre-existing `test_env_config` 10/12 BASE_URL and `test_olt` FK-data issues remain, both unrelated).

## Notes

- The existing profile quick-edit "Change Internet Plan" modal action still works (its `plan` case is unchanged).
- `subscribers.plan_id` is nullable going forward; the subscribers list / live maps still `LEFT JOIN internet_plans`, so a null plan renders as "—".
