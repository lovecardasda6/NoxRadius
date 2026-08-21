# Change — Subscriber Profile Internet Plan Dropdown Filtered by Plan Type and Active Status

- **Timestamp:** 2026-08-21 10:50:36 (UTC+8)
- **Change ID:** NXR-20260821-105036
- **Author/Agent:** ox-alpha (opencode)

## Summary

On the subscriber profile page (`pages/subscribers/view.php`), the Internet
Plan dropdown in the Network / Radius tab now only lists plans whose
`category` matches the subscriber's Plan Type (Postpaid ↔ Postpaid, Prepaid ↔
Prepaid) and that are `is_active = 1`. The sidebar quick-edit plan dropdown
shares the same filtered source. The subscriber's currently assigned plan is
always kept in the list to prevent silent plan loss on save.

## Files Created

- `docs/walkthroughs/2026-08-21_105036-subscriber-plan-dropdown-type-active-filter.md`
- `docs/changes/2026-08-21_105036-subscriber-plan-dropdown-type-active-filter.md`

## Files Modified

- `pages/subscribers/view.php` — replaced the unfiltered `$plans` query with
  category + active filtering (plan-type aware), a no-plan fallback (all
  active plans), and a current-plan safety net re-added to the result.

## Operations Performed

- Query rework in `pages/subscribers/view.php`.
- `php -l pages/subscribers/view.php` — clean.
- Live DB probe of the new query branches (Postpaid / Prepaid / inactive data)
  — expected results.

## Database Changes

- None. No migrations added or required (`internet_plans.category` and
  `internet_plans.is_active` already exist from migrations
  `20260815130000_add_category_to_internet_plans.sql` and
  `20260803122703_create_internet_plans_and_subscribers.sql`).

## API Changes

- None. `ajax/subscribers/save.php`, `ajax/subscribers/quick_update.php`, and
  `ajax/subscribers/plan_attributes.php` contracts unchanged.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. Plans that no longer appear in the dropdown were never valid for the
  subscriber's type; existing assignments remain intact and selectable.

## Security Implications

- None. Server-side save endpoints still validate plan existence; this is a
  UI-level filter on an authenticated page.

## Rollback Requirements

- Revert `pages/subscribers/view.php` to its prior state (restore the single
  unfiltered `$plans` query). No data rollback needed.

## Compatibility Notes

- Works on MySQL and SQLite; plain parameterized SQL only.
