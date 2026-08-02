# Walkthrough — Revert Nodes → NAP Rename

- **Timestamp:** 2026-08-01 10:54:48 UTC
- **Change ID:** NXR-20260801-105448
- **Author/Agent:** AI assistant (opencode)

## Summary

The user decided the Nodes → NAP rename was not needed, so this walkthrough documents reverting every part of NXR-20260801-110000-related rename work back to the `nodes` terminology. All user-facing labels, file names, AJAX endpoints, JS wiring, and the database table are restored to their original state.

## What was done

1. **Database** (append-only policy):
   - Added `database/migrations/20260801105200_rename_naps_to_nodes.sql` (new timestamped migration, not an edit to the original) and applied it via `migration.php`.
   - Renames `naps` → `nodes`, index `idx_naps_parent` → `idx_nodes_parent`, and FK `fk_naps_parent` → `fk_nodes_parent`, using information_schema guards so it is idempotent. Data was preserved.
   - Verified with `SHOW CREATE TABLE nodes`: `nodes` table with `idx_nodes_parent` index and `fk_nodes_parent` constraint.
2. **Files renamed back:**
   - `pages/networks/naps.php` → `pages/networks/nodes.php`
   - `ajax/networks/save_nap.php` → `ajax/networks/save.php`
   - `ajax/networks/delete_nap.php` → `ajax/networks/delete.php`
   - `ajax/networks/search_naps.php` → `ajax/networks/search_nodes.php`
3. **Content reverted:**
   - `pages/networks/nodes.php`: SQL back to `FROM nodes`, title/`$pageTitle`/`$activePage` back to Nodes, all NAP labels → Node, modal ids `nodeModal`/`nodeForm`/`nodeId`/`nodeSaveBtn`/`addNodeBtn`, table id `nodesTable`, `initCrud('nodes')`.
   - `ajax/networks/save.php`, `delete.php`, `search_nodes.php`: table refs and audit module strings back to `nodes`, messages back to "Node ...".
   - `templates/partials/sidebar.php`: back to `['page' => 'nodes', 'label' => 'Nodes', ...]`.
   - `assets/js/crud.js`: `CRUD.initNaps` → `CRUD.initNodes`, `#napsTable` → `#nodesTable`.
   - `pages/networks/live-map.php` was never modified; it already used `nodes`.

## Verification

- `php -l` clean on `nodes.php`, `save.php`, `delete.php`, `search_nodes.php`.
- Full test run:
  - auth_audit 59, homepage 18, landing 34, login_dashboard 29, networks_livemap 19, networks_nodes 56, sidebar_categories 108 — all passed.
  - env_config 10/12 — **pre-existing failure, unrelated to this revert** (`.env` `APP_URL=https://noxradius.test/` vs. the test's expected `/NoxRadius`; no env/config file was touched).

## Notes

- Both the forward rename migration and the reverse migration remain recorded in the `migrations` table per the append-only policy; no historical migration was edited or deleted.
- Audit log entries created under the `naps` module during the brief rename window are historical and left untouched.
