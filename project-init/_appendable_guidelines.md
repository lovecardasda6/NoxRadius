# Appendable Development Guidelines

Use this file as a living reference for coding standards, best practices, and conventions to follow across the project. Add new rules as the project evolves.

---

## 1. Input Sanitization

### Trim All Form Fields Before Saving
- Every string field from `$_POST` should be trimmed with `trim()` before being stored in the database
- Applies to all modules: suppliers, items, tickets, subscribers, inventory, etc.
- Example:
  ```php
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  ```
- **Status:** Not yet implemented project-wide. To be applied incrementally.

---

## 2. Database Migrations

### Rules
- Never edit existing migration files
- Always create new timestamped migration files
- Use format: `YYYYMMDDHHMMSS_descriptive_name.sql`
- Migrations must be additive when possible

---

## 3. Naming Conventions

### Files
- Lowercase with underscores: `supplier_invoice_items.php`
- Match table names when creating modules

### Database Columns
- `snake_case` for column names
- Use full words, not abbreviations (except well-known: `qty`, `amt`, `tin`)

### JavaScript
- `camelCase` for variables and functions
- `PascalCase` for constructors
- `kebab-case` for CSS classes and IDs

---

## 4. Error Handling

### AJAX Endpoints
- Always return JSON with `success` boolean and `message` string
- Wrap database operations in try-catch where feasible
- Validate CSRF token on all POST/PUT/DELETE endpoints

### Frontend
- Show user-friendly error messages via Swal.fire or inline status elements
- Disable submit buttons during AJAX requests to prevent double-fire
- Re-enable buttons in `complete()` / `always()` callback
- **IMPORTANT:** When attaching form submit handlers, use `.off('submit').on('submit', ...)` instead of `.submit(...)` to prevent duplicate handler stacking
  - WRONG: `$('#myForm').submit(function(e) { ... });` ❌ Handlers stack if called multiple times
  - RIGHT: `$('#myForm').off('submit').on('submit', function(e) { ... });` ✓ Ensures only one handler is attached
  - This prevents multiple form submissions when modals are opened repeatedly or code runs multiple times

---

## 5. Security

- All POST endpoints must verify CSRF token (except idempotent GET requests)
- Auth check at the top of every page: `auth_require()` and `auth_require_role()` where applicable
- Never trust client-side data; validate and sanitize server-side
- Use `htmlspecialchars()` when outputting user-supplied data in HTML context

---

## 6. UI Consistency

### Buttons
- Primary actions: `btn-primary`
- Destructive actions: `btn-danger`
- Location/map actions: `btn-outline-danger`
- Secondary actions: `btn-outline-secondary`

### Forms
- Use `<span class="text-danger">*</span>` for required field labels
- Use Bootstrap grid (`row` > `col-md-*`) for field layout
- Disable submit button on form submit, re-enable on complete

### Modals
- Use `btn-close` for close button in modal headers
- Include `csrf_field()` inside modal forms

---

## 7. Code Comments

- Add comments only when the logic is non-obvious or complex
- Do not add redundant comments that restate the code
- Use `//` for single-line and `/* */` for multi-line comments

---

## 8. Performance Considerations

- Avoid N+1 queries inside loops — batch fetch data with `WHERE IN()` when possible
- Use `UNIQUE KEY` constraints to enforce data integrity instead of SELECT-check-then-INSERT patterns
- For GPS tracking and similar periodic tasks, prefer `watchPosition` / `visibilitychange` over raw `setInterval`

---

## 9. GPS / Location Features

- Use `enableHighAccuracy: true` for field devices
- Use `maximumAge: 30000` to avoid stale cache
- Always provide a manual fallback button for on-demand location reports
- PWA: Use `visibilitychange` listener to re-post location when app returns to foreground

---

## 10. Changelog & Documentation

Every feature change must create:
1. `docs/prompts/YYYY-MM-DD_HHMMSS-feature-name.md` — Full prompt conversation
2. `docs/prompts/raw/YYYY-MM-DD_HHMMSS-feature-name.md` — Raw unedited prompt
3. `docs/walkthroughs/YYYY-MM-DD_HHMMSS-feature-name.md` — Technical walkthrough
4. `docs/feature/changelog/<module>/change_log_YYYY-MM-DD_HHMMSS.md` — Change log
5. `docs/changes/YYYY-MM-DD_HHMMSS-feature-name.md` — Condensed changelog

---

## 11. PHP Test After Implementation

### Rule
- After any implementation (new feature, bug fix, refactor), a **PHP test script** must be created and run to verify the changes
- The test script lives in `tests/` directory with naming: `test_{feature_name}_{YYYYMMDD_HHMMSS}.php`
- The test must cover:
  - Basic functionality: does the new code run without errors?
  - Edge cases: empty inputs, invalid data, boundary values
  - Permission/security: unauthorized access is rejected
  - Data integrity: database state is correct before and after
