# Interpreted prompt — 2026-11-29_132823 — CRM subscriber monitoring

## Request

Implement the approved `CRM / Monitoring` module as a read-only page that shows
OLT-side subscriber ONU readings and cross-checks them against FreeRADIUS.

## Confirmed outcome

- Show Account ID, subscriber name, MAC address, serial, OLT/PON/ONU identity,
  OLT status, offline cause, disconnect time, ONU RX and OLT RX.
- Show ONU RX and OLT RX only when the OLT reports the ONU as online.
- Derive offline cause from the polled state, raw state and deregistration
  reason: Power Off, Onu Los, Wired Down, Waiting Auth, or generic Offline.
- Show RADIUS session status and the latest `radpostauth` result.
- Highlight OLT/RADIUS mismatches, including OLT online but RADIUS offline or
  authentication rejected.
- Keep the module ready for future IPoE by resolving the RADIUS identity through
  `freeradius_username()`.
- Respect existing database-driven user permissions.

## Constraints

- Read-only module; no tagging, deleting, or authorization mutations.
- Use `networks.view` as the base permission.
- Use `subscribers.view` for subscriber profile links.
- Use `networks.manage` for the Poll All action.
- No new migration, table, column, or index.
- Do not edit any existing migration or historical documentation.
- Use temporary map copies for mapper tests; write the final result back to the
  live module map only through the implementation callback.
