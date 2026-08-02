# Technical Walkthrough: SMS Recipient Phone Number Cleaning

**Timestamp:** 2026-08-02 08:15:00 UTC
**Module:** System / SMS Gateway
**References:** NXR-20260802-075000

## Summary

Contact numbers entered in the SMS compose form are now cleaned of spaces and dashes, and numbers pasted space-separated on a single line are split into separate recipients. The SMS gateway tests were also made non-destructive so they can no longer delete the live gateway configuration or message/audit/template records.

## Purpose

Recipients are often pasted from contact lists in formats such as `0917-123-4567`, `0917 123 4567`, or several numbers on one line separated by spaces (`09099575101 09926330882`). The parser previously stripped spaces and dashes inside a single number correctly, but a line holding two space-separated numbers was merged into one long invalid value and silently dropped. Additionally, the SMS gateway test scripts issued `DELETE FROM sms_gateway_config`, `sms_logs`, `audit_logs` and `sms_templates`, which wiped the user's real configuration and history when the suite ran.

## Scope

- `helpers/sms_gateway.php`
- `pages/sms-gateway/index.php`
- `tests/test_sms_gateway_20260802_071610.php`
- `tests/test_sms_gateway_bulk_20260802_074600.php`
- `tests/test_sms_gateway_templates_20260802_075000.php`
- `tests/test_sms_gateway_phone_cleaning_20260802_081500.php` (new)

## Technical Details

- `sms_parse_recipients()` trims each line and runs it through `sms_normalize_phone()`, which strips `[\s\-().]`. If the cleaned line is not a valid `+?[0-9]{7,15}` number, the line is split on `/\s+/` and each token is normalized and validated independently. Valid candidates are collected and deduplicated with `array_unique`, so `0917 123 4567` still resolves to one number while `09099575101 09926330882` resolves to two.
- The compose form helper text now reads: "Bulk supported: one number per line, or separated by commas / semicolons / spaces. Spaces and dashes are ignored."
- The three SMS test scripts wrap their DB-mutating sections in `START TRANSACTION ... ROLLBACK` (replacing the prior `DELETE FROM` statements). Because MySQL rolls back on connection close, real data is protected even if a test aborts mid-run.
- Template-count assertions were changed from absolute values (`=== 2`, `=== 1`) to relative values (`$baseCount + 2`, `$baseCount + 1`) so pre-existing templates do not break the suite.

## Files Modified

- `helpers/sms_gateway.php`
- `pages/sms-gateway/index.php`
- `tests/test_sms_gateway_20260802_071610.php`
- `tests/test_sms_gateway_bulk_20260802_074600.php`
- `tests/test_sms_gateway_templates_20260802_075000.php`

## Files Created

- `tests/test_sms_gateway_phone_cleaning_20260802_081500.php`

## Database Impact

- None (no schema change). The test changes intentionally stop deleting production data.

## API Impact

- None; `ajax/sms-gateway/send.php` is unchanged and consumes the improved parser automatically.

## Infrastructure Impact

- None

## Risks

- Low. Parsing is strictly additive (more input formats accepted); nothing previously accepted is rejected.
- A line containing multiple space-separated numbers with in-number spaces (e.g. `+63 917 123 4567 0917 456 7890`) does not split into both; such lines remain invalid and are ignored, matching prior behavior.

## Rollback Considerations

- Revert the edits to `helpers/sms_gateway.php`, `pages/sms-gateway/index.php` and the test files; delete the new test file. No data or migration impact.

## Testing Performed

- `php -l` clean on all modified/new PHP files.
- `tests/test_sms_gateway_phone_cleaning_20260802_081500.php` — 17 assertions passing.
- `tests/test_sms_gateway_20260802_071610.php` — 72 assertions passing.
- `tests/test_sms_gateway_bulk_20260802_074600.php` — 34 assertions passing.
- `tests/test_sms_gateway_templates_20260802_075000.php` — 55 assertions passing.
- Post-run verification: `sms_gateway_config` still contains the live row (id 14, `http://192.168.1.6:8082`, active) and all `sms_logs` rows remain; no test rows persisted.

## Compatibility Notes

- PHP 8.1, MySQL InnoDB (transactions used by the tests are InnoDB-safe).

## Future Considerations

- The earlier request to make the `+63` prefix optional ("send even without +") was noted but not implemented in this change; it remains open pending user confirmation.
