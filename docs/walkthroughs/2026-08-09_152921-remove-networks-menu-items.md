# Walkthrough — Remove Networks Menus (IP Pool, VLANs, Waiting Auth)

- **Timestamp:** 2026-08-09 15:29:21 (UTC+8)
- **Change ID:** NXR-20260809-152921
- **Type:** Change (Navigation)

## Summary

The **Networks** category of the sidebar no longer shows the **IP Pool**,
**VLANs** or **Waiting Auth** menu entries. The pages they pointed to
(`pages/networks/ip-pool.php`, `pages/networks/vlans.php`,
`pages/networks/waiting-auth.php`) and their supporting AJAX endpoints are
**not** deleted — they remain reachable via direct URL and via in-page links
such as the Monitoring page's Waiting Auth tab.

## Purpose

- Reduce the Networks menu to the entries the team actually uses day-to-day.
- Keep the network tooling intact so nothing breaks by removing a route; only
  the navigation entry is hidden.

## Technical Details

### Sidebar (`templates/partials/sidebar.php`)

Removed three entries from the `'section' => 'Networks'` items array:

```php
['page' => 'ip-pool',    'label' => 'IP Pool',     'href' => BASE_URL . '/pages/networks/ip-pool.php',    'icon' => 'bi bi-hdd'],
['page' => 'vlans',      'label' => 'VLANs',       'href' => BASE_URL . '/pages/networks/vlans.php',      'icon' => 'bi bi-ethernet', 'permission' => 'networks.view'],
['page' => 'waiting-auth','label' => 'Waiting Auth','href' => BASE_URL . '/pages/networks/waiting-auth.php','icon' => 'bi bi-shield-exclamation', 'permission' => 'networks.view'],
```

No other navigation data structure was changed (the `activePage` lookup and the
permission filter loop are untouched).

### Tests

The sidebar-presence assertions in three tests were inverted to guard against
accidental reintroduction:

- `tests/test_sidebar_categories_20260801_095435.php` — "sidebar hides IP Pool".
- `tests/test_vlans_20260805130000.php` — "sidebar hides VLANs" / "sidebar does
  not link vlans.php".
- `tests/test_waiting_auth_20260804120000.php` — "sidebar hides Waiting Auth" /
  "sidebar does not link waiting-auth.php".

All other functional assertions in those tests (page guards, endpoints,
soft-delete behavior) are unchanged.

## Database Impact

- None (no migrations).

## API Impact

- None (endpoints untouched).

## Infrastructure Impact

- None.

## Risks

- Low. Navigation-only change; the removed pages keep their own permission
  guards, so a user who still has the direct URL cannot bypass access control.

## Rollback Considerations

- Re-add the three entries to the sidebar and restore the "has" assertions.

## Testing Performed

- `php -l templates/partials/sidebar.php` clean.
- `tests/test_sidebar_categories_20260801_095435.php` — 90 passed, 0 failed.
- `tests/test_vlans_20260805130000.php` — 36 passed, 0 failed.
- `tests/test_waiting_auth_20260804120000.php` — 24 passed, 0 failed.
- `tests/test_networks_nodes_20260801_102131.php` — 56 passed, 0 failed.
- `tests/test_monitoring_authorized_tab_20260808_210000.php` — 50 passed, 0 failed.

## Compatibility Notes

- No layout or permission changes elsewhere; the sidebar's existing
  `auth_can()` filtering is unchanged.

## Future Considerations

- If the VLAN / Waiting Auth workflows are ever retired entirely, the pages and
  endpoints can be removed in a follow-up change.
