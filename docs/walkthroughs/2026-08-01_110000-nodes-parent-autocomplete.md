# Walkthrough — Nodes Parent Autocomplete

- **Timestamp:** 2026-08-01 11:00:00 UTC
- **Change ID:** NXR-20260801-110000
- **Author/Agent:** AI assistant (opencode)

## Summary

Replaced the Parent Node `<select>` in the Nodes Add/Edit modal with a search-as-you-type autocomplete. With potentially thousands of NAPs, a preloaded scrollable dropdown was impractical; the new control queries the database server-side as the user types and returns a limited result set.

## What was done

1. **`ajax/networks/search_nodes.php`** — new endpoint:
   - Requires `networks.view` permission (JSON 403 otherwise).
   - Reads `?term=`, matches nodes by `name LIKE` or `type LIKE` (prepared statement), limits to 20 rows, returns `id/name/type/is_active`.
   - With an empty term, returns the first 20 nodes by name.
2. **`pages/networks/nodes.php`**:
   - Parent field is now a text input `#parent_search` with a hidden `#parent_id`, an `#parentDropdown` container, and a `#parentCurrent` helper line (shows selected parent or a Clear link).
   - Row `data-*` attributes now include `data-parent-name` so edit can repopulate the search box.
   - The dropdown is wrapped in `.autocomplete-wrap` for correct absolute positioning.
3. **`assets/js/crud.js`** — `CRUD.initNodes` gained an autocomplete controller:
   - Debounced 300 ms AJAX search as the user types (300 ms timer).
   - Renders results in `.autocomplete-dropdown` with name, type badge, and Active/Inactive status badge.
   - Keyboard support: ArrowDown/ArrowUp to move, Enter to select, Escape to close.
   - Mouse: hover highlight, mousedown selects; clicking outside closes.
   - `setParent(id, name)` sets the hidden id, shows the selected parent, and offers a Clear link.
   - Added `CRUD.escHtml` helper for safely rendering node names/types in the dropdown.
   - Edit/Add flows call `setParent` with row data or reset it.
4. **`assets/css/dashboard.css`** — added `.autocomplete-wrap`, `.autocomplete-dropdown` (+ `.show`, `.autocomplete-item`, `.autocomplete-empty`, hover/active states).

## Verification

- `php -l` clean on `search_nodes.php`, `nodes.php`, `crud.js`.
- `tests/test_networks_nodes_20260801_102131.php` — 56 passed, 0 failed.

## Notes

- Server-side search scales to thousands of nodes; only up to 20 matches are sent per keystroke.
- No schema or migration changes; `parent_id` still submits the selected node id to the existing save endpoint.
