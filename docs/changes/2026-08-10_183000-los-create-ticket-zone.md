# Change — LOS Subscribers: Zone-Level Create Repair Ticket

- **Timestamp:** 2026-08-10 18:30:00 (UTC+8)
- **Change ID:** NXR-20260810-183000
- **Extends:** NXR-20260810-130000

## Summary

The LOS Subscribers page now offers a **Create Ticket** button on every zone
card (wide-area group), in addition to the existing per-row and per-NAP
buttons. Clicking opens the New Ticket form with all affected subscribers in
that zone pre-populated as the ticket's affected list and a pre-filled repair
description. After the repair, the technician can run the **Check Health**
action on the ticket to verify the affected clients are back online.

## What Changed

- `pages/networks/los-subscribers.php`:
  - Per-zone subscriber id aggregation (`$zoneSubIds`).
  - Zone description string (`$zoneDesc`, `Repair - LOS in Zone <zone_code>
    (N subscribers)`).
  - Gated **Create Ticket** button on each zone card below the Blast SMS
    button, linking `new.php?affected=<ids>&desc=<encoded desc>`.
- `tests/test_ticket_affected_subscribers_20260810120000.php`: added zone
  deep-link checks (now 81 checks total).

## Why

Complete the outage workflow so a wide-area outage can be raised as one repair
ticket at the zone level, mirroring the NAP-level aggregation.

## Database Impact

- None.

## Rollback Considerations

- Revert the zone button block and aggregation in
  `pages/networks/los-subscribers.php`, and the added test checks.

## Verification

- `php -l` clean on both files.
- Test suite: 81 passed, 0 failed.
- Render smoke test confirmed the zone card link
  `new.php?affected=1,43&desc=Repair%20-%20LOS%20in%20Zone%20DM-P1%20(2%20subscribers)`
  plus per-row and per-NAP links.
