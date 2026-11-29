# Condensed change record — 2026-11-29_132823 — CRM subscriber monitoring

**Change:** Added `CRM / Monitoring` at
`pages/subscribers/monitoring/index.php` with Authorized and Unauthorized tabs.

**OLT side:** MAC address, serial, OLT/PON/ONU identity, online/offline state,
derived offline cause (Power Off, Onu Los, Wired Down), disconnect time, and
ONU RX / OLT RX when the OLT reports online.

**RADIUS side:** Active `radacct` session detection and latest `radpostauth`
result, including OLT-online/RADIUS-offline and auth-rejected mismatch badges.
`freeradius_username()` keeps the view ready for future IPoE.

**Filters:** All, Online, Long Offline (7+ days), High Reading (`> -23 dBm`),
and LOS / Wired Down. Invalid values fall back to `all`.

**Permissions:** `networks.view` for the page, `subscribers.view` for profile
links, `networks.manage` for Poll All.

**Tests:** PHP lint clean; new CRM monitoring test all checks passed; Python
discovery 37/37 passed; mapper validation 0 problems.

**Data:** No migration, schema, index, seeder, or database record changed.

**Docs:** New append-only records only; guidelines Section 30 appended.
