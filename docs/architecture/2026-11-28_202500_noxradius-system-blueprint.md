# NoxRadius — graphical system blueprint

> Generated 2026-11-28_202500. Read-only analysis of the repository. Corrected edition; supersedes the earlier draft
> `2026-11-28_202126_noxradius-system-blueprint.*` (kept for append-only history). Interactive vector version:
> [`2026-11-28_202500_noxradius-system-blueprint.html`](./2026-11-28_202500_noxradius-system-blueprint.html).

## 1. Stack and size

- PHP 8.1 procedural application, no framework; Apache/Laragon host.
- PDO database factory: MySQL primary, SQLite driver present; `helpers/db_helper.php` is the only query API.
- Frontend: Bootstrap 5.3, jQuery 3.7, DataTables 1.13, Chart.js 4.4, Leaflet maps, Dompdf 3.1.
- Counting: 349 PHP files · 85 pages · 106 AJAX endpoints ·
  27 helpers · 74 tables · 123 migrations · 107 tests.

## 2. Layered architecture

```mermaid
flowchart TB
  CLIENT["Clients: admin browser · technician PWA · subscriber portal · scheduler/CLI"]
  ENTRY["Entry points: index.php · dashboard.php · login.php · pages/** · ajax/** · cron/** · migration.php · seeder.php"]
  BOOT["bootstrap.php: config + env · PDO factory · session · CSRF · auth · audit · validation"]
  MODULES["Domain modules: subscribers · finance · networks · tickets · technician · teams · users · roles · SMS/email · backups"]
  SERVICES["Shared helpers: freeradius · mikrotik · olt · onu_config · onu_alert · ping_monitor · payments · subscribers · teams · messaging · cron"]
  DB[("MySQL / SQLite · 74 tables")]
  EXT["External: FreeRADIUS · MikroTik NAS · OLT/ONU Telnet · SMS/email HTTP · Leaflet tiles · Dompdf"]
  CLIENT --> ENTRY --> BOOT --> MODULES --> SERVICES
  SERVICES --> DB
  SERVICES --> EXT
  MODULES --> DB
```

Key rule: every web entry point requires `bootstrap.php` exactly once; pages and AJAX endpoints enforce
`auth_require_permission()` / `tech_require_permission()`; mutating requests call `csrf_require()`.

## 3. Module → service connection map

```mermaid
flowchart LR
  SUB["subscribers"] --> FR["freeradius.php"]
  SUB --> MK["mikrotik.php"]
  SUB --> SUBH["subscribers.php"]
  SUB --> PAY["payments.php"]
  FIN["finance"] --> PAY
  FIN --> SOA["soa_pdf.php"]
  FIN --> EM["email_gateway.php"]
  PORTAL["subscriber-portal"] --> SUBH
  PORTAL --> PAY
  NET["networks"] --> OLT["olt.php"]
  NET --> ONUC["onu_config.php"]
  NET --> SMS["sms_gateway.php"]
  MAIN["main / monitoring"] --> OLT
  MAPS["live-maps"] --> OLT
  MAPS --> SUBH
  TICK["tickets"] --> SUBH
  TICK --> OLT
  TECH["technician"] --> TECHH["technician.php"]
  TECH --> TEAM["teams.php"]
  TECH --> PAY
  TEAMS["teams"] --> TEAM
  CRON["cron-jobs"] --> CRONH["cron_jobs.php"]
  CRON --> ALERT["onu_alert.php"]
  CRON --> PING["ping_monitor.php"]
  CRON --> MQ["message_queue.php"]
  SMSGW["sms-gateway"] --> SMS
  EMSGW["email-gateway"] --> EM
  ROLES["roles / users"] --> PERM["permissions.php"]
  AUDIT["audit"] --> AUDITH["audit.php"]
  ITEMS["items / plans"] --> FR
  OLT --> DB[("network + RADIUS tables")]
  FR --> DB
  PAY --> DB
  MQ --> SMS
  MQ --> EM
  ALERT --> MQ
```

