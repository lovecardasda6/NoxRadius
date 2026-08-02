# Prompt — SMS Templates Table DataTables Fix

**Timestamp:** 2026-08-02 07:55:00 UTC
**Change ID:** NXR-20260802-075500
**References:** NXR-20260802-075000

Fix the DataTables error on the SMS Templates table.

- `DataTables warning: table id=smsTemplateTable - Incorrect column count.`
- Occurs on `https://noxradius.test//pages/sms-gateway/index.php`
- The cause is the empty-state `<td colspan>` row: DataTables derives column count from the first tbody row, so a single colspan cell mismatches the five `<th>` columns.
- Remove the colspan row so an empty table renders without a tbody row (DataTables uses `<thead>`), and add a friendly `zeroRecords` empty message.

## Work Performed

1. Removed the `<td colspan>` empty-state row from `#smsTemplateTable` in `pages/sms-gateway/index.php`.
2. Added `zeroRecords: "No records found."` to the `CRUD.initTable` language config in `assets/js/crud.js`.
3. Verified via CLI render smoke test (5 `<th>`, 0 `<td>`, no colspan) and re-ran `tests/test_sms_gateway_templates_20260802_075000.php` (55 assertions passing).
4. Created this fix's timestamped documentation set (per append-only rule).
