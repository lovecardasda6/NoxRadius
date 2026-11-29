# Usage guide — 2026-11-29_135606 — CRM monitoring OLT/PON filter

## Open the page

```text
CRM → Monitoring → Authorized tab
```

Direct path:

```text
/pages/subscribers/monitoring/index.php?tab=authorized
```

## Filter by OLT and PON

1. Choose an OLT from the **OLT** select.
2. The **PON** select becomes enabled with the ports for that OLT.
3. Choose a PON or leave “All PONs”.
4. Click **Apply**.

The table, the Authorized stat tiles, the Authorized tab badge, and the status
filter badges all reflect the selection. The chip on the right shows the active
OLT/PON and `X of Y` authorized rows.

**Reset** clears the OLT/PON filter and returns the status filter to All.

## URL parameters

```text
?tab=authorized&olt=1
?tab=authorized&olt=1&pon=3
?tab=authorized&olt=1&pon=3&view=online
```

- `olt` — positive integer OLT id.
- `pon` — positive integer PON number; ignored without a valid `olt`.
- `view` — existing status filter: `all`, `online`, `long_offline`,
  `high_reading`, `los_wired`.

Invalid, zero, negative, or unknown values fall back to “All”. A PON without an
OLT is ignored.

## Matching rules

- The **live** OLT/PON reported by the OLT wins when both values are present.
- The subscriber **mapping** is the fallback when no live slot is available.
- An ONU that moved from its mapped PON is found under its live PON; the table
  shows `mapped X / Y` so the difference is visible.

## Permissions

| Capability | Permission |
|---|---|
| View the page and use the filter | `networks.view` |
| Open a subscriber profile | `subscribers.view` |
| Poll all OLTs | `networks.manage` |

The filter itself is read-only and needs no CSRF token.

## Notes

- The Unauthorized tab is not filtered.
- Inactive OLTs appear in the dropdown with an `(inactive)` label.
- A deleted OLT is not offered; rows mapped only to a deleted OLT remain visible
  when no OLT filter is active.

## Verification

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_crm_monitoring_olt_pon_filter_20261129_135606.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_crm_subscriber_monitoring_20261129_132823.php
python -m unittest discover -s tests -p "test_*.py"
python -m module_map_app validate
```

Expected: both PHP tests pass, Python 37/37, mapper 0 problems.
