# Technical walkthrough — 2026-11-29_140826 — Unauthorized ONU NAP box and port

## Summary

Added NAP box and NAP port fields to the Unauthorized ONU detail page. An
operator now selects the NAP box and enters the port when tagging an ONU to a
subscriber; the values are saved on the subscriber and shown on the page.

## Purpose

The detail page previously showed only OLT, PON, ONU index, serial, MAC and
state. There was no way to record or see which NAP box / port the ONU was
physically inserted into. The approved approach stores the information on the
subscriber at tag time, reusing existing columns and avoiding a migration.

## Scope

- `pages/networks/unauthorized-onu-view.php` — NAP node lookup, subscriber NAP
  join, display fields, required form inputs, client-side validation.
- `ajax/networks/unauthorized_onu_tag.php` — required validation, node type
  check, subscriber update, audit payload, success message.
- `tests/test_unauthorized_onu_nap_fields_20261129_140826.php` — new regression
  test.
- New append-only documentation and guidelines Section 33.

No change to the CRM Monitoring module, OLT/PON filter, `onu-authorize.php`,
`onu_authorize.php`, or any database object.

## Technical Details

### Page

- `$napNodes` loads non-deleted `nodes` where
  `type IN ("NAP", "Access Point")`, ordered by name, with `ports` for the
  option label.
- The subscriber lookup now joins `nodes` on `subscribers.node_id` and selects
  `s.node_id`, `s.port_number`, `n.name AS nap_name`, `n.type AS nap_type`, and
  `n.ports AS nap_ports`.
- ONU Details and Quick Info show **NAP Box** and **NAP Port**. An untagged or
  unset ONU shows `Not set` / `—`.
- The Tag to Subscriber form adds:
  - `node_id` — required select, "Select NAP box..." plus one option per NAP
    node; shows type and port count when available.
  - `port_number` — required text input, `maxlength="50"`, placeholder
    `e.g. 1, 2A`.
- The submit handler checks the subscriber, then the NAP select, then the NAP
  port before posting.

### Endpoint

- Reads `node_id` and `port_number` from trimmed POST input.
- Rejects missing `node_id`, missing `port_number`, and port values longer than
  50 characters (the column width).
- Verifies the node exists, is not soft-deleted, and is a NAP / Access Point.
  Splitters and unknown nodes are rejected.
- Writes `node_id` and `port_number` to `subscribers` with
  `audit_update_columns()` so `updated_by` is recorded. The existing MAC update
  is folded into the same update.
- The audit description and `new_record` now include the NAP name, node id and
  port. The success message names the NAP and port.

### Validation and security

- Page guard remains `auth_require_permission('networks.view')`.
- Endpoint guard remains `auth_require_permission('subscribers.manage')` plus
  `csrf_require()`.
- Node id is cast to `int`; no user input is concatenated into SQL.
- All displayed values are escaped with `htmlspecialchars()`.
- Port is free text to match the existing `onu-authorize.php` behavior (values
  such as `2A` remain valid).

## Files Modified

- `pages/networks/unauthorized-onu-view.php`
- `ajax/networks/unauthorized_onu_tag.php`

## Files Created

- `tests/test_unauthorized_onu_nap_fields_20261129_140826.php`
- Timestamped prompt, walkthrough, change log, change record, history, and usage
  records.

## Database Impact

None. `database/migrations/` remains at 124 files. No schema, index, seeder, or
record was changed by the implementation. The test uses rolled-back
transactions.

## API Impact

`ajax/networks/unauthorized_onu_tag.php` now requires `node_id` and
`port_number`. Existing callers (`unauthorized-onu.php` and
`unauthorized-onu-view.php`) must supply them; both were updated where needed.

## Infrastructure Impact

None.

## Risks

- Operators tagging through the list page (`unauthorized-onu.php`) do not have
  NAP fields; only the detail page form was updated. The endpoint will reject
  those requests with a clear NAP error. If that list-page tag flow is still
  used, add the same two fields there in a follow-up.
- Values are stored on the subscriber, so one subscriber has one NAP/port. This
  matches the existing subscriber data model.
- An already-tagged ONU shows NAP/port but cannot edit them from this page; edit
  them from the subscriber profile.
- Port values are not range-checked against `nodes.ports`, allowing
  text-style ports but also allowing out-of-range numbers.

## Rollback Considerations

Remove the NAP query, display fields, form inputs and JS checks from the page;
restore the endpoint's subscriber update to the MAC-only write and the original
audit/message; remove the new test and documentation. No database rollback is
required.

## Testing Performed

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l pages\networks\unauthorized-onu-view.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' -l ajax\networks\unauthorized_onu_tag.php
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_unauthorized_onu_nap_fields_20261129_140826.php
python -m unittest discover -s tests -p "test_*.py"
python -m module_map_app validate
```

Results:

- All changed PHP files lint clean.
- New NAP fields test: 48 checks passed.
- Python discovery: 37 tests passed.
- Live map validation: 384 modules, 8 entries, 25 connections, 0 problems.
- Live render with the requested URL parameters produced the NAP Box, NAP Port,
  NAP select and `DAL001` option.

Legacy tests `test_onu_authorize_20260805100000.php`,
`test_subscriber_nap_port_20260817140000.php` and
`test_subscriber_nap_info_20260817160000.php` still fail for reasons unrelated
to this change: their fixtures delete parent subscriber rows that are now
referenced by `transactions`, and they assert old ticket markup. No production
code in this change touches those modules.

## Compatibility Notes

- CRM Monitoring and its OLT/PON filter are untouched.
- Existing subscriber NAP/port data is displayed without modification.
- No new permission or endpoint was introduced.

## Future Considerations

- Add NAP fields to the list-page tag flow if operators still use it.
- Allow editing NAP/port for an already-tagged ONU from the detail page.
- Consider validating numeric ports against `nodes.ports` when a NAP uses only
  numbered ports.
