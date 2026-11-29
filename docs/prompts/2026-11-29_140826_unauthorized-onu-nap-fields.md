# Interpreted prompt — 2026-11-29_140826 — Unauthorized ONU NAP box and port

## Request

Add NAP box and NAP port fields to `pages/networks/unauthorized-onu-view.php`
so an operator can record and see where the ONU is physically inserted.

## Confirmed outcome

- Load NAP / Access Point nodes for the tag form.
- Add **NAP Box** (select) and **NAP Port** (text) inputs to the existing
  **Tag to Subscriber** form. Both are required client-side and server-side.
- On tag, save `node_id` and `port_number` to the subscriber using the existing
  columns; keep the existing ONU mapping, MAC update, permission and CSRF flow.
- Display the subscriber's NAP box name and NAP port in ONU Details and Quick
  Info once the ONU is tagged. Untagged ONUs show "Not set".
- Include the NAP box and port in the audit record and success message.
- No migration, no new table, no new permission.

## Constraints

- Preserve `networks.view` on the page and `subscribers.manage` + CSRF on the
  endpoint.
- Keep the existing read-only behavior of the CRM Monitoring module unchanged.
- Historical docs are append-only; new records use a new timestamp.
