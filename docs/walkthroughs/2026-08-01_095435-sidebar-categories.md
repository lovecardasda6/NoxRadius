# Technical Walkthrough: Categorized Sidebar Navigation

**Timestamp:** 2026-08-01 09:54:35 UTC
**Module:** Navigation / Layout

## Summary

Replaced the flat sidebar with a categorized, grouped navigation: Dashboard, Main, Masterfile, CRM, Networks, Finance & Transactions, Inventory, Ticket, and System. Every menu item now has a target page; modules without real functionality render a shared "under construction" placeholder.

## Purpose

Give operators a logical, role-aware navigation tree matching the product structure and make every menu item clickable, while keeping permission filtering from the existing authorization model.

## Scope

- Layout: `templates/partials/sidebar.php` (self-contained nav definition), `templates/placeholder.php` (shared placeholder page)
- Pages: 18 new placeholder pages under `pages/` (main, masterfile, crm/subscribers, live-maps, networks, finance, inventory, tickets, departments, reports)
- Modified: `dashboard.php`, `pages/branches/index.php`, `pages/employees/index.php`, `pages/audit/index.php` (removed per-page `$nav` arrays)
- Assets: `assets/css/dashboard.css` (group nav styles, placeholder icon), `assets/js/dashboard.js` (collapsible groups + state persistence)

## Technical Details

### Nav data model
- Nav is now defined once inside `sidebar.php` using `BASE_URL` absolute links, so it works from any page depth without relative-path fiddling
- Two entry shapes:
  - Flat link: `['page' => 'dashboard', 'label' => 'Dashboard', 'href' => BASE_URL.'/dashboard.php', 'icon' => '...', 'permission' => null]`
  - Group: `['section' => 'Networks', 'icon' => '...', 'items' => [ ... ]]`
- Optional `permission` key filters items via `auth_can()`; groups with zero visible children are skipped entirely
- The active page opens its parent group (via `$activePage`), e.g. visiting `pages/branches` auto-expands System and highlights Branch

### Collapsible groups
- `dashboard.js` `initNavGroups()` wires `[data-group-toggle]` buttons to toggle `.open` on the parent `.nav-group`
- State is persisted per-group in `localStorage` (`nx-nav-<group>`), like the theme toggle
- CSS hides `.nav-group-children` unless the group has `.open`

### Placeholder pages
- `templates/placeholder.php` provides a complete page shell (auth guard, sidebar, topbar, "under construction" card)
- Each placeholder page sets `$pageTitle`, `$activePage`, `$placeholderIcon`, `$placeholderDescription` then includes the template, keeping pages to ~8 lines

### Permission behavior (unchanged)
- `admin` sees everything; `staff` sees branch/employee/audit under System; `viewer` sees branch/employee only (audit hidden). Placeholder modules have no `permission` key and are visible to all authenticated users.

## Files Modified

- Created: `templates/placeholder.php`, 18 placeholder pages, `tests/test_sidebar_categories_20260801_095435.php`, docs
- Modified: `templates/partials/sidebar.php`, `dashboard.php`, `pages/branches/index.php`, `pages/employees/index.php`, `pages/audit/index.php`, `assets/css/dashboard.css`, `assets/js/dashboard.js`, `project-init/structure.md`

## Database Impact

None. Navigation is static/configuration-driven; no schema changes.

## API Impact

None. No new endpoints.

## Infrastructure Impact

CDN assets only (unchanged). Sidebar renders server-side; group collapse is client-side.

## Risks

- Nav is duplicated logic-free but centralized in one file; future modules must be added there
- Placeholder pages are intentionally minimal and will be replaced as modules are built
- localStorage state is per-browser; fine for typical single-user operators

## Rollback Considerations

- Revert sidebar/placeholder/JS/CSS changes; pages keep `$activePage` which the old sidebar also read, so reverting the partial restores the flat nav
- Old per-page `$nav` arrays are gone; a git revert of the affected pages restores them

## Testing Performed

- `php -l` on all touched PHP files — clean
- `tests/test_sidebar_categories_20260801_095435.php` — 95 assertions passing (nav structure, all groups/items, placeholder pages + activePage, removal of per-page nav, JS/CSS hooks)
- Manual render smoke test for admin/staff/viewer roles confirms permission filtering and auto-expanded active group

## Compatibility Notes

- PHP 8.1 (no `array_any`/8.4+ functions), Bootstrap 5.3, Bootstrap Icons, jQuery 3.7

## Future Considerations

- Add a "Collapse all" control and sub-section badges (e.g., open-ticket counts)
- Introduce server-side permission-driven nav metadata (database table) if modules grow
- Replace placeholders module-by-module (Subscribers, Networks, Ticket, Finance, Inventory)
