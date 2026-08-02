# Change — SMS Templates Table DataTables Fix

- **Date:** 2026-08-02
- **Change ID:** NXR-20260802-075500
- **Type:** Bug fix (System / SMS Gateway)
- **References:** NXR-20260802-075000 (feature), reported as DataTables TN/18 error on `smsTemplateTable`

## Summary

Fixed a DataTables `Incorrect column count` (TN/18) error on the SMS Templates table that occurred when the table was empty. The previous empty-state row used a single `<td colspan="5">`, so DataTables derived one column from the first tbody row instead of the five `<th>` columns in the header.

## Files

- **Modified:** `pages/sms-gateway/index.php`, `assets/js/crud.js`

## Fix

- Removed the `<td colspan>` empty-state row from `#smsTemplateTable`; the tbody is now rendered from the template loop only, so DataTables derives the column count from `<thead>`.
- Added a friendly `zeroRecords: "No records found."` message to the shared DataTables `language` config in `CRUD.initTable`, which now appears whenever a table is empty.

## Verification

- Page render smoke test (CLI): 5 `<th>` vs 0 `<td>` in the empty table, no `colspan` present
- `php -l` clean on `pages/sms-gateway/index.php`
- `tests/test_sms_gateway_templates_20260802_075000.php` — 55 assertions passing