- The test script should output clear pass/fail results and exit with code 0 on success
- If `tests/` directory does not exist, create it
- Run the test script before marking implementation complete

### Accompanying Documentation
After implementation and before marking complete, create all required documentation files as described in Section 10 (Changelog & Documentation).

---

## 12. Append-Only Rule

- Add new guidelines to this file as new sections
- Never remove or rewrite existing guidelines
- Mark outdated guidelines with a `**(Deprecated)**` note instead of deleting
- This file is append-only, same as migration and documentation history

---

## 13. DataTables

### Incremental Row Number Column

- EVERY DataTable MUST display an incrementing number in the first column showing the row's position within the currently displayed dataset
- The counter is always sequential starting at `1`, not tied to database primary keys or pagination offsets
- Examples:
  - Server-side rendering: number each row as `$index + 1` while looping the current page's result set
  - Client-side DataTables: use the `columns.render` callback with `DT_RowIndex` or the row index from the API
  - DataTables 1.10+: `{ data: null, render: function (data, type, row, meta) { return meta.row + 1; } }`
- With pagination, the count must continue across pages (e.g., page 2 starts after the last count of page 1) OR restart per page — follow the existing module convention; if unspecified, restart per page
- The column header should be `#` (or `No.`)

---

## 14. Database Portability (MySQL & SQLite)

### Abstracted Querying
- The project supports both **MySQL** and **SQLite** via a Factory pattern and a translation layer.
- Never use raw database drivers (`mysqli`, etc.). Always use `db_helper.php` functions (`db_query`, `db_fetch_all`, etc.) or the `DatabaseFactory` / `get_db_connection()`.

### MySQL to SQLite Translation
- When writing MySQL queries, ensure they are compatible with the translation layer in `config/database.php`.
- The `MySQLToSQLitePDO` class automatically handles many MySQL-isms, but developers must verify compatibility for:
  - **Date Functions**: Prefer `NOW()`, `CURDATE()`, `DATE_ADD()`, `DATE_SUB()`, and `DATEDIFF()` as they are emulated.
  - **String Functions**: `CONCAT()` and `GROUP_CONCAT()` are supported.
  - **Logic Functions**: `IFNULL()` is emulated.
- **Complex Logic**: If a new MySQL function is required that isn't yet supported, you MUST add a corresponding emulation function or regex translation to the `MySQLToSQLitePDO` class in `config/database.php`.
- **Joins & Subqueries**: Keep queries standard when possible to ensure cross-database compatibility.

### Migrations
- Migration SQL files should be written in MySQL syntax. The translation layer will handle the conversion to SQLite on-the-fly during the migration process.

---

## 15. Audit Log Rules

### Purpose
- EVERY change to employees (and branches) MUST be recorded in `audit_logs` for future analysis and traceability.
- The audit trail is append-only. Audit records are NEVER edited, deleted, or rewritten.

### Required Columns
- `user_id` + `username` — the user who performed the action
- `created_at` — when the action was performed
- `module` — the affected module (e.g., `employees`, `branches`)
- `action` — the operation type: `add`, `update`, or `delete`
- `description` — human-readable summary of what changed
- `prev_record` — JSON snapshot of the record BEFORE the change (NULL on add)
- `new_record` — JSON snapshot of the record AFTER the change (NULL on delete)

### Implementation Rules
- Always use `audit_log($module, $action, $description, $prevRecord, $newRecord)` from `helpers/audit.php`.
- Use `audit_encode($record)` to serialize record snapshots to JSON.
- On **add**: `prev_record = NULL`, `new_record = full new row`.
- On **update**: `prev_record = full row before`, `new_record = full row after` (snapshot BEFORE applying the update).
- On **delete**: `prev_record = full row being deleted`, `new_record = NULL`.
- Capture the `prev_record` BEFORE the write operation, not after.
- Always log inside the same request that performs the mutation, right after the DB write succeeds.
- Every CRUD AJAX endpoint for employees/branches MUST write an audit entry.

### Display
- The Audit Log page (`pages/audit/index.php`) lists records newest-first with the action shown as a colored badge (`add`=success, `update`=warning, `delete`=danger) and a viewer modal comparing `prev_record` vs `new_record`.

---

## 16. Authorization & Roles

### Role-Based Access Control
- Every authenticated user has a `role`: `admin`, `staff`, or `viewer` (see `helpers/auth.php`).
- Permission checks are done via `auth_can($permission)` and enforced with `auth_require_permission($permission)`.
- `admin` has wildcard (`*`) access to everything.
- Permission map lives in `auth_role_permissions()` in `helpers/auth.php`.

### Role Permissions
- **admin**: `*`
- **staff**: `branches.view`, `branches.manage`, `employees.view`, `employees.manage`, `audit.view`
- **viewer**: `branches.view`, `employees.view` (read-only)

### Page Rules
- Call `auth_require_permission()` at the TOP of every page and every AJAX endpoint before any output.
- Hide management buttons (`Add`, `Edit`, `Delete`) when the user only has `.view` permission.
- Role changes require an admin account.

