# Walkthrough — Waiting Auth Page

- **Timestamp:** 2026-08-04 12:00:00 UTC
- **Change ID:** NXR-20260804-120000
- **Author/Agent:** AI assistant (opencode)

## Summary

Added a dedicated "Waiting Auth" page under the Networks group that lists ONUs connected to the network that are still waiting for authorization on their OLT (state `wait_auth`, e.g. VSOL "Waiting Auth"). This surfaces unauthorized/unmapped ONUs that are physically attached but not yet activated, complementing the existing Monitoring (which only had a filtered tile) and LOS Subscribers pages.

## What was done

1. **`pages/networks/waiting-auth.php`** — new page:
   - Guards with `auth_require_permission('networks.view')`.
   - Queries `onu_link_status` where `state = "wait_auth"`, `JOIN olt_devices` (OLT model/IP) and `LEFT JOIN subscriber_onu`/`subscribers` for optional subscriber attribution.
   - Stat tiles: total Waiting Auth, mapped, unmapped counts.
   - DataTable `#waitingAuthTable` with `#` renumbering column (guideline Section 13) and columns: OLT, PON / ONU, ONT Serial, State, Subscriber, Last Change. Mapped ONUs link to the subscriber view; unmapped ones show "Unauthorized".
   - Emits `olt_state_label`/`olt_state_color` (amber) for the badge.
   - Guards DataTable init behind `hasRows` (avoids the TN/18 column-count issue when there are no rows).
   - Auto-reloads every 60s with a manual Refresh button.
2. **`templates/partials/sidebar.php`** — added `Waiting Auth` under Networks (after LOS Subscribers), gated by `networks.view`.
3. **`pages/main/monitoring.php`** — the "Waiting Auth" stat tile now links to `waiting-auth.php` (navigation) instead of merely filtering the alarm table in place.
4. Added `tests/test_waiting_auth_20260804120000.php` (24 assertions) covering page guards/columns/stat tiles/hasRows guard, sidebar entry + permission, the Monitoring link, and a functional insert/query/transition check of the `wait_auth` flow.

## Verification

- `php -l` clean on `waiting-auth.php` and `monitoring.php`.
- `tests/test_waiting_auth_20260804120000.php` — 24 passed, 0 failed.
- `tests/test_sidebar_categories_20260801_095435.php` — 92 passed, 0 failed (sidebar unchanged in expected groups/ordering).

## Notes

- The existing `test_olt` suite has a pre-existing failure unrelated to this change: it inserts `onu_link_status` with `olt_id = 1` before creating a matching `olt_devices` row, tripping the `fk_link_olt` foreign key.