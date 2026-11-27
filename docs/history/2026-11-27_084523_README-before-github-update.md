# Archived Original README — Before GitHub Update

Timestamp: `2026-11-27_084523`
Change ID: `GITHUB-README-20261127-084523`

This file preserves the complete original `README.md` content before the GitHub-facing rewrite. It is append-only and must not be edited.

---

# NoxRadius

FreeRadius, MikroTik, and OLT centralized management for ISP subscriber administration.

- Subscriber lifecycle, billing plans, and RADIUS (radcheck/radreply) configuration
- MikroTik NAS management with direct PPP secret injection (Telnet, SSH, API)
- OLT / ONU monitoring, tickets, SMS gateway, and network maps

---

## Enabling SSH on a Production Machine

The web app talks to MikroTik routers either over Telnet or SSH. To use **SSH** as the login protocol on a new / production machine, the server-side PHP needs the `ssh2` extension enabled, plus a few configuration steps. Follow these in order.

### 1. Check the PHP version and build

Open a terminal and run:

```
php -v
php -i | findstr "Thread Safety Extension dir"
```

Note down three values — the extension DLL must match **all** of them:

- PHP version (e.g. `8.1`, `8.2`)
- Thread safety: `TS` (thread-safe / ZTS) or `NTS`
- Compiler build (e.g. `VS16` = Visual C++ 2019)

### 2. Download the matching `php_ssh2.dll`

Use the official PECL Windows builds:

```
https://windows.php.net/downloads/pecl/releases/ssh2/1.4.1/php_ssh2-1.4.1-<version>-<ts|nts>-vs16-x64.zip
```

Examples:

- PHP 8.1 TS: `php_ssh2-1.4.1-8.1-ts-vs16-x64.zip`
- PHP 8.2 NTS: `php_ssh2-1.4.1-8.2-nts-vs16-x64.zip`

Only download builds that match the `php -v` output on the target machine.

### 3. Install the DLL and its dependency

1. Copy `php_ssh2.dll` into the PHP `ext\` directory (the `Extension dir` from step 1).
2. Make sure `libssh2.dll` exists next to `php.exe` in the PHP folder. If it is missing, obtain it from the same build's dependency bundle. Without it the extension will not load.

### 4. Enable the extension in php.ini

Open `<php>\php.ini`, locate the `extension=` list, and add:

```
extension=ssh2
```

Verify from the command line:

```
php -r "var_dump(function_exists('ssh2_connect'));"
```

It should print `bool(true)`.

### 5. Restart the web server

- Laragon: click **Restart All** (or Laragon menu -> Apache -> Restart).
- Standalone Apache: stop and start the `httpd` processes.

Then confirm the **web** PHP (not just CLI) loaded the extension. Serve a temporary file, e.g. `phpinfo_ssh_test.php` with:

```php
<?php echo function_exists('ssh2_connect') ? 'YES' : 'NO';
```

Open it in the browser — it must show `YES`. Delete the temporary file afterwards.

### 6. Point the NAS record at SSH

In the `nas` table, the target router must use SSH:

- `login_protocol = 'ssh'`
- `login_username` / `login_password` must be valid SSH credentials for the router
- Port `22` must be reachable from the server:

```
Test-NetConnection 10.100.0.1 -Port 22
```

### 7. Router-side notes

- The RouterOS user used for login must have sufficient permissions to read/write `/ppp secret`.
- RouterOS rejects slash-separated command paths (`/ppp/secret/add`) with `expected command name` on some versions, in both Telnet and SSH. NoxRadius normalizes commands to space-separated navigation (`/ppp secret add`) automatically for both transports, so no extra config is needed.