---

## 17. Record Audit Columns & Soft Delete

### Purpose
- Business records (suppliers, items, tickets, subscribers, inventory, NAS, nodes, branches, employees, etc.) MUST track who created/updated/deleted them and when, and MUST support **soft delete** instead of permanent deletion.

### Required Columns
Every business table MUST include these columns:

| Column | Type | Purpose |
| --- | --- | --- |
| `created_by` | INT UNSIGNED NULL | ID of the user who created the record |
| `updated_by` | INT UNSIGNED NULL | ID of the user who last updated the record |
| `created_at` | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP | When the record was created |
| `updated_at` | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | When the record was last updated |
| `deleted_by` | INT UNSIGNED NULL | ID of the user who soft-deleted the record (NULL = not deleted) |
| `deleted_at` | DATETIME NULL | When the record was soft-deleted (NULL = not deleted) |
| `deleted_remarks` | VARCHAR(255) NULL | Optional reason/remarks for the deletion |

### Soft Delete Rules
- **Never permanently delete a business record.** Use soft delete: set `deleted_at`, `deleted_by`, and optionally `deleted_remarks` instead of calling `db_delete`.
- Soft-deleted records MUST be excluded from default list queries (e.g., `WHERE deleted_at IS NULL`).
- The UI may offer a filter/tab to view deleted records, and optionally restore them (restore = clear `deleted_at`/`deleted_by`/`deleted_remarks`).
- "Delete" buttons in the UI perform a soft delete and record an audit entry with action `delete`.
- Restoring a record MUST record an audit entry with action `update` (or `restore` if introduced later) showing the before/after state.
- The audit trail in `audit_logs` (Section 15) remains the permanent append-only history; the `deleted_*` columns complement it at the row level.
- Foreign key references from child records to a soft-deleted parent remain valid (parent is not removed), preserving referential integrity.

### Insert/Update Rules
- On **insert**: set `created_by` and `created_at` (created_at defaults automatically). Do NOT set `updated_by` on insert unless the record is immediately updated.
- On **update**: set `updated_by` to the current user id; `updated_at` updates automatically via `ON UPDATE CURRENT_TIMESTAMP`.
- All CRUD AJAX endpoints MUST capture the current user id from the session (`$_SESSION['user_id']`) and persist the appropriate audit column.

### Implementation Notes
- Add a new migration for any existing table that needs these columns; do not edit old migrations (Section 2).
- Use a `NULL deleted_at` check for "active" records in queries.
- When writing new migrations, always include these columns for new business tables.

---

## 18. Searchable Subscriber Combobox

### Purpose
- Subscriber pickers in forms MUST be a type-to-search combobox (searchable dropdown), not a plain `<select>`, so operators can find subscribers by name OR Account ID even with thousands of records.

### Account ID Convention
- The Account ID is always `ACCT-` + (`100000` + `subscriber.id`), e.g. subscriber id `42` displays as `ACCT-100042`.
- The Account ID MUST always be appended to the subscriber name wherever a subscriber is displayed in a picker/dropdown.
- Display format: `Name` followed by `ACCT-<id>` (e.g. `Juan Dela Cruz ACCT-100042`).

### Search Behavior
- Typing MUST match the subscriber name **or** the Account ID.
- If the typed term is numeric, match against the Account ID (substring match is acceptable); otherwise match the name.
- Filter against the already-loaded subscriber list where feasible (preloaded server-side), or query `ajax/subscribers/search.php` for server-side search.
- Render at most 20 suggestions in an absolutely-positioned dropdown (`z-index` high enough to overlay form fields, `max-height` with `overflow-y: auto`).

### Interaction
- Click selects the subscriber and sets a hidden `<input type="hidden" name="subscriber_id">`.
- The selected value display in the input/readout MUST include the Account ID.
- Escape closes the dropdown; clicking outside closes it.
- Debounce keystrokes (~150–250 ms) before searching.

---

## 19. Documentation Hold (SUSPENDED)

### Status: SUSPENDED by user on 2026-08-07

- DO NOT create any documentation files for now — this includes `docs/walkthroughs/`,
  `docs/changes/`, `docs/prompts/`, `docs/prompts/raw/`, and
  `docs/feature/changelog/<module>/` entries.
- DO NOT create `docs/prompts/raw/*.md` or `docs/prompts/*.md` files for changes.
- Section 10 (Changelog & Documentation) and Section 11's accompanying-documentation
  requirement are temporarily suspended until the user explicitly says so.
- Implementation work continues normally: code changes, migrations, and PHP tests
  are still required and verified.
- When the user re-enables documentation, resume creating the full timestamped
  documentation set for each change.
- **This section itself was appended to the guidelines per the user's explicit
  request on 2026-08-07.**

---

## 20. Node Map Display Rules

