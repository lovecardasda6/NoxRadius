# Interpreted prompt — 2026-11-29_135606 — CRM monitoring OLT/PON filter

## Request

Add an OLT and PON filter to the CRM Monitoring Authorized tab so operators can
narrow the subscriber ONU list to one OLT and one PON port.

## Confirmed outcome

- Add OLT and PON selects above the Authorized table.
- Filter server-side with `?olt=<id>&pon=<number>` so refresh, bookmarks, and the
  existing status filters preserve the selection.
- PON options depend on the selected OLT and include configured ports plus any
  PON actually present in the authorized rows.
- Match the live OLT/PON slot first; fall back to the mapped slot when no live
  slot is available.
- Scope the Authorized stat tiles and status badge counts to the selected
  OLT/PON.
- Ignore invalid values: non-numeric, zero, or negative OLT/PON; PON without a
  valid OLT.
- Keep inactive OLTs in the dropdown with an `(inactive)` label.
- Keep the page read-only; no new endpoint, POST, or CSRF path.

## Constraints

- No migration, table, column, or index.
- Page permission remains `networks.view`.
- No changes to the Unauthorized tab.
- Historical documentation is append-only.
