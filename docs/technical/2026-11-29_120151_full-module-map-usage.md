# Usage guide — 2026-11-29_120151 — Full NoxRadius module map

## Open the full map

```powershell
python -m module_map_app
```

The left tree now contains these top-level areas:

1. Main
2. Masterfile
3. CRM
4. Finance
5. Networks
6. Inventory
7. Ticket
8. System
9. Technician Portal
10. Subscriber Portal
11. Application Entry Points
12. Backend (AJAX Endpoints)
13. Helpers & Configuration
14. Scheduled Jobs
15. Database Tables

Because the tree is large, use the search box above it. Search matches module
names, kinds, paths, descriptions and entry titles, and automatically reveals
ancestor nodes.

## What is mapped

- **Sidebar areas and menus** carry the page key, target path and permission.
- **Pages** include direct sidebar targets, detail/auxiliary pages, partials,
  separate portal pages and pages with no sidebar link.
- **Backend (AJAX Endpoints)** groups 106 endpoints by folder.
- **Helpers & Configuration** lists shared PHP libraries and config files.
- **Scheduled Jobs** lists cron and script entry points.
- **Database Tables** groups all 73 migrated tables into 8 domains.

## Connections

Use the **Connections** tab to see module-to-table relationships. Examples:

- CRM Subscribers → `subscribers` (approved columns only)
- LOS Subscribers → `subscriber_onu` and `onu_link_status`
- OLT Management → `olt_devices`
- Tickets → `tickets` / `ticket_subscribers`
- System → Audit Log → `audit_logs`

Select any module to see its own connections; select an area to inspect all
connections involving that area.

## Regenerating the map

```powershell
python scripts/build_full_module_map.py
python scripts/build_full_module_map.py --data path\to\alternate.json
python -m module_map_app validate
python -m module_map_app report --output module_map\noxradius-module-map.md
```

The generator is idempotent and preserves the existing CRM seed. It does not
read a live database; table names and purposes come from migration files.

## Tests

```powershell
python tests/test_module_map_app_20261129_115338.py
python tests/test_full_module_map_20261129_120151.py
```

PHP test files are provided for environments with PHP installed.
