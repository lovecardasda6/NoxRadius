# Change — Categorized Sidebar Navigation

- **Date:** 2026-08-01
- **Change ID:** NXR-20260801-095435
- **Type:** UI/layout enhancement

## Summary

Replaced the flat sidebar with a categorized, collapsible navigation tree (Dashboard, Main, Masterfile, CRM, Networks, Finance & Transactions, Inventory, Ticket, System). Added 18 shared-template placeholder pages so every menu item is clickable, with permission filtering retained.

## Files

- **New:** `templates/placeholder.php`, 18 placeholder pages, test, docs
- **Modified:** `templates/partials/sidebar.php`, `dashboard.php`, branches/employees/audit pages, `assets/css/dashboard.css`, `assets/js/dashboard.js`, `structure.md`

## Database

None.

## Verification

- `php -l` clean on all touched files
- `tests/test_sidebar_categories_20260801_095435.php` — 95 assertions passing
- Manual render smoke test (admin/staff/viewer) confirms filtering + auto-open active group
