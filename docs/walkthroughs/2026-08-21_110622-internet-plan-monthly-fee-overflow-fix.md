# Walkthrough: Internet Plan Save — Monthly Fee Overflow Fix

**Date:** 2026-08-21

**Scope:** `ajax/items/plan_save.php` and the Internet Plan form
(`pages/items/internet-plan-form.php`).

## Symptom

Clicking **Save Plan and View** showed the generic toast
"Failed to save internet plan." Access-log triage showed three
`POST /ajax/items/plan_save.php` responses of **HTTP 500 / 54 bytes**
(`{"success":false,"message":"Database error occurred."}`) at 10:54:53,
10:54:57 and 10:55:05, while earlier saves returned 200.

## Root Cause

The user-entered **Monthly Fee exceeded the `monthly_fee DECIMAL(10,2)`
column capacity (max 99,999,999.99)**. Validation only checked
numeric + `>= 0`, so the value reached INSERT and MySQL threw:

```
PDOException: SQLSTATE[22003]: Numeric value out of range:
1264 Out of range value for column 'monthly_fee' at row 1
```

The endpoint's `catch (Throwable)` block swallowed the exception and replied
500 with no logging; jQuery's `.fail()` handler then rendered the generic
toast.

## Reproduction

CLI payload sweep against the real endpoint — every variant passed except a
huge fee, which reproduced the exact 54-byte 500 response. Direct PDO probe
confirmed the SQLSTATE above.

## Change

1. **Server validation (`ajax/items/plan_save.php`)**
   - New check after the existing fee validation:
     `(float) $monthlyFee > 99999999.99` → HTTP 200 JSON
     `"Monthly fee must not exceed 99,999,999.99."`
   - The catch block now logs
     `[plan_save] <exception class>: <message> in <file>:<line>` via
     `error_log()` (visible in Apache/PHP error logs) before responding.

2. **Client hint (`pages/items/internet-plan-form.php`)**
   - Fee input gained `max="99999999.99"` so browsers block oversized values
     before submission.

## After

- Oversized fee → clear inline-style toast message, no 500, nothing logged as
  an unknown error.
- Genuine DB failures still return the generic message but now leave a
  precise entry in the error log for diagnosis.

## How to verify

1. Create form → enter fee `99999999999`, save → toast shows
   "Monthly fee must not exceed 99,999,999.99."
2. Enter a normal fee → plan saves and redirects as usual.
3. Apache error log contains no new `plan_save` entries for case 1.

## Testing Performed

- CLI sweep re-run: overflow case now returns the friendly message; all other
  cases unchanged.
- Live HTTP replay (authenticated session): create succeeds (`success:true`),
  update succeeds with RADIUS sync payload.
- Probe rows created during diagnosis were removed; plan table restored to
  its prior contents.
- `php -l` clean on both modified files.
