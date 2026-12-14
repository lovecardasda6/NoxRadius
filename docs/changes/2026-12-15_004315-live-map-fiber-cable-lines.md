# Condensed change record — 2026-12-15_004315 — Live-map fiber cable lines with repositionable ends

**Change:** Drawable fiber cable lines on the Networks live map: click to
bend, drag points/midpoints/whole line, free core count (1–999), main cable
color + optional per-core colors, node-snapped endpoints, direct end-handle
dragging, and Edit Route end repositioning with a live endpoint badge.

**Storage:** Existing `cables` table (`fiber_count` = cores) + new
`line_color`, `route_json`, `core_colors_json` from migration
`20261215002818_alter_cables_add_color_route_and_core_colors`. The migration
creates `cables` when missing (migration-built DBs never had it) and adds
columns conditionally otherwise; applied locally by targeted single-file
apply only.

**API:** New `ajax/networks/cable_save.php` and `cable_delete.php`
(`networks.manage` + CSRF, validated, audit-logged, soft delete).

**Session context:** Started with a read-only DB audit: clean tree at
`bc29979`, HEAD added the `node_reports` migration, local DB had 125 files
vs 122 applied with 3 pending (incl. a destructive sanitize seed — left
pending, do not run `php migration.php` blindly).

**Key fix:** Leaflet SVG vertex dragging proved unreliable in browser tests
(`baseVal` TypeError, end point unmoved); all cable dragging now uses one
manual container-drag helper. Ends are distinct handles (white on the idle
map for direct drag-and-save, dark in Edit Route), snap to nodes within
30 m, and the edit bar shows `Start: ... / End: ...` live.

**Tests:** PHP regression test 63/63; CLI endpoint create/reject/update/delete
passed; live browser verification of draw, save, popup, midpoint bend,
idle end drag with node snap, Edit Route end drag, and UI delete. Test
cables cleaned up; user cable `MainLine1` untouched.

**Docs:** New append-only prompt (full + raw, credential redacted),
walkthrough, condensed change record, implementation history, and Networks
feature changelog — created at the user's explicit request to save the
session.
