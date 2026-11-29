# Technical walkthrough — 2026-11-29_132823 — CRM subscriber monitoring

## Summary

Added a read-only `CRM / Monitoring` page that displays subscriber-mapped ONU
readings from the OLT and compares them with FreeRADIUS session and
authentication state.

## Purpose

Operators need one view that answers both questions:

1. What does the OLT currently see for this subscriber ONU?
2. Is the subscriber actually online/authenticated from the RADIUS side?

The page also exposes offline cause, disconnect time, optical readings, MAC
address, and serial so field and NOC staff can diagnose mismatches without
opening separate pages.

## Scope

- New CRM Monitoring page and two tab partials.
- New pure monitoring helper.
- CRM sidebar entry.
- New PHP regression test.
- New append-only documentation.
- No database schema change, migration, seeder, or PHP API endpoint change.

## Technical Details

### Data flow

- Authorized rows come from `subscribers` joined to `subscriber_onu`, with the
  current `onu_link_status` row resolved serial-first and PON/ONU as fallback.
- Unauthorized rows come from `onu_link_status` rows that have no matching
  `subscriber_onu`.
- RADIUS identity is resolved with `freeradius_username()`, so PPPoE uses the
  PPPoE username now and future IPoE can use the normalized MAC address.
- Active sessions are fetched in one batched query from `radacct` where
  `acctstoptime IS NULL`.
- The latest authentication result per username is fetched in one batched query
  from `radpostauth`, newest first.
- Mismatch labels are derived in PHP:
  - OLT online / RADIUS offline
  - OLT offline / RADIUS online
  - OLT online / Auth rejected

### Display rules

- OLT status uses `olt_state_label()` and `olt_state_color()`.
- Offline cause is derived by `monitoring_offline_cause()`.
- ONU RX and OLT RX are rendered only when the OLT state is online.
- Disconnect time uses `last_deregist_at`; if absent, it shows the last seen
  timestamp with a `last seen` label.
- The first DataTables column is a sequential row number.
- Subscriber profile links require `subscribers.view`.
- Poll All requires `networks.manage`.

### Filters

Authorized tab filters:

- All
- Online
- Long Offline (7+ days)
- High Reading (`onu_rx > -23 dBm`)
- LOS / Wired Down

Invalid filter values normalize to `all`.

## Files Modified

- `templates/partials/sidebar.php` — added CRM Monitoring link.

## Files Created

- `helpers/monitoring.php`
- `pages/subscribers/monitoring/index.php`
- `pages/subscribers/monitoring/authorized.php`
- `pages/subscribers/monitoring/unauthorized.php`
- `tests/test_crm_subscriber_monitoring_20261129_132823.php`
- Timestamped prompt, walkthrough, change, history, and usage records.

## Database Impact

None. No migration, table, column, index, seeder, or database record was changed.

## API Impact

No new endpoint. The page reuses the existing CSRF-protected
`ajax/networks/olt_poll_all.php` action for Poll All.

## Infrastructure Impact

None. No dependency or configuration change.

## Risks

- RADIUS matching depends on `freeradius_username()` and the stored username
  format. The helper already supports the planned IPoE MAC identity.
- The page displays all subscriber-mapped ONUs, including suspended or
  disconnected subscriber accounts; this is intentional for monitoring.
- Long-offline and high-reading rules are derived at read time and are not
  persisted.
- Legacy monitoring/sidebar tests have pre-existing failures unrelated to this
  change; they are reported rather than hidden.

## Rollback Considerations

Remove the new page/helper/test, restore the previous sidebar, remove the new
append-only documentation, and remove guidelines Section 30. No database or
migration rollback is required.

## Testing Performed

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l helpers\monitoring.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l pages\subscribers\monitoring\index.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l pages\subscribers\monitoring\authorized.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l pages\subscribers\monitoring\unauthorized.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_crm_subscriber_monitoring_20261129_132823.php
python -m unittest discover -s tests -p "test_*.py"
python -m module_map_app validate
```

Results:

- All changed PHP files lint clean.
- New CRM monitoring test: all checks passed.
- Python discovery: 37 tests passed.
- Live map validation: 384 modules, 5 entries, 25 connections, 0 problems.
- Existing legacy `test_monitoring_authorized_tab_20260808_210000.php` still has
  pre-existing failures from earlier monitoring changes; no new failure was
  introduced by this page.
- Existing legacy `test_sidebar_categories_20260801_095435.php` still has
  pre-existing failures for unrelated missing/renamed sidebar items.

## Compatibility Notes

- The existing Main → Monitoring page is unchanged.
- The new page uses the existing tables and helpers.
- The mapper JSON schema is unchanged.

## Future Considerations

- Add a dedicated `monitoring.view` permission if the client wants to separate
  this page from the broader `networks.view` permission.
- Add IPoE-specific display once the client starts using it; the RADIUS identity
  helper already normalizes the MAC address.
