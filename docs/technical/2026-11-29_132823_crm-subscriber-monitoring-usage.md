# Usage guide — 2026-11-29_132823 — CRM subscriber monitoring

## Open the page

Use the sidebar:

```text
CRM → Monitoring
```

Direct path:

```text
/pages/subscribers/monitoring/index.php
```

## Permissions

| Capability | Permission |
|---|---|
| View the monitoring page | `networks.view` |
| Open a subscriber profile link | `subscribers.view` |
| Poll all OLTs | `networks.manage` |

Permissions are read from the existing database-driven role configuration.

## Tabs

### Authorized

Shows subscriber-mapped ONUs with:

- Account ID and subscriber name
- MAC address and serial
- OLT and PON/ONU identity
- OLT status and derived offline cause
- RADIUS session status
- Latest authentication result
- Disconnect time
- ONU RX and OLT RX when online
- Subscriber and ONU view actions

Filters:

```text
?view=all
?view=online
?view=long_offline
?view=high_reading
?view=los_wired
```

Invalid values fall back to `all`.

### Unauthorized

Shows polled ONUs with no subscriber mapping and links to the existing
`pages/networks/unauthorized-onu-view.php` detail page.

## RADIUS behavior

- Active session: `radacct.acctstoptime IS NULL`.
- Latest authentication result: newest `radpostauth` row for the username.
- PPPoE uses `pppoe_username`; future IPoE uses the normalized MAC through
  `freeradius_username()`.
- Mismatch badges highlight OLT/RADIUS disagreement.

## Verification

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_crm_subscriber_monitoring_20261129_132823.php
python -m unittest discover -s tests -p "test_*.py"
python -m module_map_app validate
```

Expected results:

- PHP test: all checks passed.
- Python discovery: 37 tests passed.
- Map validation: 0 problems.

## Notes

This is a read-only page. Tagging, removal, and ONU authorization remain on the
existing Networks pages.
