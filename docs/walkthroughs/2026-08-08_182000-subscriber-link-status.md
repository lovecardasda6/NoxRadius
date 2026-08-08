# Walkthrough — Subscriber Link Status (Subscribers page)

## Summary

Added a **Link Status** column to the Subscribers list page. Each subscriber now shows a
live badge indicating whether their ONT is **Online** or **Offline**, and for offline
devices the reason: **power outage** (`offline_po`), **LOS / fiber cut** (`offline_los`),
or a generic offline state (`offline_unknown`). The device is matched to the subscriber
by **ONT Serial**.

## Purpose

Operators answering calls about a customer without internet need to know instantly
whether the outage is at the subscriber's ONT (power failure or fiber LOS) versus a
billing/account problem. The subscriber list previously only showed the account status
(active/suspended/disconnected); the new column surfaces the physical link state from the
OLT's `onu_link_status` data directly in the list.

## Scope

- Read-only enhancement to `pages/subscribers/index.php`.
- No schema changes, no new endpoints, no new permissions.
- Test coverage in `tests/test_subscriber_link_status_20260808_182000.php`.

## Technical Details

- **Mapping by ONT Serial:** the page query left-joins `subscriber_onu` (one row per
  subscriber, carrying `ont_serial`) and then `onu_link_status` on
  `ol.ont_serial = so.ont_serial`. Because a serial can appear on more than one
  `onu_link_status` row (the table's unique key is `olt_id, pon_port, onu_index`), the
  link table is reduced to the **latest row per serial** with a derived table:
  ```sql
  LEFT JOIN (
      SELECT ls.ont_serial, ls.state, ls.raw_state, ls.last_seen
      FROM onu_link_status ls
      INNER JOIN (
          SELECT ont_serial, MAX(id) AS max_id
          FROM onu_link_status
          WHERE ont_serial IS NOT NULL AND ont_serial <> ''
          GROUP BY ont_serial
      ) lm ON lm.max_id = ls.id
  ) ol ON ol.ont_serial = so.ont_serial
  ```
  This keeps exactly one link row per serial (the newest by `id`).
- **Display logic per row:**
  - No ONT serial mapped → muted `No ONT` badge.
  - Serial mapped but no link row yet → `Unknown` badge.
  - Otherwise → colored badge using `olt_state_label()` / `olt_state_color()` from
    `helpers/olt.php` (`online` green, `Offline · Power` purple, `Offline · LOS` red).
  - The ONT serial is shown in small muted text under the badge, and a tooltip includes
    the raw vendor state and last-seen timestamp for diagnosis.
- **Helper reuse:** `helpers/olt.php` already canonicalizes vendor states (`Working` →
  `online`, `Dying Gasp` → `offline_po`, `LOS` → `offline_los`); the page simply renders
  those, so reasons stay consistent with the OLT monitoring pages.
- **DataTables:** the incrementing `#` column remains the first column; the new column is
  non-searchable/orderable by default like the others.

## Files Modified

- `pages/subscribers/index.php`

## Files Created

- `tests/test_subscriber_link_status_20260808_182000.php`

## Database Impact

- None (read-only change over existing `subscriber_onu` and `onu_link_status`).

## API Impact

- None.

## Infrastructure Impact

- None.

## Risks

- Low. The derived-table join is read-only; `olt_state_label()`/`olt_state_color()` are
  pure functions. Serialless subscribers simply show `No ONT`.

## Rollback Considerations

- Remove the `Link Status` column header/cell and the serial joins from the page query.

## Testing Performed

- `php -l` clean on `pages/subscribers/index.php`.
- `php tests/test_subscriber_link_status_20260808_182000.php` — 27/27 assertions pass,
  covering: page structure (Link Status column, serial join, latest-per-serial `MAX(id)`,
  fallbacks), label/color mapping (online / power outage / LOS), and an end-to-end DB
  test proving the latest row per serial wins and the power-outage reason resolves
  correctly; unmapped subscribers yield a null link state.
- `php tests/test_subscribers_20260803122703.php` — 175/175 assertions pass (regression).

## Compatibility Notes

- The badge labels match the existing OLT monitoring pages (`olt_state_label`), so the
  same vocabulary appears across the app.
- Subscribers with no ONT serial mapped are shown as `No ONT` rather than a false
  "offline" reading.

## Future Considerations

- Link the badge to the subscriber view page's Network Mapping card.
- Add page-header summary counts (online / power / LOS).
- Optionally show RX power (`onu_rx` / `olt_rx`) in the tooltip when present.