The interactive HTML view draws the same map with line weights proportional to the number of referencing files.
Generic infrastructure services (`auth`, `csrf`, `db_helper`, `audit`, `validation`, `company`) are used everywhere
and are intentionally omitted from this diagram for readability.

## 4. End-to-end flows

```mermaid
sequenceDiagram
  participant U as Subscriber module
  participant S as subscribers.php
  participant R as freeradius.php
  participant M as mikrotik.php
  participant D as MySQL / RADIUS
  U->>S: save subscriber + plan
  S->>R: sync username / password / plan attributes
  R->>D: radcheck / radreply / radusergroup upsert
  S->>M: upsert PPP secret on selected NAS
  M->>D: nas / nasreload state
```

```mermaid
sequenceDiagram
  participant C as cron/scheduler.php
  participant P as ping_monitor.php
  participant O as onu_alert.php
  participant Q as message_queue.php
  participant X as SMS / email / webhook
  C->>P: check due ping targets
  C->>O: check ONU link state
  O->>Q: enqueue alerts
  Q->>X: deliver (with logs)
  C->>D: cron_job_runs / audit_logs
```

```mermaid
sequenceDiagram
  participant T as Tickets module
  participant TM as teams.php
  participant PH as Technician PWA
  participant PY as payments.php
  T->>TM: assign branch / team / technician
  TM->>PH: roster and workload view
  PH->>T: GPS location, proof images, QoS status
  PH->>PY: field collection / prepaid extension
  PY->>T: receipt + subscriber status update
```

## 5. Database domains

| Domain | Representative tables |
| --- | --- |
| Identity & access | users, roles, role_permissions, employees, branches, technician*, subscriber_portal_users, subscriber_portal_accounts |
| Subscribers & billing | subscribers, internet_plans, transactions, transaction_mode_information, transaction_proof, office_payments, retention_interactions, subscriber_documents, subscriber_check, subscriber_reply |
| RADIUS & addressing | radcheck, radreply, radusergroup, radgroupcheck, radgroupreply, radacct, radpostauth, radippool, nas, nas_ppp_profiles, nasreload, ip_configurations, ip_configuration_notes |
| Network inventory | nodes, naps, zones, vlans, node_images, olt_devices, onu_config, onu_service_ports, onu_ethernet_ports, onu_wifi_ssids, onu_link_status, subscriber_onu, ping_targets |
| Tickets & field ops | tickets, ticket_subscribers, ticket_images, ticket_qos_images, team, teams, team_members, team_composition, team_compositions, team_rosters, technicians, technician_locations, technician_payments, technician_payment_proofs |
| Messaging & system | sms_gateway_config, sms_templates, sms_blasts, sms_logs, email_gateway_config, email_logs, message_queue, company_info, cron_jobs, cron_job_runs, db_backups, audit_logs, onu_alerts, onu_alert_config, internet_plan_check, internet_plan_reply |

Migrations are immutable and append-only (`database/migrations/`); latest recorded migration:
`20260824090000_create_subscriber_portal_tables.sql`. Business tables carry `created_by / updated_by / deleted_by / deleted_at / deleted_remarks`
and default list queries filter `deleted_at IS NULL`.

## 6. Modules

