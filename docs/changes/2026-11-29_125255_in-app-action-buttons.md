# Condensed change record — 2026-11-29_125255 — Module Mapper in-app action buttons

**Change:** Added ACTIONS buttons to the Module Mapper GUI.

**Buttons:** Validate, Export Report, Regenerate Map, Run Tests.

**Implementation:** `module_map_app/gui.py` now exposes four handlers. Export
reuses the existing Report tab handler. Regenerate lazily calls the canonical
generator, preserves existing modules/entries/connections and reloads the app.
Run Tests executes `tests/test_*.py` with `sys.executable`.

**Data:** Live map left untouched at 384 modules, 5 entries and 25 links.

**Tests:** Original 9/9, full-map 2/2, menu-order 5/5, tree-expansion 4/4,
action-buttons 6/6; validation 0 problems; GUI smoke test passed. PHP test
provided but not run.

**Database:** None. No migration, seeder, schema or record change.

**Docs:** New append-only records only; guidelines Section 26 appended.
