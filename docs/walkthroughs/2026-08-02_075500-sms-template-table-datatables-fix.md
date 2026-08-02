# Technical Walkthrough: SMS Templates Table DataTables Fix

**Timestamp:** 2026-08-02 07:55:00 UTC
**Module:** System / SMS Gateway
**References:** NXR-20260802-075000

## Summary

Fixed a DataTables `Incorrect column count` (TN/18) error on the SMS Templates table (`#smsTemplateTable`) that was raised when the table had no records.

## Purpose

With zero templates, the previous page rendered a single empty-state row containing `<td colspan="5">`. DataTables derives its column count from the cells in the first `<tbody>` row; a single `<td>` (even with colspan) was counted as one column while `<thead>` declared five, producing the TN/18 mismatch and preventing the table from initializing.

## Scope

- `pages/sms-gateway/index.php`
- `assets/js/crud.js` (`CRUD.initTable`)

## Technical Details

- The empty-state `<tr>` was removed so the tbody is built solely from the template loop. When empty, the tbody contains no rows and DataTables uses the `<thead>` to determine the column count, then displays its empty message.
- `CRUD.initTable` language config gained `zeroRecords: "No records found."`, giving every DataTable (SMS log, templates, branches, employees, audit, etc.) a friendlier empty message than the DataTables default.

## Files Modified

- `pages/sms-gateway/index.php`
- `assets/js/crud.js`

## Database Impact

- None

## API Impact

- None

## Infrastructure Impact

- None

## Risks

- Low; the change only alters how an empty DataTable is rendered

## Rollback Considerations

- Revert the two code edits; no data or migration impact

## Testing Performed

- CLI render smoke test with an empty `sms_templates` table: 5 `<th>` and 0 `<td>` in the table block, no `colspan` present
- `php -l` clean on the modified page
- `tests/test_sms_gateway_templates_20260802_075000.php` — 55 assertions passing

## Compatibility Notes

- DataTables 1.13, jQuery 3.7, Bootstrap 5.3

## Future Considerations

- None
