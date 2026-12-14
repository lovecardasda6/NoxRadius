# Raw prompt — 2026-12-15_005611 — Subscriber GPS pin picker + billing schedule

## User request 1 — GPS pin on map

> https://noxradius.test/pages/subscribers/view.php?id=1, in the GPS Coordinate, please add a button to pin in the map ,when click will open map and select in the map to pion

("pion" = pin.)

## User request 2 — Billing start date + every-nth-day billing date

> https://noxradius.test/pages/subscribers/view.php?id=1, in the Billing Tab, Please add Button to add Start Billing Date and a Button Billing date Every nth day of the month

## User request 3 — save the session

> please save the session

## Notes

- No clarifying questions were asked for these two features; the design
  choices made by the agent are recorded in the full prompt/walkthrough
  files (header Pin button saves directly through the existing quick-update
  endpoint; Installation Address picker fills the form fields; billing
  schedule stored in two new nullable subscriber columns).
- No credentials were provided in this session segment. (The browser tab
  was already signed in; the user was also actively using the same shared
  browser tab during verification, which caused occasional navigation
  races — waits targeted the new controls by selector.)
- This session continues the earlier 2026-12-15_004315 session (live-map
  fiber cables), whose documentation set is separate and untouched.
