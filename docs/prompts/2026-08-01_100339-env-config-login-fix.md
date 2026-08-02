# Prompt — Environment (.env) Configuration & Login Fix

**Timestamp:** 2026-08-01 10:03:39 UTC
**Change ID:** NXR-20260801-100339

`login.php` throws `Fatal error: Uncaught Error: Undefined constant "BASE_URL"` at line 13. Please create an `.env` file and fix the configuration loading so the error is resolved.