### Pin Markers & Status Colors
| Status | Pin Color | Hex | Meaning |
|--------|-----------|-----|---------|
| Active | Green | `#16a348` | Confirmed node, `is_active = 1` |
| Inactive | Red | `#dc2626` | Confirmed node, `is_active = 0` |
| Unconfirmed | Gray | `#9ca3af` | Pending admin approval |

- Pin popups must include a **status badge** (Active / Inactive / Unconfirmed) using the same color

### Radius / Coverage Circle
- If `coverage_m` is set, draw a **circle** around the node using the same status color (green / red / gray)
- Circle style: `fillOpacity: 0.06`, `weight: 1.5`, `dashArray: "6 4"`
- Applies to **all nodes** whenever `coverage_m` has a value

### Connection Lines
- **Every node** that has a `parent_id` whose parent is also on the map MUST have a **polyline** connecting child → parent
- Line color = the child node's `line_color` (status color is only for pin + radius)
- Line style: `weight: 3`, `opacity: 0.8`

### Shared Helper Pattern
To avoid duplication across map handlers (`btnNodeMap`, `btnUnconfirmedMap`, etc.), extract shared JS functions:
- `getNodeColor(row, isUnconfirmed)` — returns the correct color based on status
- `buildMapRows(selector, nodeMap, bounds)` — iterates rows, adds pins + radius circles
- `drawLines(nodeMap, bounds)` — draws connection polylines
- `openMapModal(title, bounds)` — fits bounds and opens modal

---

## 21. Documentation Hold Lifted for Blueprint Studio Change Log

### Status: Re-enabled by explicit user request on 2026-11-27

- The user explicitly requested a change log for the Python blueprint application and asked that the open-source project be highlighted so users can implement new features with it.
- Documentation creation is allowed for this change only, following the immutable append-only rules.
- Do not edit or overwrite any existing documentation file.
- Create new timestamped records for the Blueprint Studio change log, walkthrough, implementation history, prompt records, and usage guide.
- If future documentation is requested, create new timestamped files rather than modifying these records.

---

## Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-05-23 | User request | 1. Input Sanitization | Trim all form fields before saving |
| 2026-05-23 | User request | All sections | Initial guidelines created |
| 2026-05-23 | User request | 11. PHP Test After Implementation | Added requirement for PHP test scripts after every implementation |
| 2026-05-23 | User request | 10. Changelog & Documentation | Added raw prompt requirement, tied docs to test phase |
| 2026-05-23 | User request | 11. PHP Test After Implementation | Added accompanying documentation requirement |
| 2026-05-24 | User request | 13. DataTables | Added incremental row numbers convention for all DataTables |
| 2026-05-24 | User request | — | Removed Stage Stock module, merged into Expenses request/issuance workflow |
| 2026-05-31 | User request | 14. Database Portability | Added MySQL to SQLite translation requirements and Factory pattern mandates |
| 2026-08-01 | User request | 13. DataTables | Added incremental row number column convention for all DataTables |
| 2026-08-01 | User request | 15. Audit Log Rules | Added audit_log requirements (action add/update/delete, description, prev/new record, user, timestamp) |
| 2026-08-01 | User request | 16. Authorization & Roles | Added role-based access control and permission map (admin/staff/viewer) |
| 2026-08-01 | User request | 17. Record Audit Columns & Soft Delete | Added created_by/updated_by/created_at/updated_at/deleted_by/deleted_at/deleted_remarks columns and soft-delete rule for all business records |
| 2026-08-06 | User request | 18. Searchable Subscriber Combobox | Added searchable subscriber combobox convention: Account ID is ACCT- + (100000 + id), searchable by name or Account ID, Account ID always appended to subscriber name in pickers |
| 2026-08-06 | User request | 16. Authorization & Roles | Roles & permissions are now database-driven (roles + role_permissions tables, `auth_can()` reads the DB with a hardcoded fallback). Added roles.view/roles.manage; admin role is always `*`. Custom roles are created/assigned under System → Roles |
| 2026-08-07 | User request | 19. Documentation Hold (SUSPENDED) | Documentation creation is suspended until further notice. Do not create walkthroughs, changes, prompts, or feature changelogs. Code, migrations, and PHP tests still required. |
| 2026-08-19 | User request | 20. Node Map Display Rules | Added node map display conventions: green pin for active, red for inactive, gray for unconfirmed; radius circles use the same status color; connection lines always drawn with node's line_color. |
| 2026-11-27 | User request | 21. Documentation Hold Lifted | Allowed append-only documentation for the Blueprint Studio change log and open-source usage highlight. |

---

## 22. Module Mapper Replaces Blueprint Studio

### Status: Added by explicit user request on 2026-11-29

- The Blueprint Studio application code was removed (Python app, PHP kit, empty
  Django scaffold, launcher, bytecode and blueprint-specific tests). Historical
  Blueprint documentation and all migrations remain untouched.
- The replacement is a standalone Tkinter desktop app: `module_map_app/` plus
  `module_map_launcher.pyw`, with its own JSON file at
  `module_map/module_map.json`.
