# Walkthrough — Execute PPP Command Button & RouterOS Terminal Modal

Added a dedicated **Execute PPP Command** button to the subscriber profile `Network / Radius` tab (`pages/subscribers/view.php`), positioned directly beside **Save Network Details & Push**. Clicking the button launches a **RouterOS CLI Terminal Modal** displaying real-time command-prompt execution logs.

## Changes Made

### Subscribers Module

#### `pages/subscribers/view.php`
- Added `#btnExecutePppCommand` beside `#networkSavePushBtn` inside the Network / Radius tab action button container (`<button type="button" class="btn btn-warning" id="btnExecutePppCommand">`).
- Added server-side initial visibility check (`$isDeviceAuth`) so the button is hidden unless `auth_type === 'pppoe'` and `auth_field === 'device'`.
- Updated `syncAuthField()` and `syncAuthFields()` JavaScript functions to dynamically toggle `d-none` on `#btnExecutePppCommand`.
- Added `#executePppModal` element styled like a dark-mode RouterOS CLI terminal window (`bg-black`, monospace font, `#00ff66` console output, prompt tags `[SYSTEM]`, `[TARGET]`, `[COMMAND]`, `[SUCCESS]`, `[ERROR]`).
- Added `runPppCommandExecution()` terminal runner script:
  - Opens the CLI modal on click.
  - Displays real-time connection status and command dispatch logs.
  - Automatically scrolls to the bottom of the console output.
  - Includes a **Re-Run Command** button in the modal footer for repeating executions without closing the console window.

#### `ajax/subscribers/execute_ppp.php`
- Validates `subscribers.manage` permission and CSRF token.
- Ensures subscriber authentication field is `device` and a valid NAS is assigned.
- Builds RouterOS secret command using `mikrotik_ppp_secret_command()` and sends it to the target NAS via `mikrotik_execute()`.
- Logs audit activity for success and failure cases.

---

## Verification Results

### Automated Test
Ran `tests/test_execute_ppp_command_20260811_234500.php`:
```
PASS: view has btnExecutePppCommand button
PASS: view button text is Execute PPP Command
PASS: view conditions button visibility on auth_field device
PASS: view JS syncAuthField toggles btnExecutePppCommand
PASS: view JS syncAuthFields hides btnExecutePppCommand for ipoe
PASS: view has executePppModal element
PASS: view has pppTerminalOutput element
PASS: view JS has runPppCommandExecution handler
PASS: view JS modal handler posts to execute_ppp.php
PASS: execute_ppp.php endpoint file exists
PASS: execute_ppp requires manage permission
PASS: execute_ppp requires csrf
PASS: execute_ppp includes mikrotik helper
PASS: execute_ppp validates auth_field is device
PASS: execute_ppp checks device_nas_id
PASS: execute_ppp builds ppp secret command
PASS: execute_ppp calls mikrotik_execute
PASS: execute_ppp audits execution

Result: 18 passed, 0 failed
```
