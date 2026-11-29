# Technical walkthrough — 2026-11-29_133502 — Long-offline wait-auth exclusion

## Summary

Adjusted `monitoring_is_long_offline()` so an ONU in the `wait_auth` state is not
classified as Long Offline, even when its last state change is older than the
7-day cutoff.

## Purpose

`wait_auth` means the ONU is present on the PON but has not completed
authentication. Treating it as “long offline” mixed two different conditions and
inflated the Long Offline filter with ONUs that are physically reachable. Those
rows now remain visible under All, Online (no), and the LOS / Wired Down filter
(no) but are excluded from Long Offline, and the operator sees the
`Waiting Auth` offline cause instead.

## Scope

- `helpers/monitoring.php` — one guard in `monitoring_is_long_offline()`.
- `tests/test_crm_subscriber_monitoring_20261129_132823.php` — added direct and
  filter-level regression coverage for the `wait_auth` state.
- No page markup, query, permission, migration, or database change.

## Technical Details

```php
$state = strtolower(trim((string) ($row['link_state'] ?? '')));
if ($state === 'online' || $state === 'wait_auth' || $state === '') {
    return false;
}
```

The rest of the helper is unchanged: it reads `link_last_change`, falls back to
`link_last_seen`, parses it with `DateTimeImmutable`, and compares against the
7-day cutoff.

Because `monitoring_filter_rows()` delegates the `long_offline` filter to this
helper, the exclusion applies to the Authorized tab filter and to the filter
count badges in one place.

## Files Modified

- `helpers/monitoring.php`
- `tests/test_crm_subscriber_monitoring_20261129_132823.php`

## Files Created

- This walkthrough, plus the matching change, history, and change-log records.

## Database Impact

None.

## API Impact

None.

## Infrastructure Impact

None.

## Risks

- If a future canonical state replaces `wait_auth`, the guard must be updated in
  the same place.
- `wait_auth` rows with no timestamp are still excluded, which is the intended
  behavior.

## Rollback Considerations

Remove `wait_auth` from the guard and remove the two new test checks. No database
rollback required.

## Testing Performed

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l helpers\monitoring.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l tests\test_crm_subscriber_monitoring_20261129_132823.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_crm_subscriber_monitoring_20261129_132823.php
python -m unittest discover -s tests -p "test_*.py"
python -m module_map_app validate
```

Results:

- Both PHP files lint clean.
- CRM monitoring test: all 54 checks passed, including
  `long offline excludes waiting-auth rows`.
- Python discovery: 37 tests passed.
- Live map validation: 384 modules, 6 entries, 25 connections, 0 problems.

## Compatibility Notes

The existing Main Monitoring page is unchanged. The CRM Monitoring page keeps its
current markup and filters; only the classification of `wait_auth` rows changed.

## Future Considerations

If the client wants a dedicated `Waiting Auth` filter, add it to
`monitoring_filter_views()` and the filter label map rather than reusing
`long_offline`.