- It maps modules as Area -> Sidebar Menu -> Page/Section -> Tab and records
  features, change logs, ideas and bug fixes against a module, including the
  source table and the exact columns a feature may use.
- It never opens a NoxRadius database connection and never creates or edits a
  migration. Any real schema change still requires a NEW timestamped migration.
- New append-only documentation for this replacement is permitted under the
  Blueprint-related allowance in Section 21; see
  `docs/walkthroughs/2026-11-29_115338_module-mapper.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User request | 22. Module Mapper Replaces Blueprint Studio | Added standalone Tkinter module mapper; removed Blueprint Studio code only. |

---

## 23. Full Project Module Map

### Status: Added by explicit user request on 2026-11-29

- The Module Mapper JSON (`module_map/module_map.json`) now covers the entire
  repository: sidebar areas/menus, all `pages/` files, AJAX endpoints, helpers,
  config, cron jobs, scripts, root entry points and all migrated tables.
- The curated idempotent generator is `scripts/build_full_module_map.py`.
  Run `python -m module_map_app validate` after any regeneration.
- The map is planning data only. It never opens the NoxRadius database and does
  not replace the requirement for a NEW timestamped migration for real schema
  changes.
- See `docs/walkthroughs/2026-11-29_120151_full-module-map.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User request | 23. Full Project Module Map | Expanded mapper to 378 modules, 8 entries and 28 connections across the whole repo. |

---

## 24. Module Mapper Project Menu Order

### Status: Added by explicit user request on 2026-11-29

- The Module Mapper tree MUST follow `templates/partials/sidebar.php`:
  Dashboard, Main, Masterfile, CRM, Finance, Networks, Inventory, Ticket,
  System, then the portal/technical areas.
- Within each application area, direct sidebar menus come before auxiliary,
  detail, partial and orphaned pages.
- CRM order is Subscribers, LOS Subscribers, Live Maps, then Monitor (Proposed).
- The canonical order is defined by `PROJECT_ORDERS` and applied by
  `apply_project_order()` in `scripts/build_full_module_map.py`. Rerun the
  generator and `python -m module_map_app validate` after sidebar changes.
- This is mapper-only planning data. Do not edit the PHP sidebar or any
  migration to satisfy a mapping/order request.
- See `docs/walkthroughs/2026-11-29_122025_menu-order.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User request | 24. Module Mapper Project Menu Order | Reordered the mapper tree to match the project sidebar; added canonical generator ordering. |

---

## 25. Module Mapper Tree Expansion State

### Status: Added by explicit user request on 2026-11-29

- `refresh_tree()` MUST preserve the user's expanded/collapsed branches across
  add, edit, delete, reorder and other refreshes.
- Track branch state with `<<TreeviewOpen>>` / `<<TreeviewClose>>` bindings and
  `_expanded_node_ids`; do not force a default depth-based open state after the
  initial load.
- After adding or editing a module, reveal its ancestor path and focus/see the
  selected node so the result is visible.
- Search may fully expand results, but clearing search MUST restore the saved
  expansion state.
- Baseline tests for generated maps MUST use temporary generated copies so
  manual GUI edits to `module_map/module_map.json` do not invalidate them.
- See `docs/walkthroughs/2026-11-29_123838_tree-expansion.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User request | 25. Module Mapper Tree Expansion State | Preserve expanded branches after add/edit/reorder; reveal new nodes and make baseline tests deterministic. |

---

## 26. Module Mapper In-App Action Buttons

### Status: Added by explicit user request on 2026-11-29

- Common Module Mapper CLI operations MUST also be available as in-app buttons
  in `module_map_app/gui.py`.
- The ACTIONS panel MUST contain Validate, Export Report, Regenerate Map and
  Run Tests.
- Validate MUST call `Store.validate()` and MUST not modify the map.
- Export Report MUST reuse the existing Report tab export handler; do not
  duplicate report export logic.
- Regenerate Map MUST ask for confirmation, reuse
  `build_full_module_map.build()`, preserve existing nodes/entries/links and
  warn that canonical project order will be reapplied. It MUST NOT touch PHP
  source, migrations or the database.
- Run Tests MUST discover `tests/test_*.py` and execute them with
  `sys.executable`; PHP tests are out of scope for this button.
- Button tests MUST operate on temporary map copies so the live user-edited
  map is never regenerated or overwritten by a test.