| Module | Pages | AJAX | Permissions | Status |
| --- | ---: | ---: | --- | --- |
| `audit` | 1 | 0 | `audit.view` | active |
| `branches` | 1 | 2 | `branches.manage`, `branches.view` | active |
| `company-info` | 1 | 1 | `email_gateway.manage` | active |
| `cron-jobs` | 1 | 9 | `cron_jobs.manage`, `cron_jobs.view` | active |
| `database-backup` | 1 | 3 | `backups.manage`, `backups.view` | active |
| `departments` | 1 | 0 | — | placeholder |
| `email-gateway` | 1 | 2 | `email_gateway.manage`, `email_gateway.view` | active |
| `employees` | 1 | 2 | `employees.manage`, `employees.view` | active |
| `finance` | 6 | 10 | `payments.reconcile`, `subscribers.manage`, `subscribers.view`, `tickets.create` | active |
| `internal` | 0 | 5 | `internal.manage` | active |
| `inventory` | 1 | 0 | — | placeholder |
| `items` | 2 | 2 | `items.manage`, `items.view` | active |
| `live-maps` | 1 | 0 | `subscribers.view` | active |
| `main` | 3 | 0 | `internal.manage`, `internal.view`, `networks.manage`, `networks.view`, `subscribers.view` | active |
| `masterfile` | 1 | 0 | — | placeholder |
| `message-queue` | 0 | 1 | `email_gateway.manage` | active |
| `networks` | 18 | 25 | `networks.manage`, `networks.view`, `sms_gateway.manage`, `subscribers.manage`, `subscribers.view`, `tickets.create` | mixed |
| `reports` | 1 | 0 | — | placeholder |
| `roles` | 1 | 2 | `roles.manage`, `roles.view` | active |
| `sms-gateway` | 1 | 4 | `sms_gateway.manage`, `sms_gateway.view` | active |
| `subscriber-portal` | 7 | 1 | — | active |
| `subscribers` | 5 | 9 | `networks.view`, `subscribers.manage`, `subscribers.view` | active |
| `suppliers` | 1 | 0 | — | placeholder |
| `teams` | 3 | 3 | `teams.manage`, `teams.view` | active |
| `technician` | 20 | 15 | `payments.collect`, `tickets.process`, `tickets.view` | active |
| `tickets` | 5 | 7 | `tickets.create`, `tickets.manage`, `tickets.process`, `tickets.view` | active |
| `users` | 1 | 3 | `users.manage`, `users.view` | active |

## 7. Shared services (helpers)

