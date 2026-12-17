# Walkthrough - ACS Parameter Add/Edit Modal (queue SetParameterValues)

- Timestamp: 2026-12-17_124053
- Change ID: parameter-edit-modal
- Area: Networks / ACS (TR-069)

## Summary

The ACS device page (`pages/networks/acs-device.php`) now lets an operator add a
new TR-069 parameter or edit an existing stored parameter from the Parameters
tab, using a modal form. Saving the modal queues a `set_parameter_values` task
(SetParameterValues RPC) for the device through the existing validated task
endpoint - the value is pushed to the ONU on its next CWMP session and the
stored value updates when the ONU responds.

## Purpose

Previously the only way to push a parameter was the generic Queue Task modal,
which requires typing the whole `Name=Value` line(s) by hand. Editing a value
that was already reported by the ONU meant copying its long parameter path
manually - error-prone with vendor paths like
`InternetGatewayDevice.ManagementServer.PeriodicInformInterval`. The new modal
pre-fills the exact name (and current value) from the stored parameter row.

## Scope

Affected files:

- `pages/networks/acs-device.php` - Parameters card: Add button, per-row Edit
  action, new modal, JS handlers (modified)
- `tests/test_tr069_acs_parameter_edit_20261217_124053.php` - regression test
  (new)
- this documentation set (new)

Not changed: `helpers/tr069.php`, the AJAX endpoints, the database schema, the
sidebar, `.env`, permissions.

## Technical Details

### UI

- Parameters card header shows an **Add Parameter** button (only with
  `networks.manage`).
- The parameters table gains an **Actions** column (only rendered for
  `networks.manage`) with one pencil button per row carrying `data-name` and
  `data-value`.
- One shared modal (`#parameterModal`) serves both add and edit:
  - add: empty name + value, name editable
  - edit: name and value pre-filled, name locked (`readonly`)
- The modal resets on `hidden.bs.modal` so stale values/readonly state never
  leak between opens.

### Submission

- Reuses `ajax/networks/acs_task_save.php` with
  `task_type=set_parameter_values` and a single `Name=Value` line in
  `parameter_values`; no new endpoint.
- The endpoint keeps its `networks.manage` + `csrf_require()` guards and its
  audit entry (`audit_log('acs', 'add', ...)`), and splits on the first `=`
  only, so values containing `=` are preserved.
- Value is sent as `xsd:string` (existing endpoint behavior) and must be a
  single line; the modal rejects `\r`/`\n` before submitting.
- Button values are read with `.attr('data-value')`, not `.data('value')`, so
  numeric-looking strings such as VLAN ids (`00123`) are not coerced/lost.

## Files Modified

- `pages/networks/acs-device.php`

Created:

- `tests/test_tr069_acs_parameter_edit_20261217_124053.php`
- `docs/prompts/2026-12-17_124053-parameter-edit-modal.md`
- `docs/prompts/raw/2026-12-17_124053-parameter-edit-modal.md`
- `docs/walkthroughs/2026-12-17_124053-parameter-edit-modal.md`
- `docs/feature/changelog/networks/change_log_2026-12-17_124053.md`
- `docs/changes/2026-12-17_124053-parameter-edit-modal.md`

## Database Impact

None. No migration, no schema change. Tasks are written to the existing
`acs_tasks` table via `acs_queue_task()`.

## API Impact

None. No endpoint added or changed; the modal consumes the existing
`ajax/networks/acs_task_save.php`.

## Infrastructure Impact

None. No new dependency, config or service.

## Risks

- Pushing a wrong value through SetParameterValues can disrupt the ONU (e.g.
  changing the management WAN). The modal shows an explicit info note that
  this queues a task; the task queue itself has no per-parameter allow-list.
- Empty values are allowed by the endpoint (valid for clearing string
  parameters) - the operator must be intentional about it.
- The stored value in the Parameters tab reflects the ONU's last response, not
  the queued change, until the ONU answers.

## Rollback Considerations

Revert `pages/networks/acs-device.php` to its previous revision (remove the
button, Actions column, modal and JS). No data or schema rollback needed.
Historical documentation stays untouched.

## Testing Performed

`tests/test_tr069_acs_parameter_edit_20261217_124053.php` run with
`C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe`: **30 passed,
0 failed**. It covers modal markup/guards, reuse of the validated endpoint,
raw-attribute value reading, multi-line rejection, readonly-on-edit, reset-on-
hide, endpoint guards/audit, and functional task handoff:
`acs_queue_task()` -> `acs_take_next_rpc()` returns a SetParameterValues RPC
with the exact parameter name/value, XML escaping of special characters, and
the task flipping to `processing`. Functional checks run inside a rolled-back
transaction.

`php -l` on the modified page: no syntax errors.

## Compatibility Notes

No behavior change for existing pages or endpoints. Browsers need nothing new
(Bootstrap modal + jQuery already loaded by the page).

## Future Considerations

- Optional per-type value editors (boolean select, numeric validation, IP
  fields) based on the parameter's reported `data_type`.
- Batch edit of multiple parameters in one modal (the endpoint already accepts
  multiple `Name=Value` lines).
- A confirmation step for dangerous paths (ManagementServer,
  WANConnectionDevice) before queueing.

---

# Related Check - Pending Reboot Task

During the same session the user reported a queued Reboot that never ran.

## Findings

- `acs_tasks` id 18 (`reboot`, `pending`) belongs to **device_id 5**
  (Huawei HG8145X6-10, `4857544326118AB5`, last inform 12:32:12, last ip
  `100.64.0.2`).
- A second ONU is registered as **device_id 6** (YOTC M2-4050-G40,
  `YOTC69B2D7AF`, last ip `100.65.48.249`, informing continuously).
- The Apache access log shows the YOTC ONU performing the full CWMP cycle
  (`401` digest challenge -> `200` InformResponse -> `204` empty POST). The
  ACS answers `204` because the YOTC device has no pending tasks - the Reboot
  is queued on the Huawei device, which has not informed since 12:32:12.
- Conclusion: the task engine is working; the task is on the wrong device row
  (or the Huawei ONU is offline). This is not an ACS bug.

## Recommended action

- Cancel task 18 if the Huawei ONU should not be rebooted when it reconnects.
- Queue the Reboot on device 6 (the ONU that is actually online) to test the
  end-to-end flow.
