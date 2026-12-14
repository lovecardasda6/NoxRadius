# Condensed change record — 2026-12-15_005611 — Subscriber GPS pin picker + billing schedule

**GPS pin:** Red **Pin** button in the GPS Coordinate stat (plus **Pin on
Map** in Installation Address) opens a Leaflet modal — click to drop the
pin, drag to adjust, readout + lat/lng fields update live. Header mode
saves immediately via the existing `quick_update.php` location case
(audited, reloads tab); form mode fills the profile lat/lng inputs for the
profile Save. Clear Pin removes saved coordinates after confirmation.
Centering falls back subscriber → NAP → first mapped node → Philippines.
Managers only; no new endpoint/migration.

**Billing schedule:** New Billing Schedule card atop the Billing tab showing
Start Billing Date, Billing Date, and computed Next Billing Date, with
**Add Start Billing Date** and **Billing Date: Every nth Day of the Month**
buttons opening dedicated modals (set/clear, 1–31 validation). Stored in new
nullable `billing_start_date` + `billing_day_of_month` columns (migration
`20261215005135_...`, applied locally by targeted single-file apply only)
via two new audited `quick_update.php` cases. Next-date rule: next nth-day
occurrence clamped to month-end, future start date wins as first billing
date. Existing expiration-based balance/SOA logic unchanged.

**Tests:** GPS pin test 28/28; billing schedule test 35/35 (both include
endpoint round-trips that restore original values). Browser-verified on
Subscriber #1: pin click/drag + form fill (unsaved fill discarded, user's
own saved pin `9.6163885, 123.8679072` left intact); billing set
Dec 20, 2026 + every 15th (Next = Dec 20, 2026), then UI-cleared back to
“Not set”. No console errors.

**Docs:** New append-only prompt (full + raw), walkthrough, condensed change
record, history, and Subscribers feature changelog — created at the user's
explicit request to save the session. Prior 004315 documentation untouched.
Nothing committed by the agent.