| Helper | Key functions | Lines |
| --- | --- | ---: |
| `helpers/audit.php` | `audit_actor()`, `audit_add_columns()`, `audit_created_by()`, `audit_encode()`, `audit_log()`, `audit_update_columns()`, `soft_delete()` | 68 |
| `helpers/auth.php` | `auth_can()`, `auth_check()`, `auth_json_error()`, `auth_login()`, `auth_logout()`, `auth_require()`, `auth_require_any_role()`, `auth_require_permission()` … | 197 |
| `helpers/company.php` | `company_config()`, `company_config_save()`, `company_logo()`, `company_name()` | 56 |
| `helpers/cron_jobs.php` | `cron_db_timestamp_to_epoch()`, `cron_format_db_time()`, `cron_format_epoch()`, `cron_job_custom_delete()`, `cron_job_custom_get()`, `cron_job_custom_list()`, `cron_job_custom_log_key()`, `cron_job_custom_save()` … | 428 |
| `helpers/csrf.php` | `csrf_field()`, `csrf_require()`, `csrf_token()`, `csrf_validate()` | 34 |
| `helpers/database_backup.php` | `db_backup_create()`, `db_backup_create_table_sql()`, `db_backup_delete()`, `db_backup_dir()`, `db_backup_driver()`, `db_backup_dump()`, `db_backup_format_bytes()`, `db_backup_get()` … | 310 |
| `helpers/db_helper.php` | `db_count()`, `db_delete()`, `db_fetch_all()`, `db_fetch_one()`, `db_insert()`, `db_query()`, `db_update()` | 51 |
| `helpers/email_gateway.php` | `email_gateway_config()`, `email_gateway_config_save()`, `email_gateway_send()` | 326 |
| `helpers/env.php` | `env()`, `load_env()` | 54 |
| `helpers/freeradius.php` | `freeradius_alternate_username()`, `freeradius_plan_check_attributes()`, `freeradius_plan_rate()`, `freeradius_plan_reply_attributes()`, `freeradius_reject_apply()`, `freeradius_reject_clear()`, `freeradius_subscriber_check_attributes()`, `freeradius_subscriber_reply_attributes()` … | 284 |
| `helpers/ip_configuration.php` | `ip_config_delete()`, `ip_config_get()`, `ip_config_list()`, `ip_config_note_delete()`, `ip_config_note_get()`, `ip_config_note_list()`, `ip_config_note_move()`, `ip_config_note_save()` … | 113 |
| `helpers/message_queue.php` | `message_queue_list()`, `message_queue_process()`, `message_queue_push()`, `message_queue_push_batch()`, `message_queue_stats()` | 216 |
| `helpers/mikrotik.php` | `mikrotik_api_execute()`, `mikrotik_api_ret_token()`, `mikrotik_execute()`, `mikrotik_login_protocols()`, `mikrotik_ppp_secret_command()`, `mikrotik_ppp_secret_upsert_command()`, `mikrotik_telnet_execute()`, `mikrotik_telnet_normalize_paths()` | 427 |
| `helpers/olt.php` | `close()`, `normalizeAliveTime()`, `normalizeDetailValue()`, `normalizeOnuTime()`, `normalizeReason()`, `olt_deregist_badge()`, `olt_driver()`, `olt_link_status_by_serial()` … | 864 |
| `helpers/onu_alert.php` | `onu_alert_config()`, `onu_alert_config_defaults()`, `onu_alert_config_save()`, `onu_alert_create()`, `onu_alert_list()`, `onu_alert_message()`, `onu_alert_offenders()`, `onu_alert_open_count()` … | 473 |
| `helpers/onu_config.php` | `onu_config_ethernet_ports()`, `onu_config_mark_pushed()`, `onu_config_replace_rows()`, `onu_config_save()`, `onu_config_service_ports()`, `onu_config_wifi_ssids()`, `onu_get_config()`, `onu_null_str()` | 183 |
| `helpers/payments.php` | `payment_postpaid_email_parts()`, `payment_postpaid_receipt_message()`, `payment_prepaid_email_parts()`, `payment_prepaid_receipt_message()`, `prepaid_apply_extension()`, `prepaid_extension()` | 1396 |
| `helpers/permissions.php` | `permissions_all()`, `permissions_catalog()`, `role_permissions_from_db()` | 82 |
| `helpers/ping_monitor.php` | `ping_device()`, `ping_monitor_check()`, `ping_monitor_tick()`, `ping_run_action()`, `ping_target_delete()`, `ping_target_get()`, `ping_target_save()`, `ping_targets_list()` | 213 |
| `helpers/sms_gateway.php` | `sms_blast_latest()`, `sms_blast_record()`, `sms_failures_summary()`, `sms_gateway_build_payload()`, `sms_gateway_config()`, `sms_gateway_config_save()`, `sms_gateway_send()`, `sms_normalize_phone()` … | 285 |
| `helpers/soa_pdf.php` | `soa_generate_pdf()`, `soa_pdf_dir()`, `soa_render_html()` | 297 |
| `helpers/subscriber_portal.php` | `sub_portal_can_access_subscriber()`, `sub_portal_check()`, `sub_portal_find_subscriber_by_account_number()`, `sub_portal_is_linked()`, `sub_portal_link_account()`, `sub_portal_linked_accounts()`, `sub_portal_login()`, `sub_portal_logout()` … | 152 |
| `helpers/subscribers.php` | `subscriber_account_id()`, `subscriber_client_types()`, `subscriber_full_name()`, `subscriber_genders()`, `subscriber_generate_pin()`, `subscriber_generate_username()`, `subscriber_link_health_by_ids()`, `subscriber_parse_dob()` … | 215 |
| `helpers/teams.php` | `_ticket_to_point()`, `team_composition()`, `team_list_all_active()`, `team_list_for_user()`, `team_members_with_counts()`, `team_roster_by_role()`, `team_roster_employees()`, `team_roster_for_date()` … | 432 |
| `helpers/technician.php` | `tech_can()`, `tech_check()`, `tech_is_team()`, `tech_login()`, `tech_logout()`, `tech_pin_hash()`, `tech_pin_verify()`, `tech_require()` … | 117 |
| `helpers/validation.php` | `json_response()`, `normalize_mac()`, `trim_inputs()`, `validate_email()`, `validate_length()`, `validate_mac()`, `validate_required()` | 56 |
| `helpers/vendor/PhpTelnet.php` | `assertConnected()`, `matches()` | 224 |

## 8. Blueprint Studio (Python tooling)

