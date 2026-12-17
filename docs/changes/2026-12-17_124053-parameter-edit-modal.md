# Change - ACS Parameter Add/Edit Modal

- Timestamp: 2026-12-17_124053
- Change ID: parameter-edit-modal
- Module: Networks / ACS (TR-069)

## What changed

- `pages/networks/acs-device.php`
  - Parameters card: **Add Parameter** button (`networks.manage` only).
  - Parameters table: **Actions** column with per-row Edit button
    (`data-name` / `data-value`), rendered only for managers.
  - New `#parameterModal` sharing add/edit:
    - add: empty fields, editable name
    - edit: pre-filled, name locked
    - resets on hide
  - JS submits to the existing `ajax/networks/acs_task_save.php` as
    `set_parameter_values` with one `Name=Value` line; rejects multi-line
    values; reads button values with `.attr()` to avoid numeric coercion
    (`00123` stays `00123`).

## Not changed

- No migration, no new endpoint, no permission/config/sidebar changes.
- `helpers/tr069.php` untouched.

## Verification

- `php -l` clean.
- `tests/test_tr069_acs_parameter_edit_20261217_124053.php`: 30 passed,
  0 failed (php-back.exe 8.1.10), including a transactional check that a queued
  set task is handed out as a SetParameterValues RPC with the exact
  name/value and escaped XML.

## Related investigation - pending Reboot

Task 18 (`reboot`, pending) belongs to device 5 (Huawei HG8145X6-10, last
inform 12:32:12). The ONU currently online is device 6 (YOTC M2-4050-G40) -
its empty POSTs correctly get `204` because it has no pending tasks. The task
engine works; the Reboot is on the wrong device row / an offline ONU.
Recommended: cancel task 18, queue the Reboot on device 6 instead.

## Rollback

Revert `pages/networks/acs-device.php`. Documentation history stays append-only.