- See `docs/walkthroughs/2026-11-29_125255_in-app-action-buttons.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User request | 26. Module Mapper In-App Action Buttons | Added Validate, Export Report, Regenerate Map and Run Tests inside the mapper GUI. |

---

## 27. Module Mapper Implementation Handoff Workflow

### Status: Added by explicit user request on 2026-11-29

- The Module Mapper MUST expose **Implement** and **Record Result** actions for
  the selected module or feature in `module_map_app/gui.py`.
- Adding or editing a module/feature MUST offer a detection modal that asks
  whether to generate the AI implementation command immediately.
- The generated command MUST be a complete handoff prompt for an MCP server or
  AI agent. It MUST include the selected module/feature context, recorded
  connections, source table and columns.
- The prompt MUST enforce this order: Module Mapper → Implement Module/Feature →
  AI Code → Brainstorming → Blueprint and action steps → English and Tagalog Q&A
  → English and Tagalog approval gate → approved implementation → tests →
  Module Mapper change log and documentation.
- The Q&A and approval steps MUST be bilingual and MUST instruct the agent to
  STOP until the client answers and explicitly approves the blueprint.
- Generated prompts MUST be copyable and saveable. The default save location is
  `module_map/ai_prompts/` with timestamped, append-only filenames.
- The mapper MUST NOT execute generated code, open the NoxRadius database or
  change PHP source, migrations, seeders or config.
- Completed implementations MUST be written back with
  `python -m module_map_app implement-complete` or the GUI **Record Result**
  button. Write-back MUST append an auditable change log with summary, files,
  migration, tests and documentation, preserve the original requirement, and
  mark the feature `Done`.
- CLI commands `implement` and `implement-complete` MUST remain headless and
  tests MUST use temporary map copies so the live user-edited map is preserved.
- See `docs/walkthroughs/2026-11-29_130357-implementation-workflow.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User request | 27. Module Mapper Implementation Handoff Workflow | Added Implement/Record Result, detection modal, bilingual AI handoff prompt and auditable mapper write-back. |

---

## 28. PHP Test Execution Path

### Status: Added by explicit user correction on 2026-11-29

- PHP regression tests MUST be run when a PHP CLI is available. "Not on `PATH`"
  does not mean PHP is unavailable; check known Laragon PHP directories first.
- The supplied installation is
  `C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64`.
- That directory does not contain `php.exe`. The working CLI binary is
  `php-back.exe` (`PHP 8.1.10 (cli)`).
- Use the full path when invoking it, for example:

  ```powershell
  & 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_implementation_workflow_20261129_130357.php
  ```

- The in-app Module Mapper **Run Tests** button currently runs Python tests
  only. Do not claim PHP tests were run by that button.
- Corrections to prior verification records MUST be new append-only documents;
  never edit the older walkthroughs or change logs.
- See `docs/technical/2026-11-29_131111_php-test-execution-path.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User correction | 28. PHP Test Execution Path | Recorded the working Laragon PHP CLI path and requirement to run PHP regression tests when available. |

---

## 29. Module Mapper Run Tests Includes PHP

### Status: Added by explicit user request on 2026-11-29

- The Module Mapper **Run Tests** button MUST discover and execute both
  `tests/test_*.py` and `tests/test_*.php`.
- Python files MUST run with `sys.executable`. PHP files MUST run with a
  detected PHP CLI.
- PHP CLI detection MUST prefer `php` from `PATH`, then check known Laragon PHP
  version folders for `php.exe`, `php-back.exe` and `php-win.exe`.
- Do not use `php-cgi.exe` or `phpdbg.exe` as the test CLI.
- When no PHP CLI is found, PHP tests MUST be skipped with a clear message;
  Python execution MUST continue.
- Results MUST report Python and PHP counts separately and include the detected
  PHP CLI path. Failures from either language MUST appear in the error dialog.
- Running all PHP tests can surface pre-existing legacy failures. Do not hide
  them; report them as separate from mapper-specific results.
- Tests MUST use temporary map copies so the live user-edited map is preserved.
- See `docs/walkthroughs/2026-11-29_131237_run-tests-php-execution.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User request | 29. Module Mapper Run Tests Includes PHP | Added PHP CLI detection and PHP test execution to the in-app Run Tests button. |

---

## 30. CRM Subscriber Monitoring

### Status: Added by explicit user approval on 2026-11-29

- The CRM Monitoring page is `pages/subscribers/monitoring/index.php` with
  Authorized and Unauthorized tab partials.
- It MUST remain read-only. Tagging, removal, and ONU authorization stay on the
  existing Networks pages and their CSRF-protected endpoints.
- Base page permission is `networks.view`. Subscriber profile links require
  `subscribers.view`; Poll All requires `networks.manage`.
- OLT-side readings MUST include MAC address, serial, OLT/PON/ONU identity, OLT
  status, derived offline cause, disconnect time, and ONU RX / OLT RX only when
  the OLT reports the ONU as online.
- Offline cause MUST be derived from canonical state, raw state, and
  deregistration reason: Power Off, Onu Los, Wired Down, Waiting Auth, or
  generic Offline.
- RADIUS status MUST use active `radacct` sessions and the latest `radpostauth`
  result. Resolve the RADIUS identity through `freeradius_username()` so future
  IPoE uses the normalized MAC address.
- OLT/RADIUS mismatches MUST be visible, especially OLT online with RADIUS
  offline or authentication rejected.
