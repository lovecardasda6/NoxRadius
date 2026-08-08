# Walkthrough — IP Configuration: Dedicated View Page

## Summary

Replaced the IP Configuration view modal with a dedicated page. Clicking the View
(eye) action in the list now navigates to `pages/main/ip-config-view.php?id=<id>`,
which shows the record details. Manage users get an **Edit** button on the page that
returns to the list with the edit modal auto-opened for that record.

## Purpose

A full page gives more room to present the record (notation, range, notes, and
timestamps) and mirrors the subscriber profile page pattern, keeping the list page
lightweight. Editing stays in the modal, reached from the list or from the view page.

## Scope

- New dedicated view page for IP configurations.
- View button in the list now links to the page.
- Removal of the `ipConfigViewModal` and its JS.
- Edit modal auto-open from the `?tab=ip-config&edit=<id>` URL.

## Technical Details

- **Page `pages/main/ip-config-view.php`:**
  - Guarded by `auth_require_permission('internal.view')`; reads `id` from the query
    string and fetches via `ip_config_get($id)`.
  - If the record is missing or soft-deleted, redirects to
    `internal.php?tab=ip-config`.
  - Layout follows the subscriber view pattern: sidebar + topbar, header with a
    **Back to Internal** link, and a card showing CIDR Notation, IP Range (combined),
    IP Range From, IP Range To, Notes, and Created/Updated timestamps.
  - For `internal.manage` users an **Edit** button links to
    `internal.php?tab=ip-config&edit=<id>`.
  - No DataTable/DataTables script dependency.
- **List `pages/main/internal.php`:** the view button became an anchor
  (`<a class="icon-btn btn-view-ip" href="ip-config-view.php?id=…">`); the
  `ipConfigViewModal` block was removed. The add/edit modal (`ipConfigModal`) is
  unchanged.
- **JS `assets/js/crud.js` (`CRUD.initInternal`):**
  - Removed the view-modal handlers (`btn-view-ip` open, `ipConfigViewEditBtn`,
    `ipConfigViewForm` submit).
  - Added auto-open: when the page URL contains `edit=<id>`, the matching
    `[data-id="<id>"]` edit button is clicked, which opens the populated edit modal.

## Files Modified

- Created: `pages/main/ip-config-view.php`
- Modified: `pages/main/internal.php`, `assets/js/crud.js`, `project-init/structure.md`
- Test maintenance: `tests/test_internal_ip_config_20260808190000.php`

## Database Impact

- None.

## API Impact

- None. No endpoints added or removed.

## Infrastructure Impact

- None.

## Risks

- Low. The page is permission-guarded and redirects unknown ids back to the list.

## Rollback Considerations

- Restore the view modal markup and JS, and revert the view button to a modal trigger.

## Testing Performed

- `php -l` clean on `pages/main/internal.php` and `pages/main/ip-config-view.php`.
- `php tests/test_internal_ip_config_20260808190000.php` — 90/90 assertions pass
  (list links to the view page, view page guard/fetch/redirect/fields/back+edit
  links, JS auto-open from URL, no view modal remnants).
- Regression: sidebar categories 90/90.

## Compatibility Notes

- The view modal is gone; direct bookmarks to `internal.php?tab=ip-config&edit=<id>`
  still work and open the edit modal. Bookmarking `ip-config-view.php?id=<id>` shows
  the record, or redirects to the list if it no longer exists.

## Future Considerations

- Add CIDR / IP format validation.
- Build Issue and Milestone tab CRUD once their fields are defined.
