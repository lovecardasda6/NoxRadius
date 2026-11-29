# Implementation history — 2026-11-29_125255 — Module Mapper in-app action buttons

## Timeline

1. User requested a button instead of running a command.
2. User clarified that the buttons should be in-app action buttons.
3. Existing CLI, model, report export and generator paths were inspected.
4. An ACTIONS panel with four buttons was added to `module_map_app/gui.py`.
5. Handlers were added for validation, report export, regeneration and tests.
6. Python and PHP regression tests were added.
7. All Python suites and the GUI smoke test passed; live-map validation found
   0 problems.
8. New append-only documentation was created and guidelines Section 26 appended.

## Lineage

- Extends `docs/walkthroughs/2026-11-29_123838_tree-expansion.md`.
- Preserves all current user edits in `module_map/module_map.json`.
- Current usage: `docs/technical/2026-11-29_125255_in-app-action-buttons-usage.md`.

## Notes

- No migration, seed, schema or database record was touched.
- Previous documentation files remain immutable history.