```mermaid
flowchart LR
  DEV["Developer (Tkinter GUI / CLI)"] --> APP["blueprint_app/: scanner.py, cli.py, specs.py, renderer.py, gui.py, cards.py"]
  APP --> JSON["blueprint/project.json"]
  APP --> MD["blueprint/project.md"]
  APP --> SPEC["blueprint/features/<slug>.md"]
  SPEC --> BRIEF["blueprint/output/<slug>-ai-prompt.md"]
  BRIEF --> AI["AI coding agent"]
  AI --> CODE["PHP implementation + test + new migration + new docs"]
  CODE --> APP
```

## 9. Runtime, identity and deployment details

There is **no front controller**: `index.php`, `login.php`, `dashboard.php`, `logout.php`, `pages/**` and `ajax/**`
are direct entry points. Every one requires `bootstrap.php` once; then applies its own guard. The canonical
mutation sequence is: `bootstrap` → permission check → `csrf_require()` → `trim_inputs()` → validation →
`db_*()` helper → `audit_log()` / `soft_delete()` → `json_response()`.

Three independent session namespaces:

| Portal | Guard helper | Session keys | Notes |
| --- | --- | --- | --- |
| Admin / staff console | `helpers/auth.php` | `user_id`, `user` | DB-backed roles via `helpers/permissions.php`; `admin` = `*`, with hardcoded fallback map |
| Technician PWA | `helpers/technician.php` | `tech_user_id`, `tech_user` | PIN login, team scope, `payments.collect` for `field_leader` |
| Subscriber portal | `helpers/subscriber_portal.php` | `sub_portal_user_id`, `sub_portal_user` | Account ID `ACCT-(100000+id)`, link/unlink subscriber accounts |

Operational entry points:

- `migration.php` — CLI-only ledger runner over `database/migrations/` (123 files, lexicographic order,
  `migrations` ledger table). MySQL-only today; no down/rollback or checksum verification.
- `seeder.php` — CLI-only; seeds roles (`admin`, `staff`, `viewer`, `field_leader`) and demo users with `password_hash()`.
- `cron/scheduler.php` + `cron/*.php` — due-job dispatch for ping monitoring, ONU alerts, OLT polling, GPS sync,
  reminders and message queue delivery.
- `scripts/olt_poller.php` — OLT/ONU polling script.
- `setup.php` — present but empty; no installer flow.

UI shell: pages include `templates/partials/sidebar.php` and `templates/partials/topbar.php` directly
(`templates/layouts/` is empty). The sidebar builds `$sidebarNav` filtered by `auth_can()` and shows live badges
for LOS subscribers and unauthorized ONUs. `assets/js/crud.js` centralises DataTables setup, with the sequential
`#` first column generated in `drawCallback`.

Security hardening: root and sensitive-folder `.htaccess` files block dotfiles (`.env`), `.sql`, logs, config,
helpers, cron, scripts, backups and blueprint tooling from web access; session cookies are `HttpOnly`,
`SameSite=Lax`, `Secure` on HTTPS with strict mode enabled.

## 10. Known gaps and caveats

- **placeholder-pages** — 8 module pages are still placeholder templates. Affected: `pages/departments/index.php`, `pages/inventory/index.php`, `pages/masterfile/index.php`, `pages/networks/health-monitoring.php`, `pages/networks/ip-pool.php`, `pages/networks/topology-tree.php`, `pages/reports/index.php`, `pages/suppliers/index.php`
- **sqlite-translation-empty** — MySQLToSQLitePDO is an empty class, so the documented SQLite translation layer is not implemented. Affected: `config/database.php`
- **setup-empty** — setup.php exists but is empty. Affected: `setup.php`

Additional caveats from source review:

- SQLite is a configured driver, but `MySQLToSQLitePDO` is empty and MySQL-specific SQL remains
  (`DATE_SUB`, `GROUP_CONCAT`, `IFNULL`), so MySQL is the effective target.
- `migration.php` ignores `DB_DRIVER` and always connects with MySQL.
- `templates/layouts/` is empty; there is no layout engine.
- `django_app/` contains no Python sources; it is an inactive scaffold.
- `blueprint/output/` currently contains no generated briefs; several feature specs are stubs.
- Dashboard KPI cards and some active-session names are front-end demo data, not database reads.
