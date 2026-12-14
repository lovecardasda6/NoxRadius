# Implementation history — 2026-12-15_005611 — Subscriber GPS pin picker + billing schedule

## Timeline

1. **GPS pin picker.** User asked for a pin button in the GPS Coordinate
   section of `view.php?id=1` opening a map to select the pin. Found: header
   stat with Live-Maps link + pencil quick-edit (`field=location`), profile
   Installation Address lat/lng inputs, no Leaflet on the page. Added a
   manager-only Pin button and a matching Installation Address button
   sharing one Leaflet modal (`#gpsPinModal`): click/drag pin with live
   lat/lng readout; header mode saves via the existing audited
   `quick_update.php` location case, form mode only fills inputs; Clear Pin
   posts empty coordinates after SweetAlert confirmation. Lazy map init on
   modal show with `invalidateSize()`.
2. **Fallback-centering fix within the same feature.** Subscriber #1 had no
   coordinates and no NAP, so the picker would have opened on a wide
   Philippines view. Added `$gpsFallbackNode` (first mapped node) into the
   fallback chain: subscriber → NAP → first mapped node → overview.
3. **GPS verification.** Test created: 27 checks, one initial failure traced
   to a wrong expected substring in the test (page code correct), fixed.
   After the fallback improvement: **28 passed, 0 failed**, including an
   endpoint round-trip that set then restored coordinates. Browser: Pin
   modal centered on the first mapped node; click-move updated pin/readout;
   form-mode fill verified and discarded by reload. The user was using the
   same shared tab concurrently and saved Subscriber #1's pin
   (`9.6163885, 123.8679072`) during the session — left untouched and
   re-verified in the page and DB.
4. **Billing schedule.** User asked for Billing-tab buttons to add a Start
   Billing Date and a billing date every nth day of the month. No billing
   columns existed. Created migration
   `20261215005135_alter_subscribers_add_billing_schedule_fields` (nullable
   `billing_start_date`, `billing_day_of_month`), applied locally by
   targeted single-file apply only (older pending migrations — notably the
   destructive sanitize seed — remain pending). Added audited
   `quick_update.php` cases with strict date and 1–31 validation, a Billing
   Schedule card (start / billing day / computed next date) above
   Transactions, and two modals with dynamic button labels and Clear
   actions. Existing expiration-based balance logic deliberately unchanged.
5. **Billing verification.** Test: **35 passed, 0 failed**, including
   endpoint round-trip (2026-12-20 + day 15, day-32 rejection, restore).
   Browser on `&tab=billing`: set start Dec 20, 2026 → Next = Dec 20, 2026;
   set day 15 → “Every 15th day of the month”, Next stayed Dec 20, 2026
   (future start wins); cleared both via the UI back to “Not set”.
   Subscriber #1 left as found.
6. **Session documentation.** At the user's explicit request, this
   append-only documentation set was created. The earlier
   2026-12-15_004315 set (fiber cables) is untouched; all code changes from
   both sessions remain uncommitted in the working tree.

## Lineage

- Continues the 2026-12-15_004315 session (live-map fiber cables + session
  docs) the same night; same working tree, same targeted-migration-apply
  caution, same browser-verification approach (shared tab, selector waits).
- Reuses established patterns: quick-edit modal + `quick_update.php`
  audited field updates with reload-on-success, SweetAlert toasts,
  `subData` JS state, and the manual-drag lessons from the cable work
  (here the pin uses Leaflet's draggable divIcon marker, verified by
  click/drag events in-browser).

## Notes

- Cumulative `git diff` for `view.php` spans both features of this session
  (GPS pin + billing schedule) on top of the prior session's uncommitted
  state; per-feature attribution is in the walkthrough's file sections.
- Test-only mutations were always restored (coordinates and billing
  fields), except the user's own GPS pin save made in the shared tab,
  which was preserved. Append-only `audit_logs` entries from testing and
  from the user's own saves remain by design.
