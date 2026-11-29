# Raw prompt — 2026-11-29_140826 — Unauthorized ONU NAP box and port

## User request

> https://noxradius.test/pages/networks/unauthorized-onu-view.php?olt_id=1&pon_port=1&onu_index=1&ont_serial=FHTT99D176D0, can you add field, what nap box and what port it is inserted to.

## Clarifying questions and answers

**Where should the NAP box + port be stored?**

- Answer: **Subscriber, via Tag form (Recommended)** — no migration. Save to
  `subscribers.node_id` and `subscribers.port_number` when the ONU is tagged,
  and display them on the detail page once tagged.

**Should NAP box and port be required when tagging?**

- Answer: **Required**.

## Notes

- The example ONU (`FHTT99D176D0`) is unmapped, so the tag form is the only
  available write path without a new migration.
- NAP boxes are `nodes` rows with `type IN ("NAP", "Access Point")`.
- NAP port is `subscribers.port_number` (VARCHAR(50)).
