# Technical walkthrough — 2026-11-29_142258 — Hide four sidebar menu entries

## Summary

Removed four sidebar navigation entries after a reference audit. The underlying
page files are retained so existing in-app links keep working.

## Purpose

The requested menu entries were cluttering the sidebar. The user asked for an
unused/unreferenced check before removal. The audit showed that two pages are
still referenced, so deleting page files would have broken navigation.

## Reference audit

| Menu entry | Target page | In-app references found | Decision |
|---|---|---|---|
| Main → Monitoring | `pages/main/monitoring.php` | Linked from `pages/networks/onu-info.php` | Hide menu, keep page |
| Main → High Readings | `pages/networks/high-readings.php` | No in-app link beyond sidebar | Hide menu, keep page |
| Main → Unauthorized ONU | `pages/networks/unauthorized-onu.php` and `unauthorized-onu-view.php` | Linked from `pages/subscribers/monitoring/index.php`, `pages/subscribers/monitoring/unauthorized.php`, and list/detail cross-links | Hide menu, keep pages |
| CRM → LOS Subscribers | `pages/networks/los-subscribers.php` | No in-app link beyond sidebar | Hide menu, keep page |

References in tests, docs, and module-map metadata were not counted as in-app
navigation.

## Scope

### Removed from `templates/partials/sidebar.php`

- Main → Monitoring
- Main → High Readings
- Main → Unauthorized ONU
- CRM → LOS Subscribers
- `$losBadgeCount` query
- `$unauthorizedOnuBadgeCount` query
- `nav-item-badge` markup for LOS and Unauthorized ONU

### Kept

- CRM → Monitoring (`crm-monitoring`)
- Networks → Health Monitoring
- All page files, AJAX endpoints, helpers, permissions, and CSS badge styles
- Existing inbound links from ONU Info and CRM Monitoring

## Module map reconciliation

- Removed stale sidebar nodes `nav-monitoring`, `nav-high-readings`,
  `nav-unauthorized-onu`, and `n-crm-los` from `module_map/module_map.json`.
- Retained the corresponding pages as non-sidebar nodes with `(unlinked)` names.
- Moved LOS page connections from `n-crm-los` to `page-n-crm-los-subscribers`.
- Updated `scripts/build_full_module_map.py` so future full-map builds do not
  recreate the removed menu nodes.
- Updated `module_map_app/model.py` seed so generated maps no longer seed the
  CRM LOS sidebar node.
- Regenerated `module_map/noxradius-module-map.md`.

## Files modified

- `templates/partials/sidebar.php`
- `scripts/build_full_module_map.py`
- `module_map_app/model.py`
- `module_map/module_map.json`
- `module_map/noxradius-module-map.md`
- `tests/test_menu_order_20261129_122025.php`
- `tests/test_menu_order_20261129_122025.py`
- `tests/test_module_map_app_20261129_115338.py`
- `tests/test_high_readings_20260811154914.php`
- `tests/test_olt_20260804092820.php`
- `tests/test_ticket_category_restore_20260811_160000.php`
- `tests/test_los_subscribers_map_20260808233000.php`

## Files created

- `tests/test_hidden_sidebar_menus_20261129_142258.php`
- Timestamped prompt, walkthrough, change log, change record, and history files.

## Database impact

None. No migration, schema, index, seeder, or persistent database record changed.

## API impact

None. No endpoint or permission changed.

## Security implications

Removing sidebar entries does not remove authorization checks. The retained
pages keep their existing guards:
- `pages/main/monitoring.php` — `networks.view`
- `pages/networks/high-readings.php` — `networks.view`
- `pages/networks/unauthorized-onu.php` — `networks.view`
- `pages/networks/unauthorized-onu-view.php` — `networks.view`
- `pages/networks/los-subscribers.php` — `networks.view`

The pages remain directly reachable by URL for users with the relevant
permission; only the navigation shortcuts were removed.

## Rollback considerations

Restore the four sidebar entries and the two badge query/markup blocks;
regenerate the module map. No database rollback is required.

## Testing performed

```powershell
php -l templates\partials\sidebar.php
php tests\test_hidden_sidebar_menus_20261129_142258.php
php tests\test_menu_order_20261129_122025.php
python -m unittest discover -s tests -p "test_*.py"
python -m module_map_app validate
```

Results:

- PHP lint clean.
- New hidden-menu test: 36 checks passed.
- PHP menu-order test: all checks passed.
- Python discovery: 38 tests passed.
- Map validation: 381 modules, 11 entries, 25 connections, 0 problems.
- Full PHP suite: 72 passed, 43 failed. The failures are pre-existing fixture,
  schema, and legacy markup issues; the menu-related tests updated in this
  change pass except for unrelated assertions in older tests.

## Compatibility notes

- CRM Monitoring and its OLT/PON filter are unchanged.
- Unauthorized ONU remains reachable from CRM Monitoring.
- Monitoring remains reachable from ONU Info.
- High Readings and LOS Subscribers are no longer reachable through app
  navigation, but their files remain for direct URL access or future restoration.

## Future considerations

If High Readings or LOS Subscribers must remain accessible, add a new link from a
relevant retained page instead of restoring the removed sidebar entries.