- Authorized filters are All, Online, Long Offline (7+ days), High Reading
  (`onu_rx > -23 dBm`), and LOS / Wired Down. Invalid filter input MUST fall back
  to `all`.
- The first DataTables column MUST be a sequential row number.
- No migration is required for this read-only view. Do not add schema objects
  unless a later approved blueprint requires them.
- See `docs/walkthroughs/2026-11-29_132823_crm-subscriber-monitoring.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User approval | 30. CRM Subscriber Monitoring | Added read-only OLT/RADIUS subscriber monitoring page with tabs, derived offline cause, optical readings, and permission-gated actions. |

---

## 31. Long Offline Excludes Waiting Auth

### Status: Added by explicit user approval on 2026-11-29

- `monitoring_is_long_offline()` MUST return `false` for the `wait_auth` state,
  regardless of how old `link_last_change` or `link_last_seen` is.
- `wait_auth` means the ONU is reachable on the PON but not authenticated. It is
  not the same condition as a subscriber ONU that has been offline for 7+ days.
- Waiting-auth rows MUST still appear under All and MUST still show the
  `Waiting Auth` offline cause. They MUST NOT be counted by the Long Offline
  filter or its badge.
- Any new canonical state that represents reachable-but-unauthenticated ONUs
  MUST receive the same exclusion.
- See `docs/walkthroughs/2026-11-29_133502_long-offline-wait-auth-exclusion.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User approval | 31. Long Offline Excludes Waiting Auth | Excluded `wait_auth` ONUs from the 7+ day Long Offline filter while keeping them visible under All. |

---

## 32. CRM Monitoring OLT/PON Filter

### Status: Added by explicit user approval on 2026-11-29

- The CRM Monitoring Authorized tab MUST offer OLT and PON filters. The
  Unauthorized tab is not filtered unless a later approved request says so.
- Filters MUST be read-only GET parameters (`olt`, `pon`). No POST, mutation, or
  CSRF token is required for filtering.
- `olt` and `pon` MUST be normalized to positive integers. Empty, non-numeric,
  zero, negative, and unknown values MUST fall back to “All”.
- A PON without a valid OLT MUST be ignored.
- Matching MUST use the live OLT/PON slot when both live values are present, and
  fall back to the subscriber mapping otherwise. This keeps the filter aligned
  with the OLT-side display.
- PON options MUST include the OLT’s configured `pon_port_count` and any PON
  actually present in the authorized rows, so a misconfigured port is still
  reachable.
- The OLT dropdown MUST list all non-deleted OLTs and label inactive devices
  `(inactive)`.
- Authorized stat tiles, the Authorized tab badge, and status filter badges MUST
  be scoped to the selected OLT/PON. The active-filter chip SHOULD show `X of Y`.
- Refresh and status filter links MUST preserve `olt` and `pon`.
- Filter values MUST NOT be concatenated into SQL. The filter runs over the rows
  the page already loads; no migration or index is required at current scale.
- The page permission remains `networks.view`. No new permission is introduced.
- See `docs/walkthroughs/2026-11-29_135606_crm-monitoring-olt-pon-filter.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User approval | 32. CRM Monitoring OLT/PON Filter | Added server-side OLT/PON filtering with dependent PON options, scoped counts, and filter-preserving links. |

---

## 33. Unauthorized ONU NAP Box and Port

### Status: Added by explicit user approval on 2026-11-29

- The Unauthorized ONU detail page MUST show the NAP box and NAP port for a
  tagged ONU in both ONU Details and Quick Info. Untagged or unset values MUST
  be shown as `Not set` / `—`, never as an empty value.
- The Tag to Subscriber form on that page MUST include a required NAP box select
  and a required NAP port input. Both MUST be validated client-side and
  server-side.
- NAP boxes MUST be non-deleted `nodes` rows with `type IN ("NAP", "Access Point")`.
  Splitters, deleted nodes and unknown ids MUST be rejected.
- NAP box and port MUST be stored on the subscriber in the existing
  `subscribers.node_id` and `subscribers.port_number` columns. No migration is
  required for this feature.
- NAP port MUST be trimmed text, non-empty, and at most 50 characters. It MUST
  remain free text so values such as `2A` stay valid; it MUST NOT be range-checked
  against `nodes.ports`.
- The tag endpoint MUST keep `subscribers.manage` and `csrf_require()` guards.
  Node id MUST be cast to an integer and never concatenated into SQL.
- The audit record for tagging MUST include the NAP node id, NAP name and NAP
  port, and the success message MUST name the NAP and port.
- The CRM Monitoring module and its OLT/PON filter MUST remain unchanged.
- See `docs/walkthroughs/2026-11-29_140826_unauthorized-onu-nap-fields.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User approval | 33. Unauthorized ONU NAP Box and Port | Added required NAP box/port fields to the unauthorized ONU tag form, subscriber storage, and detail-page display. |

---

## 34. Shared Unauthorized ONU Tag Forms

### Status: Added by explicit user approval on 2026-11-29

