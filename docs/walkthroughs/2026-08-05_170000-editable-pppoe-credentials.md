# Walkthrough — Editable PPPoE credentials in Network / Radius tab

- **Timestamp:** 2026-08-05 17:00:00 UTC
- **Change ID:** NXR-20260805-170000
- **Author/Agent:** AI assistant (opencode)
- **References:** NXR-20260805-160000

## Summary

Made the PPPoE/Hotspot Username, Radius Password and Simultaneous Use editable directly from the Subscriber profile's Network / Radius tab (previously displayed read-only). Managers can now create/change these credentials in place, with regenerate buttons for username and password.

## What was done

1. **`pages/subscribers/view.php`**:
   - Replaced the read-only `$row(...)` display of PPPoE Username, Radius Password and Simultaneous Use with editable form inputs (`name="pppoe_username"`, `name="radius_password"`, `name="simultaneous_use"`), gated by `$canManage` via the existing `$ro`/`$dis` attributes.
   - Added regenerate buttons (`btnRegenUsername`, `btnRegenPin`) reusing the existing helper logic: username is derived from first/middle/last name (`subscriber_generate_username`), password is a 10-digit PIN (`subscriber_generate_pin`).
   - Added JS generators (`genUsername`, `genPin`) mirroring the PHP helpers and wired the buttons; exposed `first_name`, `middle_name`, `last_name` in `subData`.
   - These fields are submitted with the existing `networkForm` → `ajax/subscribers/quick_update.php` (field=network) submit.
2. **`ajax/subscribers/quick_update.php`** — extended `case 'network'`:
   - Validates the PPPoE username against `/^[a-zA-Z0-9_.\-]{3,64}$/`, auto-generates when blank, and rejects duplicates on other subscribers (mirrors `ajax/subscribers/save.php`).
   - Validates Simultaneous Use as an integer >= 0 (blank defaults to 1).
   - Captures `pppoe_username`, `radius_password`, `simultaneous_use` in the before/after audit diff.

## Verification

- `php -l` clean on `view.php` and `quick_update.php`.
- Functional subprocess test of the endpoint (9 checks): save credentials, username/password/simultaneous_use persisted; short username rejected; invalid characters rejected; blank username auto-generated; blank password stored as-is.
- DB state verified intact (subscriber id=70 untouched after test; tests run inside a rolled-back transaction).
- Regression: onu_authorize (39), vlans (37), olt_vlan (13) all green.

## Notes

- Radius Password is intentionally a plain text input (matches the add/edit form); no schema change was needed because the columns already existed.
