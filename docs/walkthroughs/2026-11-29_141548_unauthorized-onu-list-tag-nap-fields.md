# Technical walkthrough — 2026-11-29_141548 — List-page tag modal NAP fields

## Summary

Added the same required NAP box and NAP port fields to the tag modal on
`pages/networks/unauthorized-onu.php`. The list page and the detail page both
post to `ajax/networks/unauthorized_onu_tag.php`, so both must supply the new
required values.

## Purpose

The initial NAP change made `node_id` and `port_number` required on the tag
endpoint. Only the detail page form was updated, which would have broken tagging
from the Unauthorized ONU list. This follow-up keeps both callers compatible.

## Scope

- `pages/networks/unauthorized-onu.php` — NAP node lookup, modal fields, reset
  on open, submit validation.
- `tests/test_unauthorized_onu_nap_fields_20261129_140826.php` — six additional
  surface checks.
- New append-only documentation and guidelines Section 34.

No endpoint or database change.

## Technical Details

- `$napNodes` uses the same lookup as the detail page: non-deleted `nodes` with
  `type IN ("NAP", "Access Point")`, ordered by name.
- The tag modal adds `node_id` (required select) and `port_number` (required
  text input, `maxlength="50"`).
- Opening the modal clears both fields so values do not leak between ONUs.
- The submit handler validates subscriber, NAP box and NAP port before posting.

## Files Modified

- `pages/networks/unauthorized-onu.php`
- `tests/test_unauthorized_onu_nap_fields_20261129_140826.php`

## Files Created

- This walkthrough, plus matching change and history records.

## Database Impact

None.

## API Impact

None. Both callers now satisfy the endpoint's required fields.

## Risks

None beyond the detail-page change. Both tag entry points now require NAP data.

## Rollback Considerations

Remove the NAP fields and JS from the list page and drop the six new test
assertions. The endpoint change must also be rolled back or the list modal will
fail. No database rollback required.

## Testing Performed

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l pages\networks\unauthorized-onu.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_unauthorized_onu_nap_fields_20261129_140826.php
```

Result: PHP lint clean; 54 checks passed, 0 failed.

## Compatibility Notes

The list page tag flow now records NAP box and port in the same way as the
detail page.

## Future Considerations

Consider a shared NAP field partial if a third tag form is added.
