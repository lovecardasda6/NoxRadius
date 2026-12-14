# Technical walkthrough — 2026-12-15_005611 — Subscriber GPS pin picker + billing schedule (start date & every-nth-day)

## Summary

Two additions to `pages/subscribers/view.php`, requested and verified in one
session:

1. **GPS pin picker** — a Pin button in the GPS Coordinate stat (and a
   matching button in Installation Address) opens a Leaflet modal where the
   user clicks/drags a pin; confirming either saves immediately through the
   existing location quick-update or fills the profile lat/lng fields.
2. **Billing schedule** — a Billing Schedule card at the top of the Billing
   tab with start-billing-date and billing-day-of-month settings, modals to
   set/clear them, and a computed Next Billing Date, backed by two new
   nullable subscriber columns.

## Purpose

- GPS: coordinates could previously only be typed or quick-edited as text in
  the profile header. The user wanted to visually pin the exact location on
  a map.
- Billing: subscribers had no start-billing date or recurring monthly
  billing day; the Billing tab only listed transactions. The user wanted
  both settings maintainable from that tab.

## Scope

- Page: `pages/subscribers/view.php` (GPS stat buttons, Installation
  Address button, pin modal, Billing Schedule card, billing modals, inline
  picker + billing JS, `subData` additions).
- Endpoint: `ajax/subscribers/quick_update.php` — two new field cases; the
  GPS picker reuses the pre-existing `location` case unchanged.
- DB: migration `20261215005135_alter_subscribers_add_billing_schedule_fields`
  (billing columns only; the GPS picker needs no schema change).
- Tests: `tests/test_subscriber_gps_pin_20261215_004702.php`,
  `tests/test_subscriber_billing_schedule_20261215_005135.php`.

Out of scope: changing expiration/balance/SOA computation, populating
billing schedules for existing subscribers, scheduler/reminder jobs keyed
to the new billing day, subscriber add/edit (`_form.php`) pages.

## Technical details

### GPS pin picker

- Header GPS Coordinate stat: red-outline **Pin** button
  (`#btnPinGps`, `bi-pin-map`) beside the existing pencil quick-edit,
  managers only (`$canManage` = `subscribers.manage`); the coordinate link
  to Live Maps is unchanged for viewers.
- Modal `#gpsPinModal` (managers only): Leaflet map `#gpsPinMap` (420px),
  selected lat/lng read-only inputs + readout, **Clear Pin** (visible only
  in save mode when coordinates exist), Cancel, **Use This Pin** (disabled
  until a pin is selected).
- Map init is lazy on first open (hidden-modal sizing): init inside a
  `setTimeout` after `shown`, `invalidateSize()`, then center. Centering
  fallback chain: current subscriber/form coordinates → linked NAP
  coordinates (`subData.node_latitude/longitude`, newly exposed) → first
  mapped node (`$gpsFallbackNode`, newly queried) → Philippines overview.
  Subscriber #1 had neither coordinates nor a node, which motivated the
  first-mapped-node step during development.
- Pin: draggable divIcon marker (`bi-geo-alt-fill`, red) — avoids Leaflet's
  default marker-image paths. Map click drops/moves it; `drag`/`dragend`
  update the readout live. Reopening resets to the currently saved/form
  values (an existing pin is pre-placed and *Use This Pin* starts enabled).
- Modes: `save` (header) POSTs `{field: "location", latitude, longitude}`
  to `quick_update.php` with the page CSRF token; success closes the modal,
  toasts, and reloads the active tab (mirrors quick-edit). `form`
  (Installation Address `#btnPinGpsForm`) fills `#latitude`/`#longitude`
  (and quick-edit inputs + `subData`) and toasts “Click Save to store it” —
  stored later by the profile form save. Clear Pin confirms via SweetAlert,
  then posts empty coordinates (existing endpoint clears both when empty).
- Leaflet CSS/JS are included only inside `if ($canManage)` blocks;
  non-managers get the previous page unchanged.

### Billing schedule

- Columns: `billing_start_date DATE NULL` and
  `billing_day_of_month TINYINT UNSIGNED NULL` (after `expiration_date`).
- Endpoint cases in `quick_update.php`:
  - `billing_start_date`: empty clears; otherwise strict `Y-m-d`
    (`DateTime::createFromFormat` round-trip check).
  - `billing_day_of_month`: empty clears; otherwise `^\d{1,2}$` and 1–31.
  - Both audit as `subscribers` update with before/after snapshots.
- Billing tab card (above Transactions, visible to all who can view the
  subscriber; buttons/modals/JS managers only):
  - Displays Start Billing Date, Billing Date (“Every 15th day of the
    month” with ordinal suffix), and Next Billing Date (server-computed).
  - **Add/Edit Start Billing Date** button → `#billingStartModal` (date
    input, prefilled from `subData`, Clear when set).
  - **Billing Date: Every nth Day of the Month** button →
    `#billingDayModal` (number input 1–31, prefilled, Clear when set);
    label becomes “Billing Date: Every 15th Day” once set.
  - Shared JS: `submitBillingField()` (POST serialize → toast →
    `reloadWithTab`) and `clearBillingField()` (SweetAlert confirm → POST
    empty value), mirroring the quick-edit submit pattern.
- Next Billing Date computation (PHP, in `view.php`):
  candidate = billing day this month clamped to the month's last day;
  if before today, roll to next month; if a start date exists and is later
  than the candidate, the start date is the next billing date; with no
  billing day, the start date itself is shown; with neither, “Not set”.
