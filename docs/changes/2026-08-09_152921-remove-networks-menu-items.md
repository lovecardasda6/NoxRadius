# Change — Remove Networks Menus (IP Pool, VLANs, Waiting Auth)

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-152921
- **Type:** Change (Navigation)
- **References:** NXR-20260801-095435 (sidebar categories)

## Summary

Removed the **IP Pool**, **VLANs** and **Waiting Auth** entries from the
**Networks** category of the sidebar. The underlying pages, AJAX endpoints and
routes still exist (direct URLs and in-page links, e.g. the Monitoring page's
Waiting Auth tab, continue to work); only the sidebar menu entries were removed.

## Files Created

- None (no migrations).

## Files Modified

- `templates/partials/sidebar.php` — deleted the `ip-pool`, `vlans` and
  `waiting-auth` menu entries from the Networks section.
- `tests/test_sidebar_categories_20260801_095435.php` — "sidebar has IP Pool"
  changed to assert the menu is hidden.
- `tests/test_vlans_20260805130000.php` — sidebar assertions changed from
  "has VLANs / links vlans.php" to "hides VLANs / does not link vlans.php".
- `tests/test_waiting_auth_20260804120000.php` — sidebar assertions changed
  from "has Waiting Auth / links waiting-auth.php" to "hides Waiting Auth /
  does not link waiting-auth.php".

## Migrations Added

- None.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- Menus removed; direct URLs and the Monitoring page's Waiting Auth tab link
  still function (no page/route deletion).

## Security Implications

- None; the permission guards on the removed menus are gone, but the pages
  themselves keep their `networks.view` / `networks.manage` guards.

## Rollback Requirements

- Re-add the three menu entries to `sidebar.php` and restore the original test
  assertions.

## Verification

- `php -l templates/partials/sidebar.php` clean.
- Sidebar-related regression: sidebar_categories 90, vlans 36, waiting_auth 24,
  networks_nodes 56, monitoring_authorized_tab 50 — all green.

## Change Log

See `docs/feature/changelog/navigation/change_log_20260809_152921.md`.
