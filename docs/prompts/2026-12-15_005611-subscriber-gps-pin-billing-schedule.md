# Prompt: Subscriber GPS Pin Picker + Billing Schedule

**Timestamp:** 2026-12-15 00:56:11 (UTC+8)
**Module:** Subscribers / Subscriber Profile (`pages/subscribers/view.php`)
**Change ID:** NXR-20261215-005611

## Conversation summary

### 1. GPS pin picker

The user asked for a button in the **GPS Coordinate** section of
`view.php?id=1` that opens a map where they can select/pin the location.

Context found: the GPS Coordinate stat in the profile header showed the
coordinates as a link to Live Maps (when set) plus a pencil quick-edit
(`field=location`). The page loaded no Leaflet.

Implemented (managers only, `subscribers.manage`):

- Red **Pin** button in the GPS Coordinate stat → opens a Leaflet modal;
  click drops/moves a draggable pin, drag adjusts; **Use This Pin** saves
  immediately via the existing `quick_update.php` `field=location` (same
  audited endpoint as the pencil quick edit), then reloads the tab.
  **Clear Pin** (when coordinates exist) clears lat/lng after confirmation.
- A matching **Pin on Map** button in the Installation Address card opens
  the same modal in fill-only mode: *Use This Pin* fills the profile
  Latitude/Longitude inputs (and quick-edit inputs/state) and prompts the
  user to click Save; nothing is stored until the profile save.
- Centering fallback: subscriber coords → linked NAP coords → first mapped
  node → Philippines overview. (Subscriber #1 had no coords/NAP, which
  motivated the first-mapped-node fallback.)
- No new endpoint or migration. Leaflet CSS/JS, modal and JS render only
  for managers.

Test: `tests/test_subscriber_gps_pin_20261215_004702.php` — 27 checks,
then **28 passed, 0 failed** after the fallback-node improvement (one
initial failure was a test-string bug, since fixed; endpoint round-trip in
the test sets coordinates then restores the originals).

Browser verification: modal opened centered on the first mapped node with
tiles loaded; click moved the pin and updated readout/inputs. The user
was concurrently using the same shared tab and had already saved a pin
for Subscriber #1 (`9.6163885, 123.8679072`) during testing — the agent's
click-move test was cancelled without overwriting it, form-mode fill was
verified then discarded by reload, and the saved GPS was confirmed
unchanged in the page and DB. No console errors.

### 2. Billing schedule (start date + every nth day)

The user asked for, in the **Billing** tab, a button to add a **Start
Billing Date** and a button for **Billing Date: Every nth day of the
month**.

No billing-date columns existed. Implemented:

- Migration `20261215005135_alter_subscribers_add_billing_schedule_fields`
  adds nullable `billing_start_date DATE` and
  `billing_day_of_month TINYINT UNSIGNED` (1–31) to `subscribers`. Applied
  locally by targeted single-file apply only (older pending migrations,
  including the destructive sanitize seed, remain untouched — do not run
  `php migration.php` blindly).
- `quick_update.php` gained audited cases `billing_start_date` (strict
  `Y-m-d` validation) and `billing_day_of_month` (1–31); empty value clears.
- Billing tab gained a **Billing Schedule** card above Transactions showing
  Start Billing Date, Billing Date (“Every 15th day of the month”), and a
  computed **Next Billing Date**, with two manager-only buttons opening
  dedicated modals (date picker / day-of-month number 1–31), each with a
  Clear action. Button labels become dynamic once set
  (“Edit Start Billing Date”, “Billing Date: Every 15th Day”).
- Next-date rule: next occurrence of the billing day (clamped to the
  month's last day, rolling to next month when passed); a future start
  date overrides the candidate as the first billing date; start-date-only
  shows the start date. The pre-existing balance/period calculation based
  on `expiration_date` was deliberately **not** changed.

Test: `tests/test_subscriber_billing_schedule_20261215_005135.php` —
**35 passed, 0 failed**, including endpoint round-trip (set
2026-12-20 / day 15, verify DB, restore originals) and day-32 rejection.

Browser verification on `view.php?id=1&tab=billing`: card rendered
“Not set” ×3; set start = Dec 20, 2026 (Next = Dec 20, 2026); set billing
day = 15th (Next stayed Dec 20, 2026 because the future start wins);
cleared start via UI (Next recomputed to Dec 15, 2026); cleared day via
UI (all “Not set” again). Subscriber #1 left as found; no console errors.

### 3. Session documentation

At the user's explicit request (“please save the session”), this append-only
set was created (Documentation Hold lifted for this record; prior sets
untouched):

- `docs/prompts/raw/2026-12-15_005611-subscriber-gps-pin-billing-schedule.md`
- `docs/prompts/2026-12-15_005611-subscriber-gps-pin-billing-schedule.md`
- `docs/walkthroughs/2026-12-15_005611-subscriber-gps-pin-billing-schedule.md`
- `docs/changes/2026-12-15_005611-subscriber-gps-pin-billing-schedule.md`
- `docs/history/2026-12-15_005611-subscriber-gps-pin-billing-schedule.md`
- `docs/feature/changelog/subscribers/change_log_20261215_005611.md`

## Design decisions recorded

- Reuse `quick_update.php` for both features (existing auth/CSRF/audit and
  reload-on-success pattern) instead of new endpoints.
- GPS picker has two modes sharing one modal: direct-save (header Pin) and
  fill-only (Installation Address), so no modal stacking over Quick Edit.
- DivIcon pin (`bi-geo-alt-fill`) instead of Leaflet's default marker image.
- Billing schedule is stored/displayed only; it does not yet drive SOA
  generation, balance periods, or reminders (those still key off
  `expiration_date`).
- Nothing was committed by the agent; all changes from this and the prior
  session remain in the working tree for user review/commit.
