# Technical Walkthrough: Subscribers Module (Add New Subscriber)

**Timestamp:** 2026-08-03 12:27:03 UTC
**Module:** CRM / Subscribers
**References:** NXR-20260801-111752, NXR-20260801-102507

## Summary

The CRM Subscribers module is now functional. "Add New Subscriber" opens a dedicated page with the full field set requested by the user. Subscribers are stored in a new `subscribers` table with soft-delete and record-audit columns; internet plans live in a new seeded `internet_plans` table. RADIUS credentials (PPPoE username, 10-digit PIN, simultaneous use) are stored on the subscriber record only — FreeRADIUS syncing is deferred by user decision.

## Purpose

Replace the Subscribers placeholder with a real, permission-gated module that captures subscriber demographics, installation address, GPS location, account details, and auto-generated network credentials, following the existing CRUD/audit/soft-delete conventions.

## Scope

- `database/migrations/20260803122703_create_internet_plans_and_subscribers.sql` (new)
- `helpers/subscribers.php` (new)
- `pages/subscribers/index.php`, `add.php`, `edit.php`, `_form.php` (index rewritten; others new)
- `ajax/subscribers/save.php`, `ajax/subscribers/delete.php` (new)
- `helpers/auth.php`, `templates/partials/sidebar.php`, `assets/js/crud.js` (modified)
- `tests/test_subscribers_20260803122703.php` (new), `tests/test_sidebar_categories_20260801_095435.php` and `tests/test_auth_audit_20260801_093649.php` (modified)

## Technical Details

### Database
- `internet_plans`: id, name (unique), speed, monthly_fee, description, is_active, full audit/soft-delete columns. Seeded with Fiber 25/50/100/200 inside the migration (runs exactly once via the migrations runner).
- `subscribers`: first_name, middle_name, last_name, suffix, gender, country (default `Philippines`), email, phone, house_no, street, subdivision, barangay, city, province, date_of_birth (DATE), place_of_birth, latitude/longitude (DECIMAL(10,7)), client_type (default `Residential`), branch_id (FK), plan_id (FK), status (default `pending`), notes, pppoe_username (UNIQUE), radius_password, simultaneous_use (default 1), plus `created_by/updated_by/created_at/updated_at/deleted_by/deleted_at/deleted_remarks`. `status` is VARCHAR (not ENUM) for MySQL/SQLite portability.
- Migration applied with the standard `migration.php` runner.

### Business logic (`helpers/subscribers.php`)
- `subscriber_generate_username($first, $last, $middle)` — lowercases and strips non-alphanumerics; a middle name contributes its first letter; empty input falls back to `subscriber`.
- `subscriber_generate_pin(10)` — 10-digit PIN, first digit 1-9 (e.g. `9420125859`).
- `subscriber_parse_dob()` — accepts `d/m/Y`, `d-m-Y`, `Y-m-d` with strict round-trip validation; returns `Y-m-d`, `null` for empty, `false` for invalid.
- `subscriber_full_name()` — joins non-empty name parts.

### Save endpoint (`ajax/subscribers/save.php`)
- Requires `subscribers.manage` + CSRF; trims all inputs.
- Required: first/last name, barangay/city/province, client type, branch, plan.
- Email validated with `validate_email`; DOB parsed (invalid → error); latitude/longitude must both be set or both empty; simultaneous_use >= 0.
- Username/PIN auto-generated when blank; username format validated (`^[a-zA-Z0-9_.\-]{3,64}$`) and uniqueness enforced against `subscribers` (the DB UNIQUE key backs this).
- Branch and plan existence verified.
- On create, `status` is always forced to `pending` (per "Status is restricted to Pending"); on edit, status may be updated to pending/active/suspended/disconnected.
- Audit entries (`add`/`update`) with before/after snapshots via `audit_log` + `audit_encode`.

### Pages
- `index.php` — permission-gated list with `#` increment column (DataTables `drawCallback` renumbering), columns: Name (+ PPPoE username), Client Type, Branch, Plan, Phone, Status; Edit link, Delete (soft delete with reason prompt).
- `_form.php` — shared form partial rendering all six field groups; the add page disables the status select and shows "Status is restricted to Pending."
- `add.php`/`edit.php` — dedicated pages including `_form.php`; require `subscribers.manage`.

### Frontend (`assets/js/crud.js`)
- `CRUD.initSubscribers` — table init + soft-delete confirm with remarks.
- `CRUD.initSubscriberForm` — auto-generates username from first+last name and a 10-digit PIN when blank, regenerate buttons, auto-locate coordinates (geolocation, high accuracy), AJAX submit with redirect to `index.php`.

### Permissions & navigation
- `subscribers.view` + `subscribers.manage` added for `staff`; `subscribers.view` for `viewer`; admin wildcard unaffected. Sidebar entry gated by `subscribers.view`.

## Files Modified

- `helpers/auth.php`
- `templates/partials/sidebar.php`
- `assets/js/crud.js`
- `pages/subscribers/index.php`
- `tests/test_sidebar_categories_20260801_095435.php` (subscribers no longer a placeholder)
- `tests/test_auth_audit_20260801_093649.php` (DB section wrapped in `START TRANSACTION ... ROLLBACK`)

## Files Created

- `database/migrations/20260803122703_create_internet_plans_and_subscribers.sql`
- `helpers/subscribers.php`
- `pages/subscribers/add.php`, `edit.php`, `_form.php`
- `ajax/subscribers/save.php`, `ajax/subscribers/delete.php`
- `tests/test_subscribers_20260803122703.php`

## Database Impact

- New tables `internet_plans` (seeded) and `subscribers`. Additive only; no existing table changed.

## API Impact

- New endpoints `ajax/subscribers/save.php` and `ajax/subscribers/delete.php`, both POST with CSRF and JSON responses.

## Infrastructure Impact

- None.

## Risks

- Low. RADIUS credentials are stored in plaintext in `subscribers.radius_password`; acceptable for now but should be revisited when FreeRADIUS syncing is added.
- `internet_plans` seed names are UNIQUE; a future "manage plans" screen must handle renames carefully.
- The `branches` and `employees` tables are currently empty (wiped by pre-fix destructive test runs). The Branch dropdown will be empty until branches are created.

## Rollback Considerations

- Revert code files; drop `subscribers` and `internet_plans` via a new migration (do NOT edit the applied migration). No destructive data impact beyond the new tables.

## Testing Performed

- `php -l` clean on all new/modified PHP files.
- `tests/test_subscribers_20260803122703.php` — 89 assertions passing (permissions, plan seed, helper logic, insert/soft-delete/audit within a transaction, file-pattern checks for all pages/endpoints/JS).
- End-to-end `save.php` harness: valid create → `success:true`; missing last name → rejected; bad DOB → rejected; duplicate username → rejected; all inserts rolled back on process exit (verified `subscribers`/`audit_logs`/branches counts unchanged).
- Full test suite: all suites green except the pre-existing `test_env_config_20260801_100000.php` failure (BASE_URL vs APP_URL, unrelated).

## Compatibility Notes

- PHP 8.1, MySQL InnoDB. VARCHAR status/gender/client_type kept instead of ENUM for SQLite translation friendliness; DATE stored as `Y-m-d`, displayed as `dd/mm/yyyy`.

## Future Considerations

- FreeRADIUS sync (radcheck/radreply/radusergroup) when PPPoE and IPoE provisioning is planned.
- Subscriber status workflow (Pending → Active → Suspended/Disconnected).
- A dedicated Internet Plans management screen.
