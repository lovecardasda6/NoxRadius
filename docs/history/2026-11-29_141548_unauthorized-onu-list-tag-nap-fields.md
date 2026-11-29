# Implementation history — 2026-11-29_141548 — List-page tag modal NAP fields

## Timeline

1. The detail-page NAP change made `node_id` and `port_number` required on the
   shared tag endpoint.
2. Review found that `pages/networks/unauthorized-onu.php` also posts to that
   endpoint without the new fields.
3. Added the NAP node lookup, required modal fields, reset-on-open and submit
   validation to the list page.
4. Added six surface assertions to the new regression test.
5. Re-ran lint and the test: 54 checks passed.

## Lineage

- Follow-up to `docs/walkthroughs/2026-11-29_140826_unauthorized-onu-nap-fields.md`.
- No endpoint or database change.

## Notes

- No migration or persistent database record changed.
- Both tag entry points now require NAP box and port.
