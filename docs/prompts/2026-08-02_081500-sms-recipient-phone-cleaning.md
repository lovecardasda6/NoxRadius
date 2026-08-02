# Prompt — SMS Recipient Phone Number Cleaning

**Timestamp:** 2026-08-02 08:15:00 UTC
**Change ID:** NXR-20260802-081500
**References:** NXR-20260802-075000 (SMS bulk + templates), NXR-20260802-074600

Clean the contact numbers entered in the SMS compose form so spaces and dashes are removed before sending.

- Spaces and dashes inside a single number must be stripped (e.g. `0917-123-4567`, `0917 123 4567`).
- Numbers pasted space-separated on one line (e.g. `09099575101 09926330882`) must be treated as separate recipients instead of being merged into one invalid number.
- The existing SMS gateway tests must never delete or overwrite the real `sms_gateway_config` row or the `sms_logs` / `audit_logs` / `sms_templates` data.

## Work Performed

1. Enhanced `sms_parse_recipients()` in `helpers/sms_gateway.php`: each line is trimmed and normalized (spaces/dashes/parens/dots stripped); if the cleaned line is not a valid number, the line is split on whitespace and each token is normalized and validated.
2. Updated the recipients helper text on `pages/sms-gateway/index.php` to say spaces/dashes are ignored and spaces separate numbers.
3. Made the three SMS test files non-destructive: replaced `DELETE FROM sms_gateway_config / sms_logs / audit_logs / sms_templates` with `START TRANSACTION ... ROLLBACK` so real data is preserved even if a test fails.
4. Fixed template-count assertions to be relative (`$baseCount + N`) so pre-existing templates do not break them.
5. Added `tests/test_sms_gateway_phone_cleaning_20260802_081500.php` (17 assertions) covering the new cleaning behavior.
6. Verified: all SMS tests pass (72, 34, 55, 17) and the user's live `sms_gateway_config` row (id 14) plus all `sms_logs` rows remain untouched after running the suite.
7. Created this change's timestamped documentation set (per append-only rule).
