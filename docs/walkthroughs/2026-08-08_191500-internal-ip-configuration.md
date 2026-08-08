# Walkthrough — Internal Module with IP Configuration (Main menu)

## Summary

Replaced the placeholder **Main > Internal** page with a real module page containing
four tabs: **IP Configuration**, **Issue**, **Milestone**, and **Others**. The **IP
Configuration** tab is a full CRUD: a DataTable of CIDR records with Notes, add/edit via
a modal, a view modal that lets the user switch to edit mode and update the record
in place, and soft delete. The Issue, Milestone, and Others tabs are placeholders until
their fields are defined.

## Purpose

The Internal module is the home for the ISP's internal records. IP Configuration tracks
internal subnets (CIDR + notes) used for planning and reference. Building it first gives
a repeatable CRUD pattern that the Issue and Milestone tabs will reuse.

## Scope

- New `ip_configurations` table.
- New `internal` permission module (`internal.view`, `internal.manage`).
- Full page replacement for `pages/main/internal.php`.
- Save/delete AJAX endpoints, helper, and JS wiring.
- Tests for the page, endpoints, permissions, and helpers.

## Technical Details

- **Migration `20260808190000_create_ip_configurations.sql`** (applied via
  `php migration.php`):
  - Creates `ip_configurations` (`id`, `cidr VARCHAR(64)`, `notes TEXT`, full
    audit/soft-delete columns).
  - Idempotently grants `internal.view` + `internal.manage` to `staff` and
    `internal.view` to `viewer` in `role_permissions`.
- **Permissions wiring:**
  - `helpers/permissions.php` catalog: `'internal' => ['internal.view', 'internal.manage']`.
  - `helpers/auth.php` fallback maps: staff gets view+manage, viewer gets view.
  - `templates/partials/sidebar.php`: the existing Internal entry is now gated by
    `internal.view`.
- **Helper `helpers/ip_configuration.php`:** `ip_config_list()`, `ip_config_get($id)`,
  `ip_config_save($data, $id)`, `ip_config_delete($id, $remarks)` — standard
  DB/audit/soft-delete CRUD.
- **Endpoints:**
  - `ajax/internal/ip_config_save.php` — guarded by `internal.manage`, `csrf_require()`,
    trims input, validates CIDR (required, ≤64) and notes (≤2000), audits add/update,
    returns `json_response`.
  - `ajax/internal/ip_config_delete.php` — guarded by `internal.manage`, `csrf_require()`,
    soft-deletes (audit + optional remarks).
- **Page `pages/main/internal.php`:** guarded by `internal.view`. Tab navigation follows
  the items page pattern (`internal.php?tab=...`). The IP Configuration pane shows a
  DataTable (`#`, CIDR, Notes, Actions) with the required incrementing `#` first column,
  plus an Add button for manage users. Two modals:
  - `ipConfigModal` — add/edit form (CIDR + Notes).
  - `ipConfigViewModal` — read-only view of CIDR/Notes with an **Edit** button that
    swaps in the editable form and an **Update** button that posts to the save endpoint
    with the record id. This satisfies "view, then edit and update".
- **JS `assets/js/crud.js`:** `CRUD.initInternal` initializes the table and wires the add
  button, edit buttons, view modal (display → edit toggle), the inline update submit, and
  delete confirmations — all posts carry the CSRF token.

## Files Modified

- Created: `database/migrations/20260808190000_create_ip_configurations.sql`
- Created: `helpers/ip_configuration.php`
- Created: `ajax/internal/ip_config_save.php`
- Created: `ajax/internal/ip_config_delete.php`
- Created: `pages/main/internal.php`
- Created: `tests/test_internal_ip_config_20260808190000.php`
- Modified: `helpers/permissions.php`, `helpers/auth.php`,
  `templates/partials/sidebar.php`, `assets/js/crud.js`,
  `project-init/structure.md`
- Test maintenance: `tests/test_sidebar_categories_20260801_095435.php` now treats
  `pages/main/internal.php` (and the previously-stale `pages/items/index.php`) as built
  pages instead of placeholders.

## Database Impact

- New `ip_configurations` table (additive, no data loss).
- Two `role_permissions` rows granted to `staff`, one to `viewer` (idempotent).

## API Impact

- New endpoints: `POST ajax/internal/ip_config_save.php`,
  `POST ajax/internal/ip_config_delete.php` (both `internal.manage` + CSRF).

## Infrastructure Impact

- None.

## Risks

- Low. CIDR/notes are stored as text; endpoints are permission- and CSRF-guarded and
  every change is audited. No shell execution involved.

## Rollback Considerations

- Remove the tab page, endpoints, helper, and JS; a future migration could drop
  `ip_configurations` (with explicit approval per DB safety policy).

## Testing Performed

- `php migration.php` applied `20260808190000_create_ip_configurations.sql`.
- `php tests/test_internal_ip_config_20260808190000.php` — 59/59 assertions pass.
- `php -l` lint clean on all new/modified PHP files.
- Regression: roles 49/49, auth/audit 59/59, sidebar categories 90/90 (stale
  placeholder assertions updated for the now-real Internal and Items pages).

## Compatibility Notes

- The Internal menu was previously visible to every authenticated user; it remains
  visible to staff/viewer via the new `internal.view` permission, and admin retains
  wildcard access.
- Issue, Milestone, and Others tabs are placeholders pending field definitions.

## Future Considerations

- Add CRUD to the Issue and Milestone tabs (define their fields first).
- Add CIDR format validation (regex or IP-tool based).
