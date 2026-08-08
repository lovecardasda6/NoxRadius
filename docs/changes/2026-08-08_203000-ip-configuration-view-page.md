# Change — IP Configuration: Dedicated View Page

- **Date:** 2026-08-08
- **Change ID:** NXR-20260808-203000
- **Type:** Enhancement (Main / Internal / IP Configuration)
- **References:** NXR-20260808-191500 (initial module), NXR-20260808-201500 (IP range fields)

## Summary

The **View** (eye) action in the **Main > Internal > IP Configuration** tab now opens
a dedicated page, `pages/main/ip-config-view.php`, instead of the in-page view modal.
The page shows CIDR Notation, IP Range From/To, Notes, and created/updated timestamps,
with a **Back to Internal** button and an **Edit** button (manage users) that returns
to the list with the edit modal auto-opened for that record. The `ipConfigViewModal`
and its JS were removed.

## Files Created

- `pages/main/ip-config-view.php`
- `docs/feature/changelog/internal/change_log_20260808_203000.md`

## Files Modified

- `pages/main/internal.php` — view button is now a link to `ip-config-view.php?id=…`;
  the `ipConfigViewModal` block was removed.
- `assets/js/crud.js` — removed the view-modal handlers; added auto-open of the edit
  modal when the page loads with `?tab=ip-config&edit=<id>`.
- `project-init/structure.md`.
- `tests/test_internal_ip_config_20260808190000.php` — replaced view-modal assertions
  with view-page assertions.

## Migrations Added

- None.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None. The view modal is removed; View now navigates to a page. Edit flow is unchanged
  (modal), reachable from the list or via the view page's Edit button.

## Security Implications

- **Positive:** the view page is guarded by `internal.view` and redirects to the list
  when the record id is missing or soft-deleted. No new endpoints added.

## Rollback Requirements

- Revert the view button to a modal trigger and restore the removed modal/JS.

## Verification

- `php -l` clean on `pages/main/internal.php`, `pages/main/ip-config-view.php`.
- `php tests/test_internal_ip_config_20260808190000.php` — 90 passed, 0 failed.
- Regression: sidebar categories 90/90.

## Follow-ups

- Issue and Milestone tab CRUD once fields are defined.
- CIDR / IP format validation helper.
