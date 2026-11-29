# Technical walkthrough — 2026-11-29_135606 — CRM monitoring OLT/PON filter

## Summary

Added an OLT and PON filter to the CRM Monitoring Authorized tab. Operators can
now narrow the subscriber ONU list to one OLT and one PON port while keeping the
existing status filters, refresh behavior, and permission model.

## Purpose

The Authorized tab previously listed every subscriber-mapped ONU. On a
multi-OLT network that made it slow to answer “what is on OLT-01 PON 3?”. The new
filter answers that question directly and keeps the stat tiles and filter counts
consistent with the visible rows.

## Scope

- `helpers/monitoring.php` — input normalization, effective slot resolution,
  OLT/PON filtering, and PON option builders.
- `pages/subscribers/monitoring/index.php` — filter params, OLT options, scoped
  counts, GET filter bar, dependent PON select, URL preservation.
- `tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php` — new
  regression test.
- `tests/test_crm_subscriber_monitoring_20261129_132823.php` — tightened the
  “no mutating form” check to allow the read-only GET filter form.
- New append-only documentation and guidelines Section 32.

No change to `authorized.php` markup, the Unauthorized tab, the Main Monitoring
page, or any database object.

## Technical Details

### Data flow

1. `monitoring_normalize_olt_id()` and `monitoring_normalize_pon()` convert the
   GET values to positive integers; anything else becomes `0`.
2. A PON without a valid OLT is forced to `0`.
3. `olt_devices` is queried for all non-deleted OLTs, ordered by device code.
   Unknown OLT ids reset both filters to `0`.
4. `monitoring_pon_options_by_olt()` builds the PON map from
   `olt_devices.pon_port_count` plus any PON actually present in the authorized
   rows. Unknown PONs reset to `0`.
5. `monitoring_filter_olt_pon()` keeps rows whose effective slot matches:
   - live `live_olt_id` / `live_pon_port` when both are present;
   - otherwise `mapped_olt_id` / `mapped_pon_port`.
6. `monitoring_filter_rows()` applies the existing status filter to the scoped
   rows.
7. Authorized stat tiles, the tab badge, and the status filter badges are all
   computed from the scoped rows. The chip shows `X of Y` when a filter is
   active.

### UI

- A GET form with:
  - OLT select: “All OLTs” plus every non-deleted OLT, `(inactive)` suffix when
    applicable.
  - PON select: disabled until an OLT is selected; options for the selected OLT.
  - Apply and Reset.
  - Hidden `tab` and `view` so the current status filter is preserved.
- A small script rebuilds the PON options from `window.NX_PON_OPTIONS` when the
  OLT changes, so no AJAX request is needed.
- Refresh and every status filter link are built with `$monitoringUrl()`, which
  preserves `olt` and `pon`.

### Validation and security

- Filter values are cast to integers and never concatenated into SQL.
- No POST, no mutation, no CSRF token needed for the filter.
- Page guard remains `auth_require_permission('networks.view')`.
- Output is escaped with `htmlspecialchars()`.
- `NX_CRM_MONITORING` is defined only when missing, so the page can be rendered
  more than once in a test process.

## Files Modified

- `helpers/monitoring.php`
- `pages/subscribers/monitoring/index.php`
- `tests/test_crm_subscriber_monitoring_20261129_132823.php`

## Files Created

- `tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php`
- Timestamped prompt, walkthrough, change log, change record, history, and usage
  records.

## Database Impact

None. `database/migrations/` remains at 124 files. No schema, index, seeder, or
record was changed.

## API Impact

None. The filter is a GET request to the existing page.

## Infrastructure Impact

None.

## Risks

- Live-slot-first matching means an ONU that moved from its mapped PON is found
  under the live PON, not the old mapped PON. This matches the “from the OLT
  standpoint” intent and is visible in the table as `mapped X / Y`.
- PON options are built per OLT, so the JSON map grows with OLT count and PON
  count. At current scale this is small.
- A deleted OLT is not offered in the dropdown; rows mapped only to a deleted OLT
  remain visible only when no OLT filter is active.
- The filter runs in PHP over the already-loaded authorized rows. If the
  subscriber table grows very large, a SQL-level filter and index should be
  planned as a separate performance change.

## Rollback Considerations

Remove the helper functions, the filter bar and JS, the scoped-row variables, and
the new test; restore the original test assertion; remove the new append-only
documentation and guidelines Section 32. No database rollback required.

## Testing Performed

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l helpers\monitoring.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l pages\subscribers\monitoring\index.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l tests\test_crm_monitoring_olt_pon_filter_20261129_135606.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_crm_monitoring_olt_pon_filter_20261129_135606.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_crm_subscriber_monitoring_20261129_132823.php
python -m unittest discover -s tests -p "test_*.py"
python -m module_map_app validate
```

Results:

- All changed PHP files lint clean.
- New OLT/PON filter test: all 48 checks passed.
- Existing CRM monitoring test: all 54 checks passed.
- Python discovery: 37 tests passed.
- Live map validation: 384 modules, 7 entries, 25 connections, 0 problems.

## Compatibility Notes

- The Unauthorized tab and Main → Monitoring page are unchanged.
- The existing status filters continue to work and now preserve `olt` and `pon`.
- The page remains read-only.

## Future Considerations

- Add the same filter to the Unauthorized tab if requested.
- Consider a SQL-level filter and composite index if the authorized row count
  grows into tens of thousands.
- If IPoE changes how the live slot is stored, update
  `monitoring_effective_olt_pon()` in one place.