- Every caller of `ajax/networks/unauthorized_onu_tag.php` MUST supply `node_id`
  and `port_number`. The endpoint makes both required, so adding a new tag form
  without these fields breaks tagging.
- Both the Unauthorized ONU list tag modal and the Unauthorized ONU detail tag
  form MUST offer the same required NAP box select and NAP port input.
- Reusable modal forms MUST clear NAP fields when opened so values do not carry
  over between ONUs.
- See `docs/walkthroughs/2026-11-29_141548_unauthorized-onu-list-tag-nap-fields.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User approval | 34. Shared Unauthorized ONU Tag Forms | Extended the list-page tag modal with the required NAP box/port fields to keep the shared endpoint usable. |

---

## 35. Hidden Sidebar Menu Entries

### Status: Added by explicit user approval on 2026-11-29

- Before removing any sidebar menu entry, the target page MUST be checked for
  inbound application links outside the sidebar, tests, docs, and module-map
  metadata. The audit result MUST be recorded in the walkthrough.
- The following sidebar entries are hidden: Main → Monitoring, Main → High
  Readings, Main → Unauthorized ONU, and CRM → LOS Subscribers.
- Hiding a menu entry MUST NOT delete its page file. `pages/main/monitoring.php`
  and the Unauthorized ONU pages still have inbound application links; High
  Readings and LOS Subscribers are retained for direct URL access and future
  restoration.
- Badge count queries and badge markup for hidden menus MUST be removed so the
  sidebar does not query unused counts on every render.
- CRM Monitoring (`crm-monitoring`) and Networks Health Monitoring MUST remain
  in the sidebar. The CRM Monitoring OLT/PON filter and permission model MUST
  remain unchanged.
- The module map MUST not represent a hidden page as a `Sidebar Menu`. Retained
  pages MUST be mapped as unlinked/auxiliary pages, and generated map markdown
  MUST be regenerated after the change.
- See `docs/walkthroughs/2026-11-29_142258_hide-sidebar-menus.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User approval | 35. Hidden Sidebar Menu Entries | Added reference-audit requirements and recorded the four hidden sidebar entries with retained page files. |

---

## 36. Public-Release Database Sanitation

### Status: Added by explicit user approval on 2026-11-29

- Before any data-cleanup operation, the agent MUST ask for explicit confirmation
  of the target database, retained admin identity, backup-file scope, dummy-data
  volume, and whether uploads/logs are included.
- A verified recovery dump and file snapshot MUST be created OUTSIDE the project
  directory before destructive data operations. The recovery copy MUST NOT be
  committed to the public repository.
- For a public release, no real administrator password hash may remain in the
  live database, saved dumps, or seed code. The retained admin account keeps its
  username and profile fields, but its password hash MUST be replaced with a
  documented demo hash.
- All saved and backup `.sql` files in the project MUST be regenerated from the
  sanitized live database. Leftover dumps containing real names, emails, phone
  numbers, addresses, account numbers, or password hashes are not acceptable.
- Uploaded documents, images, and free-text log tables MUST be reviewed and
  sanitized when the release target is public. Fictional values MUST use
  reserved documentation domains and obvious demo identifiers.
- Existing migration files remain immutable. When an older migration contains
  personal seed data, a NEW timestamped migration MUST overwrite that data at
  runtime, and the residual text in the historical migration MUST be disclosed
  to the user because it cannot be edited under the migration rules.
- Tests that assert personal names from old seed data MUST be updated to the
  fictional dataset so the suite validates the public-release state.
- See `docs/walkthroughs/2026-11-29_145123_database-sanitization-demo-data.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User approval | 36. Public-Release Database Sanitation | Added explicit confirmation, recovery-backup, demo-hash, dump regeneration, upload/log sanitation, and immutable-migration disclosure rules. |

---

## 37. Develop Branch Workflow

### Status: Added by explicit user approval on 2026-11-29

- `main` is the final/public branch. Contributors MUST NOT push directly to
  `main`; changes reach `main` only through a reviewed Pull Request.
- `develop` is the shared integration branch. Contributors create a feature
  branch from `develop`, push that branch, and open a Pull Request targeting
  `develop`.
- The repository owner reviews and merges Pull Requests into `develop`. When a
  release is ready, the owner opens a Pull Request from `develop` into `main`.
- Branch protection MUST be enabled on GitHub for `main` and SHOULD be enabled
  for `develop`: require Pull Requests, require approvals, dismiss stale
  approvals, and block force pushes.
- Git is installed under Laragon at `C:\laragon\bin\git\cmd\git.exe` but is not
  on the shell PATH; commands may use the full path or add it to PATH.
- See `docs/walkthroughs/2026-11-29_150704_develop-branch-workflow.md`.

### Changelog

| Date | Added By | Section | Summary |
|------|----------|---------|---------|
| 2026-11-29 | User approval | 37. Develop Branch Workflow | Added the develop/feature-branch Pull Request flow and branch-protection expectations for public releases. |
