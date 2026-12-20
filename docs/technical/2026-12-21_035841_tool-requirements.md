# Tool Requirements — Running NoxRadius

- **Document:** 2026-12-21_035841
- **Scope:** Everything needed to run the NoxRadius PHP web app, its CLI scripts, and the optional Module Mapper desktop tool.
- **Platform verified:** Windows 10/11 with Laragon (2026-12-21)

---

## 1. Summary

NoxRadius is a plain PHP 8.1+ web application with no build step. To run it you need:

- a PHP 8.1+ runtime (CLI + web SAPI) with a small set of extensions,
- a MySQL server (SQLite is a runtime option),
- an Apache 2.4 web server (Laragon is the documented setup),
- Composer only to (re)install the `vendor/` dependencies,
- optionally Python 3.x + Tkinter for the Module Mapper GUI,
- optionally a scheduler (cron / Windows Task Scheduler) for the `cron/` jobs.

No Node.js, npm, Docker, or Python packages are required.

---

## 2. Required runtime tools

| Tool | Minimum | Verified here (2026-12-21) | Purpose |
| --- | --- | --- | --- |
| PHP (CLI + web SAPI) | 8.1+ | 8.1.10, ZTS, VS16 x64 | Application runtime |
| MySQL | 5.7+ (MySQL 8 or MariaDB 10.3+ recommended) | Provided by Laragon (CLI not on PATH in the current shell) | Primary database |
| Apache | 2.4 with `AllowOverride` enabled | Laragon | Serves the app, honors `.htaccess` |
| Composer | 2.x | 2.9.7 | Installs `dompdf` from `composer.json` |
| Git | Recent | — | Source checkout |
| Web browser | Modern | — | Admin UI |

Notes:

- `vendor/` is expected to exist. Only run `composer install` when that folder is missing (see `README.md`).
- There is no front-end build step: CSS/JS assets are already vendored under `assets/`.
- Docker is not used and no Docker configuration exists in the repository.

---

## 3. PHP extensions

### Always required

| Extension | Used by | Notes |
| --- | --- | --- |
| `pdo` + `pdo_mysql` | `config/database.php` | Use `pdo_sqlite` instead when `DB_DRIVER=sqlite` |
| `mbstring` | Validation, UI string truncation, dompdf | Multi-byte safe input handling |
| `dom` + `libxml` | dompdf PDF generation | Required by `dompdf/dompdf` |
| `curl` | `helpers/tr069.php` | ACS connection requests |
| `openssl` | HTTPS, PDF signing | Recommended/standard |
| `json`, `session`, `ctype`, `filter`, `fileinfo` | Core app | Normally compiled in by default |

### Feature-specific

| Extension | Feature | Behavior without it |
| --- | --- | --- |
| `snmp` | OLT/ONU polling (`helpers/olt.php`) | OLT polling fails with an explicit error |
| `ssh2` | MikroTik management over SSH (`helpers/mikrotik.php`) | Telnet and RouterOS API still work; SSH raises a clear error |
| `gd` | `scripts/generate_pwa_icons.php`, PDF images | Icon generation/PDF images unavailable |
| `zip` / `zlib` | dompdf stream compression, Composer | PDF compression reduced |

`sockets` is not needed: Telnet and the SMTP email gateway use core `stream_socket_client()`.

Enable extensions in `php.ini` (for example `extension=pdo_mysql`, `extension=mbstring`, `extension=snmp`), then restart Apache/PHP.

---

## 4. Database

- **Primary:** MySQL, database `noxradius`, charset `utf8mb4` / `utf8mb4_unicode_ci`. `php migration.php` creates the database and applies `database/migrations/*.sql`.
- **Alternative:** `DB_DRIVER=sqlite` is supported at runtime by `config/database.php`. However, `migration.php` is hard-coded to a MySQL DSN, so the schema for SQLite must be prepared another way. MySQL is the supported/documented path.
- Credentials live in `.env` (Laragon default locally: `root` with an empty password).
- The seeder (`php seeder.php`) is driver-agnostic through `helpers/db_helper.php`.

---

## 5. Web server and URL

- Apache 2.4 with `AllowOverride All` (or equivalent) so the root `.htaccess` hardening applies. The `.htaccess` denies dotfiles (`.env`, `.git`), raw SQL/log/backup files, and Composer manifests.
- If you use nginx or an Apache without `.htaccess`, replicate those deny rules in the server config.
- Document root is the project root (`index.php`, `login.php` at the top level).
- Recommended local URL: `https://noxradius.test` (Laragon virtual host) or whatever you set as `APP_URL`.
- HTTPS is recommended. Session cookies are automatically marked `secure` when the request is HTTPS (`bootstrap.php`).

---

## 6. Filesystem permissions

The web server user must be able to write:

- `logs/errors/` (PHP error log)
- `resources/uploads/` and its subfolders (`suppliers/`, `items/`, `avatars/`, `backups/`)
- the PHP session storage directory (system default unless changed)

