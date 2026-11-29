# Interpreted prompt — 2026-11-29_142258 — Hide four sidebar menu entries

## Request

Remove or hide these sidebar menu entries after checking whether they are unused
or unreferenced:

- Main → Monitoring
- Main → High Readings
- Main → Unauthorized ONU
- CRM → LOS Subscribers

## Interpretation

- "Remove or hide" is treated as removing the navigation entries from
  `templates/partials/sidebar.php`.
- Page files are retained. This is the non-destructive option and is required
  because two of the pages still have inbound in-app links.
- CRM Monitoring and Networks Health Monitoring remain untouched.
- Badge count queries tied to the removed Unauthorized ONU and LOS Subscribers
  menus are removed because they become unused.

## Scope boundaries

- No page file deletion.
- No migration, schema, seeder, or persistent database record change.
- No change to the CRM Monitoring permission model or read-only behavior.
