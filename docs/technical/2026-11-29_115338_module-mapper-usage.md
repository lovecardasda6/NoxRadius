# Usage guide — 2026-11-29_115338 — NoxRadius Module Mapper

## Launch

Double-click `module_map_launcher.pyw` on Windows, or run:

```powershell
python -m module_map_app
```

Headless commands:

```powershell
python -m module_map_app init
python -m module_map_app validate
python -m module_map_app report --output module-map.md
python -m module_map_app seed-info
```

Use `--data <path>` to work on a different JSON map file.

## Data file

`module_map/module_map.json` — plain JSON with `nodes`, `entries` and `links`.
Writes are atomic. Delete or restore the file to start over with the seed on the
next launch (`init`).

## Mapping a module

1. Select the parent module in the left tree (e.g. **CRM → Subscribers →
   Read/Update**).
2. Click **Add Child** for a nested menu, page, section or tab; **Add Sibling**
   for an item at the same level.
3. Fill Name, Kind, optional file path and Description.
4. Use Move Up / Move Down to reorder, Edit Module / Save Changes to refine,
   and Delete with confirmation (cascades to children).

## Adding a feature or change log

1. Select the module — for example the seeded **New Tab (example: Bla Bla Bla)**
   under CRM Subscribers → Read/Update.
2. Open **Features / Change Logs** and click **Add Entry**.
3. Choose Type (`Feature`, `Change Log`, `Idea`, `Bug Fix`), title, status and
   details.
4. In **Source table** and **Columns**, record the table and the *only* columns
   the feature may use (comma separated). This is how the map expresses
   "connected to this module / pull from this table using only these columns".
5. Optionally pick a **Linked module** and an author.
6. Tick **Include child modules** to see entries from descendants of the
   selected module.

## Recording connections

Open **Connections**, click **Add Connection**, then choose the source module,
relation (connected to / pulls from / writes to / depends on), target module,
table, columns and a note. The seeded CRM Monitor links show the intended
format.

## Exporting

Open **Report** and click Refresh, Copy or Export Markdown. Every list in the
report begins with a sequential `#` column, matching the project's table
convention.

## Test commands

```powershell
python tests/test_module_map_app_20261129_115338.py
php tests/test_module_mapper_20261129_115338.php
```

The PHP test is provided for environments where PHP is installed; it was not
executed during this change because no PHP binary was available.

## Safety note

This tool never opens a NoxRadius database connection. Any new column or table
for the planned Monitor feature still requires a NEW timestamped migration under
`database/migrations/`; existing migrations must never be edited.