- Deliberately unchanged: `$billingPeriodStart`/balance math still keys off
  `expiration_date` (−1 month / earliest paid transaction). The schedule is
  stored and displayed; it does not yet drive SOA, balances, or reminders.

### Database application note

The billing migration was applied to the local DB by targeted single-file
apply + `migrations` record only. Older pending migrations (audit enum,
node-reports tables, and especially the destructive sanitize/demo-seed)
remain pending — do not run `php migration.php` blindly (see Risks in the
2026-12-15_004315 walkthrough).

## Files modified

- `pages/subscribers/view.php` (GPS picker + billing schedule; cumulative
  uncommitted diff also contains the earlier GPS-pin work when read together
  with the prior session)
- `ajax/subscribers/quick_update.php` (billing cases only)

## Files created

- `database/migrations/20261215005135_alter_subscribers_add_billing_schedule_fields.sql`
- `tests/test_subscriber_gps_pin_20261215_004702.php`
- `tests/test_subscriber_billing_schedule_20261215_005135.php`
- This documentation set (prompt, raw prompt, walkthrough, change record,
  history, feature changelog)

## Database impact

- Additive migration only (two nullable columns); applied and recorded
  locally. Test round-trips set then restored Subscriber #1's original
  values (GPS coordinates and billing fields), verified in the DB.
- GPS picker: no schema change (uses existing `latitude`/`longitude`).

## API impact

- No new endpoints. `quick_update.php` accepts two additional `field`
  values (`billing_start_date`, `billing_day_of_month`) under its existing
  `subscribers.manage` + CSRF guards. The GPS `location` case is reused
  as-is, including clear-on-empty semantics.

## Infrastructure impact

None. Leaflet 1.9.4 and SweetAlert2 were already used by other pages; both
are now also loaded on this page for managers (SweetAlert2 was already
loaded unconditionally).

## Risks

- Modal map init timing: Leaflet maps inside hidden Bootstrap modals need
  the delayed init + `invalidateSize()` used here; removing that delay can
  render a grey map.
- Direct-save pin mode reloads the page on success (existing quick-edit
  pattern); unsaved edits in other profile fields on the same screen would
  be discarded — the same trade-off the pencil quick-edit already makes.
- Billing schedule is not yet consumed by SOA/balance/reminders; users may
  expect the Next Billing Date to drive statements. Documented as future
  work rather than silently wiring it into expiration-based logic.
- Shared-tab verification: the user was using the same browser tab during
  checks (and saved Subscriber #1's GPS pin themselves mid-test). Agent
  checks used selector waits and cancelled/undid its own test mutations;
  final DB values were re-verified (GPS pin kept, billing fields cleared).

## Rollback considerations

- Code: revert the `view.php` sections and the two `quick_update.php` cases;
  delete the two tests. No other code depends on the new columns.
- Database: columns are nullable/additive and can remain unused (same
  policy as the cable migration). Removal would need a new migration with
  explicit approval; never edit the applied migration file.

## Testing performed

```powershell
php -l pages\subscribers\view.php
php -l ajax\subscribers\quick_update.php
php tests\test_subscriber_gps_pin_20261215_004702.php
php tests\test_subscriber_billing_schedule_20261215_005135.php
```

- GPS pin test: **28 passed, 0 failed** (static page/JS/endpoint checks,
  endpoint round-trip set→verify→restore on the first subscriber). One
  initial failure was a wrong expected substring in the test itself
  (clear-pin call includes a callback argument); corrected, page code was
  already right.
- Billing test: **35 passed, 0 failed** (migration applied/columns,
  page/modals/buttons, endpoint validation incl. day-32 rejection,
  set 2026-12-20 + day 15 → DB verify → restore originals).
- Browser (`https://noxradius.test/pages/subscribers/view.php?id=1`):
  - GPS: Pin opened the modal centered on the first mapped node (no
    subscriber/NAP coords); a pin saved during the session
    (`9.6163885, 123.8679072`, by the user in the shared tab) was shown
    pre-placed with Clear Pin visible; agent click-move updated the pin,
    readout and lat/lng inputs, then Cancel left the saved GPS untouched.
    Form-mode fill (`9.6159493, 123.8687253`) was verified in the inputs
    and discarded via reload without saving.
  - Billing (`&tab=billing`): card rendered “Not set” ×3 with both
    buttons; Start = Dec 20, 2026 saved via modal (Next = Dec 20, 2026,
    button became Edit…); billing day = 15 saved (displays “Every 15th
    day of the month”, Next stayed Dec 20, 2026 since the future start
    wins); UI clears restored “Not set” ×3 and reset button labels.
  - No console errors in either flow. Screenshots are session artifacts,
    not committed.

## Compatibility notes

- Quick-edit pencil for location and the profile Installation Address form
  keep working; picker fills/saves through the same fields and endpoint.
- Non-managers see no pin buttons, billing buttons, modals, or Leaflet
  assets; read-only displays are unchanged (GPS link to Live Maps intact).
- Subscriber add/edit pages (`_form.php`) are unchanged — billing columns
  default to NULL there.

## Future considerations

- Wire the billing schedule into SOA/balance periods and reminders once
  the business rule is confirmed (start date vs expiration interplay,
  proration for the first period).
- Backfill `billing_day_of_month` from existing expiration dates if the
  business wants current subscribers migrated onto explicit schedules.
- Add the same pin picker to subscriber add/edit forms (`_form.php`) if
  desired, reusing the modal pattern (fill-only mode).
- Decide/apply the pre-existing pending migrations with backup + approval
  (see 2026-12-15_004315 walkthrough Risks).
