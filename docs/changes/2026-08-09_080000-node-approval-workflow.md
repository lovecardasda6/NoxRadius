# Change — Node Approval Workflow (Nodes / Unconfirmed Tabs)

- **Date:** 2026-08-09
- **Change ID:** NXR-20260809-080000
- **Type:** Feature (Networks)
- **References:** NXR-20260809-063000 (field_leader role), NXR-20260809-070000 (node reading fields)

## Summary

The Nodes page now splits into two tabs: **Nodes** (approved) and
**Unconfirmed** (pending approval). Nodes created by an **admin** default to
**approved**; nodes created by a **field leader / staff** land under
**Unconfirmed** until an admin approves them. Admins can approve a node from the
Unconfirmed tab (moving it to the Nodes list) via a dedicated endpoint.

## Files Created

- `database/migrations/20260809080000_add_node_approval.sql`
- `ajax/networks/node_approve.php`

## Files Modified

- `pages/networks/nodes.php` — two-tab UI; row rendering factored into a shared
  `$renderNodeRow` closure; Unconfirmed rows show an Approve action; helper text
  under "Add Node" for non-admin creators.
- `ajax/networks/save.php` — `is_approved = 1` when the creator's role is
  `admin`, otherwise `0` (create only; updates preserve approval state).
- `assets/js/crud.js` — `CRUD.initNodes` initializes `#nodesTable` and
  `#unconfirmedTable`; adds the `btn-approve-node` handler posting to
  `node_approve.php`.

## Migrations Added

- `20260809080000_add_node_approval.sql` (idempotent, non-destructive): adds
  `is_approved TINYINT(1) NOT NULL DEFAULT 1` to `nodes` (existing rows become
  approved).

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None (additive). Existing nodes stay approved; the single Nodes table simply
  gained a sibling Unconfirmed table for `is_approved = 0` rows.

## Security Implications

- The approval default is decided server-side from the authenticated role
  (`auth_user_role() === 'admin'`), never from the client.
- The approve endpoint requires `networks.manage` plus CSRF, and only flips
  `is_approved`; it cannot change other fields.

## Rollback Requirements

- Drop the column and the approve endpoint via new migrations; revert page/save/JS edits.

## Verification

- `php migration.php` applied the migration (recorded).
- Probe: field-leader-style insert stores `is_approved = 0`; approve flips it to
  `1`; cleanup ran.
- Regression: nodes 56, livemap 25, NAS 29 — all green.

## Change Log

See `docs/feature/changelog/networks/change_log_20260809_080000.md`.
