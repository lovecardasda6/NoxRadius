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
