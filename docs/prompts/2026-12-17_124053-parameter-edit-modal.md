# Prompt Record - ACS Parameter Add/Edit Modal

- Saved: 2026-12-17_124053
- Project: NoxRadius
- Area: Networks / ACS (TR-069)
- Change ID: parameter-edit-modal

## Requests

1. "can you create a modal form it? if i can add or edit the existing data"
   - Clarified with the user:
     - Scope: add/edit parameters + queue a push (SetParameterValues task).
     - Placement: device page Parameters tab (`pages/networks/acs-device.php`).
2. "please check also after you are done. my queue reboot is not wokring"
   - Investigated separately; see the walkthrough and change log.

## What was done

- Added an **Add Parameter** button and a per-row **Edit** action to the
  Parameters card of the ACS device page.
- Added a parameter modal with Parameter Name and Value fields; editing an
  existing parameter locks the name.
- Submitting the modal queues a `set_parameter_values` task through the
  existing validated endpoint `ajax/networks/acs_task_save.php`
  (`parameters` payload built as a single `Name=Value` line).
- No new AJAX endpoint, migration, permission or config was introduced.
- Added regression test
  `tests/test_tr069_acs_parameter_edit_20261217_124053.php` - 30 passed,
  0 failed.
