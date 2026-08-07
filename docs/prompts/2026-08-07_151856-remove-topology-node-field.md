# Prompt — Remove Topology Node Field from OLT Management

**Timestamp:** 2026-08-07 15:18:56 UTC
**Change ID:** NXR-20260807-151856
**References:** NXR-20260807-151214 (OLT device type fields)

## Request

"remove the Topology Node Field"

## Work Performed

1. `pages/networks/olt-management.php`: removed the Topology Node `<select>` from
   the Add/Edit modal, removed the Node column from the devices table, dropped the
   node join query and `$oltNodes` lookup, and removed the node edit-handler JS.
   DataTables default sort updated to the new column index (Model).
2. `ajax/networks/olt_save.php`: removed the `node_id` validation and persistence.
3. `tests/test_olt_remove_node_field_20260807151856.php`: 14 assertions, all passing.
4. Created the timestamped documentation set.

## Notes

- The `olt_devices.node_id` FK column remains in the database (append-only policy);
  it is simply no longer exposed or written by the OLT Management UI.
