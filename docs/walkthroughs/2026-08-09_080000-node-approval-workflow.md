# Walkthrough — Node Approval Workflow (Nodes / Unconfirmed Tabs)

- **Timestamp:** 2026-08-09 08:00:00 (UTC+8)
- **Change ID:** NXR-20260809-080000
- **Type:** Feature (Networks)

## Summary

The Nodes page gained an approval workflow. The page now has two tabs:

- **Nodes** — nodes with `is_approved = 1` (admin-created, or previously existing).
- **Unconfirmed** — nodes with `is_approved = 0` (created by field leaders /
  staff), pending admin approval.

Whoever creates a node controls its initial state: an **admin** gets an approved
node immediately; a **field leader / staff** gets an unconfirmed node that shows
up under Unconfirmed. Admins approve unconfirmed nodes from the list.

## Purpose

- Field technicians (`field_leader`, and `staff`) can self-serve adding new
  nodes on site, but their entries must be reviewed by an admin before they
  appear in the main Nodes list.
- Keeps the network map and node list clean (no unreviewed clutter).

## Technical Details

### Migration (`20260809080000_add_node_approval.sql`)

Idempotent, non-destructive: adds

`is_approved TINYINT(1) NOT NULL DEFAULT 1`

to `nodes`. Default 1 keeps every existing row approved, so the change is
invisible until a non-admin creates a node.

### Create flow (`ajax/networks/save.php`)

```php
$isAdmin = auth_user_role() === 'admin';
// create only:
$data['is_approved'] = $isAdmin ? 1 : 0;
```

The default is computed server-side from the authenticated role; the client
cannot influence it. Updates never touch `is_approved`, so a field leader cannot
self-approve by editing their own node.

### Approve flow (`ajax/networks/node_approve.php`)

- Guards: `networks.manage` permission + CSRF.
- Sets `is_approved = 1` for the given node id and writes an
  `audit_log` entry with action `approve`.
- The page reloads after success (via the shared `crudPost` helper), moving the
  row from Unconfirmed to Nodes.

### Page (`pages/networks/nodes.php`)

- One query fetches all live nodes; PHP splits into `$nodes` (approved) and
  `$unconfirmedNodes`.
- Bootstrap pills switch between `#tabNodes` (table `#nodesTable`) and
  `#tabUnconfirmed` (table `#unconfirmedTable`). Both tabs show a count badge.
- Row markup is shared through a `$renderNodeRow` closure; the Unconfirmed table
  adds an Approve (`btn-approve-node`) action button when the viewer can manage
  networks.
- Non-admin viewers see a helper line: "Nodes you create will appear under
  Unconfirmed until an admin approves them."

### JS (`assets/js/crud.js`)

- `CRUD.initNodes` calls `CRUD.initTable` for both `#nodesTable` and
  `#unconfirmedTable` (edit/delete handlers already bind globally via
  `.btn-edit` / `.btn-delete`, so both tables get full CRUD).
- New `btn-approve-node` handler confirms via SweetAlert then posts to
  `node_approve.php`.

## Database Impact

- Adds one nullable-in-practice column with `DEFAULT 1`; existing rows approved.
  Applied via `php migration.php` and recorded in the `migrations` table.

## API Impact

- New endpoint `ajax/networks/node_approve.php` (POST, `networks.manage` + CSRF).

## Infrastructure Impact

- None.

## Risks

- Low. Approval defaults are server-driven; updates preserve state, so
  self-approval by non-admins is not possible through the normal save path.

## Rollback Considerations

- Drop `is_approved` and the endpoint via new migrations; revert page/save/JS edits.

## Testing Performed

- `php migration.php` applied the migration (recorded).
- Probe: create with `is_approved = 0` → stored unconfirmed; update
  `is_approved = 1` (approve path) → confirmed; cleanup ran.
- `php -l` clean on `ajax/networks/save.php`, `ajax/networks/node_approve.php`,
  `pages/networks/nodes.php`.
- Regression: nodes 56, livemap 25, NAS 29 — all green.

## Compatibility Notes

- MySQL / SQLite portable guard pattern for the column add; endpoint uses the
  same require/guard/audit conventions as `ajax/networks/delete.php`.

## Future Considerations

- A "Reject / delete unconfirmed" bulk action and a last-updated-by field could
  extend the workflow if review queues grow.
