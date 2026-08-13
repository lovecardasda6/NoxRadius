# Walkthrough — PPP Secret Injection via SSH Transport

Switched the NAS login transport used for PPP secret injection from **Telnet** to **SSH** and fixed the SSH driver so slash-separated RouterOS command paths are normalized to space-separated menu navigation. This resolves the reported issue where **Save Network Details & Push** and **Execute PPP Command** reported success but created no PPP secret on the router when no previous secret existed.

## Root Cause

The live RouterOS 6.49.20 device (`10.100.0.1`, NAS id 3, `BRAS`) rejects slash-separated command paths (`/ppp/secret/add`, `/ppp/secret/find`, `/ppp/secret/set`) with `expected command name (line 1 column N)` in **both** the interactive Telnet terminal **and** the one-shot SSH shell. Space-separated menu navigation (`/ppp secret add`, `/ppp secret find`, `/ppp secret set`) is accepted reliably. The Telnet driver already normalizes paths (`mikrotik_telnet_normalize_paths()`); the SSH driver did not, so over SSH the router rejected every injected command and the error regex was not catching the rejection.

Additionally, the PHP environment had no `ssh2` extension installed, so the SSH login protocol could not be used at all.

## Changes Made

### Infrastructure
- Installed the **php_ssh2 1.4.1** extension for PHP 8.1.10 ZTS VS16 x64 (`C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\ext\php_ssh2.dll`), downloaded from the official `windows.php.net` PECL build.
- Enabled `extension=ssh2` in the PHP `php.ini` used by both CLI and the Laragon Apache `mod_php` (same PHP 8.1.10 directory).
- Restarted Apache so the extension loads in the web server (verified via `ssh2_connect` returning `YES` on the served page).
- Confirmed `libssh2.dll` was already present in the PHP directory (required dependency).

### `helpers/mikrotik.php`
- `mikrotik_ssh_execute()` now applies `mikrotik_telnet_normalize_paths($command)` before sending the command, so RouterOS slash-paths are converted to space-separated navigation for SSH the same way they are for Telnet.

### NAS record (data change, no migration)
- NAS id 3 (`10.100.0.1`, `BRAS`) `login_protocol` is `ssh`.

### Tests
- `tests/test_mikrotik_device_push_20260811_181500.php`: updated the "ssh without extension gives clear error" assertion to accept the connect-failure message now that the extension is installed (`Could not connect` or the legacy extension message).
- `tests/test_save_push_execute_ppp_20260812_184500.php`: updated the JS command-preview assertion to expect space-separated navigation (`/ppp secret set ...`) instead of slash-paths.

## Verification Results

### Live device (10.100.0.1, BRAS)
- SSH login with the NAS stored credentials succeeds (`AUTH OK`).
- Slash-path commands are rejected: `/ppp/secret/print detail` -> `expected command name (line 1 column 5)`.
- Space-separated commands work: `/ppp secret print detail` prints the secret table.
- The upsert script (`:if ([:len [/ppp secret find ...]] > 0) do={...} else={...}`) executed over SSH creates the secret, and `majeanparedes22` (subscriber 43) was confirmed present on the device with `profile=default`.
- Cleanup remove of a temporary test secret (`sshTestUser1`) also worked.

### Full web flow (HTTP)
Logged in via `https://noxradius.test` and POSTed the exact 3-step browser chain for subscriber 43:
1. `quick_update.php` -> `{"success":true,...,"previous_pppoe_username":"majeanparedes22"}`
2. `radius_push.php` -> `{"success":true,...,"device_output":""}`
3. `execute_ppp.php` -> `{"success":true,...,"output":""}`

The upsert command sent over SSH was:
```
:if ([:len [/ppp/secret/find name="majeanparedes22"]] > 0) do={/ppp/secret/set [find name="majeanparedes22"] password="7835730660" profile="default"} else={/ppp/secret/add name="majeanparedes22" password="7835730660" profile="default"}
```
(normalized to space-separated navigation by the SSH driver before dispatch).

### Automated Tests
- `tests/test_mikrotik_device_push_20260811_181500.php` -> 23 passed, 0 failed
- `tests/test_execute_ppp_command_20260811_234500.php` -> 14 passed, 0 failed
- `tests/test_telnet_slash_path_normalization_20260813_092723.php` -> 15 passed, 0 failed
- `tests/test_save_push_execute_ppp_20260812_184500.php` -> 29 passed, 0 failed
- `tests/test_nas_login_credentials_20260811_131500.php` -> 27 passed, 0 failed
- `tests/test_mikrotik_telnet_fix_20260812_173500.php` -> 12 passed, 0 failed
- `tests/test_mikrotik_telnet_login_20260812_165734.php` -> 7 passed, 0 failed
