# Implementation history — 2026-11-29_140826 — Unauthorized ONU NAP box and port

## Timeline

1. The user asked for NAP box and NAP port fields on the Unauthorized ONU
   detail page for ONU `FHTT99D176D0`.
2. Investigated the data model: NAP boxes are `nodes`; NAP ports are
   `subscribers.port_number`; no NAP columns exist on `onu_link_status` or
   `subscriber_onu`.
3. Asked where to store the values and whether they should be required. The
   user chose subscriber-level storage via the tag form (no migration) and
   required fields.
4. Added the NAP node lookup, subscriber NAP join, display fields and required
   form inputs to the detail page.
5. Added validation, subscriber update, audit fields and feedback message to
   the tag endpoint.
6. Added and ran the new regression test (48 checks).
7. Re-ran lint, Python discovery, mapper validation and a live page render.
8. Created append-only documentation and appended guidelines Section 33.

## Lineage

- Follows the existing NAP/port pattern in `pages/networks/onu-authorize.php`
  and `ajax/networks/onu_authorize.php`.
- Uses `subscribers.node_id` / `port_number` from migration
  `20260803141858_add_node_and_port_to_subscribers.sql`.
- Does not change the CRM Monitoring or OLT/PON filter work from earlier in the
  day.

## Notes

- No migration or persistent database record changed.
- The test seeds rows inside transactions and rolls back.
- Legacy tests that delete parent subscriber rows still fail because
  `transactions` now references them; this predates the change.
