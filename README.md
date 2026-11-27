# NoxRadius

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4)
![MySQL](https://img.shields.io/badge/MySQL-primary-4479A1)
![Python](https://img.shields.io/badge/Python-3.x-blue)
![Status](https://img.shields.io/badge/status-open--source-brightgreen)

**FreeRadius · MikroTik · OLT centralized management for ISP subscriber administration.**

NoxRadius is a PHP web application for managing ISP subscribers, RADIUS credentials, MikroTik routers, OLT/ONU devices, tickets, billing records, SMS/email gateways, and network maps. It also ships with **Blueprint Studio**, a Python desktop/CLI tool that scans the repository and turns a feature spec into an AI-ready implementation brief.

---

## Dashboard

![NoxRadius dashboard with navigation open](docs/screenshots/2026-11-27_083919_web-dashboard-menu-open-full.png)

<details>
<summary>Viewport screenshot</summary>

![NoxRadius dashboard viewport](docs/screenshots/2026-11-27_083919_web-dashboard-menu-open.png)

</details>

---

## Features

### Subscriber & network operations

- Subscriber lifecycle, billing plans, and RADIUS `radcheck` / `radreply` configuration
- MikroTik NAS management with direct PPP secret injection over Telnet, SSH, or API
- OLT / ONU monitoring, unauthorized ONU handling, LOS subscribers, and live maps
- Tickets, escalation, quality-of-service tracking, and team assignments
- Transactions, field collections, retention pipeline, and internet plan checks
- SMS and email gateways, message queue, templates, and cron scheduler
- Database backups, audit logs, roles, permissions, and soft deletes

### Built for safe contributions

- Central `bootstrap.php` for auth, sessions, CSRF, JSON errors, and error logging
- CLI-only migrations and seeders
- Append-only migration and documentation history
- DataTables-style tables always include a sequential `#` first column
- Blueprint Studio generates implementation briefs that encode these rules

---

## Blueprint Studio

Blueprint Studio is a dependency-free Python application with a Tkinter GUI and CLI. It scans this project, manages Markdown feature specs, and generates AI-ready briefs.

![Blueprint Studio card tables](docs/screenshots/2026-11-27_081650_blueprint-studio-card-tables.png)

### Launch the GUI

```powershell
python -m blueprint_app
```

Or double-click:

```text
blueprint_studio.pyw
```

The **Card Tables** tab shows project snapshot, module map, known gaps, feature specs, and AI brief cards. Use the `‹ Previous` / `Next ›` arrows to move between cards, and the small arrows beside the feature-spec rail to move between specs.

### CLI

```powershell
python -m blueprint_app scan
python -m blueprint_app list-features
python -m blueprint_app new-feature "My Feature"
python -m blueprint_app generate my-feature
```

Add `--force` to generate from an incomplete spec, or `--refresh` to rescan before generating.

### Generated artifacts

```text
blueprint/project.json                         machine-readable project manifest
blueprint/project.md                           human-readable project blueprint
blueprint/features/<slug>.md                   feature spec
blueprint/output/<slug>-ai-prompt.md           AI implementation brief
```

See the [Blueprint Studio usage guide](docs/technical/2026-11-27_081613_blueprint-studio-usage.md) and the [PHP blueprint kit README](blueprint/README.md).

---

## Requirements

- PHP 8.1 or newer
- MySQL (SQLite can be selected through `DB_DRIVER`)
- Apache / Laragon with a virtual host such as `https://noxradius.test`
- Composer dependencies in `vendor/`; run `composer install` only if that folder is missing
- Python 3.x with Tkinter for Blueprint Studio GUI (CLI works without Tkinter)

---

## Quick start

1. Clone the repository:

   ```powershell
   git clone <your-repository-url> NoxRadius
   cd NoxRadius
   ```

2. Configure `.env`:

   ```dotenv
   APP_URL=https://noxradius.test
   APP_TIMEZONE=Asia/Manila
   DB_DRIVER=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=noxradius
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. Run the CLI-only migrations and seeder:

   ```powershell
   php migration.php
   php seeder.php
   ```

4. Point Apache/Laragon at the project root and open:

   ```text
   https://noxradius.test/login.php
   ```

5. Sign in with the seeded demo admin:

   ```text
   Username: admin
   Password: admin123
   ```

   > **Change this password before any production deployment.**

6. Refresh the project blueprint if needed:

   ```powershell
   python -m blueprint_app scan
   ```

---

## Project layout

```text
ajax/                 AJAX JSON endpoints
assets/               CSS, JavaScript, images, vendor assets
blueprint/            Feature specs, generated briefs, PHP blueprint kit
blueprint_app/        Python Blueprint Studio package
config/               Application and database configuration
cron/                 Scheduled job entry points
database/             Migrations, seeders, schema notes
docs/                 Append-only prompts, changes, walkthroughs, history
helpers/              Auth, audit, CSRF, database, SMS, OLT helpers
pages/                Web pages grouped by module
templates/            Layouts and partials
tests/                PHP and Python regression tests
bootstrap.php         Central web bootstrap
login.php             Admin login
```

---

## Testing

Run individual regression tests from the project root:

```powershell
php tests/test_bootstrap_security_20261127_074657.php
php tests/test_blueprint_kit_20261127_074657.php
php tests/test_python_blueprint_app_20261127_075427.php
php tests/test_python_blueprint_card_tables_20261127_080116.php
python tests/test_blueprint_python_app_20261127_075427.py
python tests/test_blueprint_card_tables_20261127_080116.py
```

Blueprint Studio also has a GUI smoke test:

```powershell
python -c "from blueprint_app.gui import BlueprintApp; app=BlueprintApp(); app.after(100, app.destroy); app.mainloop(); print('ok')"
```

---

## MikroTik SSH setup

The web app talks to MikroTik routers over Telnet or SSH. To enable SSH:

1. Check the PHP version and thread safety:

   ```powershell
   php -v
   php -i | findstr "Thread Safety Extension dir"
   ```

2. Download the matching PECL `ssh2` build, copy `php_ssh2.dll` into the PHP `ext\` directory, and ensure `libssh2.dll` is next to `php.exe`.

3. Add this to `php.ini`:

   ```ini
   extension=ssh2
   ```

4. Verify and restart the web server:

   ```powershell
   php -r "var_dump(function_exists('ssh2_connect'));"
   ```

5. In the `nas` table, set `login_protocol = 'ssh'` with valid SSH credentials and port `22` reachable from the server.

Full original instructions are preserved in the [archived README](docs/history/2026-11-27_084523_README-before-github-update.md).

---

## Documentation

- [Blueprint Studio usage](docs/technical/2026-11-27_081613_blueprint-studio-usage.md)
- [Web screenshot guide](docs/technical/2026-11-27_082432_web-screenshot-guide.md)
- [Database cleanup guide](docs/technical/2026-11-27_083502_database-cleanup-guide.md)
- [Blueprint Studio change log](docs/changes/2026-11-27_081613_blueprint-studio.md)
- [Append-only documentation policy](project-init/_documentation_guidelines.md)
- [All changes](docs/changes/)
- [All walkthroughs](docs/walkthroughs/)
- [Implementation history](docs/history/)

---

## Contributing

1. Create a feature spec with Blueprint Studio or in `blueprint/features/`.
2. Generate the AI brief.
3. Implement following the brief's protocol.
4. Add or update regression tests.
5. Create **new** timestamped documentation files. Do not edit historical docs.
6. Never edit or delete migration files; add a new timestamped migration instead.

---

## Notes

- The current local database was cleaned of demo records; only the admin login and core configuration remain.
- Dashboard KPI cards and active-session names are front-end demo data and are not read from the database.
- Generated AI briefs may contain internal paths and table names; treat them as internal documents.