`.env` must be readable by PHP but must never be served by the web server (the root `.htaccess` already blocks dotfiles on Apache).

---

## 7. Optional developer / operator tools

| Tool | Needed for | Notes |
| --- | --- | --- |
| Python 3.x + Tkinter | Module Mapper GUI / tests | Verified Python 3.12.10. Standard library only — no `pip install` |
| PHP CLI on `PATH` | `migration.php`, `seeder.php`, cron jobs, Module Mapper "Run Tests" | The GUI also probes `C:\laragon\bin\php` on Windows |
| Cron or Windows Task Scheduler | `cron/scheduler.php`, `gps_sync.php`, `reminders.php`, `ping_monitor.php`, `olt_onu_status.php` | Otherwise run manually |
| phpMyAdmin / MySQL client | Inspecting the database | Optional |
| Composer CLI | Reinstalling `vendor/` | Not needed while `vendor/` exists |

Launch the Module Mapper:

```powershell
python -m module_map_app
```

or double-click `module_map_launcher.pyw`.

---

## 8. Network access for connected features

Core local usage needs none of this, but these integrations require reachability:

| Integration | Direction / port |
| --- | --- |
| MikroTik NAS | Outbound TCP 23 (Telnet), 22 (SSH, needs `ssh2`), or 8728 (RouterOS API) |
| OLT / ONU polling | Outbound UDP 161 (SNMP) with the configured community |
| TR-069 ACS | Inbound HTTP(S) from ONUs/CPEs to `cwmp.php`; ACS credentials in `.env` |
| Email gateway | Outbound SMTP (typically 25, 465, or 587) |
| SMS gateway | Outbound HTTP(S) to the provider endpoint |
| Live maps | Internet access for external map tiles, when configured |

---

## 9. Configuration (`.env`)

Create `.env` in the project root. Never commit real secrets; the root `.htaccess` blocks serving it on Apache.

```dotenv
APP_ENV=local
APP_URL=https://noxradius.test
APP_TIMEZONE=Asia/Manila

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_DATABASE=noxradius
DB_USERNAME=root
DB_PASSWORD=

# TR-069 ACS credentials (HTTP Digest) - set your own values
ACS_USERNAME=acs
ACS_PASSWORD=change-me

# Optional default ACS -> CPE connection-request credentials
ACS_CR_USERNAME=acs
ACS_CR_PASSWORD=change-me
```

---

## 10. First-run checklist

1. `git clone <repository> NoxRadius` and enter the folder.
2. `composer install` — only if `vendor/` is missing.
3. Create/configure `.env` as above.
4. Start MySQL, then run `php migration.php`.
5. Run `php seeder.php`.
6. Point Apache/Laragon at the project root and open `https://noxradius.test/login.php`.
7. Sign in with the seeded admin (`admin` / `admin123`) and change the password immediately.
8. Optional: `python -m module_map_app` to open the Module Mapper.

> The seeder creates demo accounts (`admin`, `staff`, `viewer`) with default passwords. Change them before any real deployment.

---

## 11. Verification commands

```powershell
php -v
php -m
php -r "var_dump(extension_loaded('pdo_mysql'), extension_loaded('mbstring'), function_exists('curl_init'));"
php -r "var_dump(function_exists('ssh2_connect'), function_exists('snmp2_real_walk'));"
php -l bootstrap.php
composer --version
python --version
python -c "import tkinter; print('tkinter ok')"
```

Expected: PHP 8.1+, `pdo_mysql`/`mbstring`/curl enabled, and for the network modules `ssh2` and `snmp` true.

---

## 12. Verified local environment (2026-12-21)

- **OS:** Windows (`win32`), Laragon stack at `C:\laragon`
- **PHP:** 8.1.10 CLI, ZTS, VS16 x64 (`C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe`)
- **Enabled PHP extensions:** `bcmath`, `calendar`, `ctype`, `curl`, `dom`, `exif`, `fileinfo`, `filter`, `gd`, `hash`, `iconv`, `intl`, `json`, `libxml`, `mbstring`, `mysqli`, `mysqlnd`, `openssl`, `pcre`, `PDO`, `pdo_mysql`, `pdo_sqlite`, `Phar`, `session`, `SimpleXML`, `snmp`, `SPL`, `sqlite3`, `ssh2`, `standard`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `xsl`, `zip`, `zlib`
- **Composer:** 2.9.7
- **Python:** 3.12.10
- **MySQL:** supplied by Laragon; the `mysql` CLI is not on `PATH` in the current shell (use Laragon's terminal or phpMyAdmin).

`php -m` prints SNMP MIB warnings (`Cannot find module ...`) on this machine because no MIB files are installed. They are cosmetic and do not block the app.

---

## 13. Not required

- Node.js / npm (assets are vendored, no build step)
- Docker
- Python third-party packages (`module_map_app` is standard library only)
- Redis or a message-queue service (the message queue is database/cron based)
- Any compiler or build tool
