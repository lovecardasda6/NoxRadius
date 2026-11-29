# Technical walkthrough — 2026-11-29_135931 — OLT/PON filter scoped-count checks

## Summary

Added two regression assertions to the OLT/PON filter test after the initial
implementation run:

1. The scoped Authorized count must equal the count produced by
   `monitoring_filter_olt_pon()` for the selected OLT.
2. `$authorizedTotalCount` must remain the unfiltered row count used by the
   `X of Y` chip.

No production code changed.

## Purpose

The first test run proved the filter rendered and selected the right values, but
it did not prove the stat tiles and badge counts were actually scoped. These
assertions close that gap and protect the “counts follow the filter” decision.

## Scope

- `tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php` only.
- No helper, page, query, permission, migration, or database change.

## Technical Details

After the valid-OLT render, the test compares:

```php
$expectedScopedCount = count(monitoring_filter_olt_pon($authorizedRows, (int) $olt['id']));
$authorizedCount === $expectedScopedCount;
$authorizedTotalCount === count($authorizedRows);
```

The page leaves `$authorizedRows`, `$authorizedCount`, and
`$authorizedTotalCount` in scope after the include, so the assertions use the
real render state rather than a mock.

## Files Modified

- `tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php`

## Files Created

- This walkthrough, plus the matching change and history records.

## Database Impact

None.

## API Impact

None.

## Risks

None. Test-only change.

## Rollback Considerations

Remove the two assertions. No database rollback required.

## Testing Performed

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l tests\test_crm_monitoring_olt_pon_filter_20261129_135606.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_crm_monitoring_olt_pon_filter_20261129_135606.php
```

Result: 50 checks passed, including the two new scoped-count assertions.

## Compatibility Notes

The test filename and the feature documentation timestamp remain unchanged.
This is an additive verification record.

## Future Considerations

If the Authorized tab later gets server-side pagination, replace the
`$authorizedRows` assertion with the paginated query count.
