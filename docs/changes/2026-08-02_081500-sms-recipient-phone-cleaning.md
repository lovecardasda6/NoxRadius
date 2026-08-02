# Change — SMS Recipient Phone Number Cleaning

- **Date:** 2026-08-02
- **Change ID:** NXR-20260802-081500
- **Type:** Enhancement + test-safety fix (System / SMS Gateway)
- **References:** NXR-20260802-075000 (bulk send + templates), NXR-20260802-074600 (bulk feature)

## Summary

Recipient phone numbers in the SMS compose form are cleaned of spaces and dashes, and numbers pasted space-separated on one line are split into separate recipients. The SMS gateway test scripts were made non-destructive (transaction-based) so running the suite can no longer delete the live `sms_gateway_config` row or the `sms_logs`, `audit_logs` and `sms_templates` records.

## Files

- **Modified:** `helpers/sms_gateway.php`, `pages/sms-gateway/index.php`, `tests/test_sms_gateway_20260802_071610.php`, `tests/test_sms_gateway_bulk_20260802_074600.php`, `tests/test_sms_gateway_templates_20260802_075000.php`
- **Created:** `tests/test_sms_gateway_phone_cleaning_20260802_081500.php`

## Details

- `sms_parse_recipients()` now falls back to splitting a non-valid line on whitespace and validating each token, so `09099575101 09926330882` becomes two recipients while `0917 123 4567` stays one.
- Compose form helper text updated to mention spaces/dashes and space separation.
- The three SMS test scripts now use `START TRANSACTION ... ROLLBACK` instead of `DELETE FROM sms_gateway_config / sms_logs / audit_logs / sms_templates`.
- Template count assertions made relative to the pre-existing row count.

## Verification

- New cleaning test: 17 assertions passing.
- Existing SMS tests: 72, 34 and 55 assertions passing.
- Post-run DB check confirmed the live gateway config (id 14, `http://192.168.1.6:8082`, active) and all message log rows are intact.
