# Condensed change record — 2026-11-29_135606 — CRM monitoring OLT/PON filter

**Change:** Added OLT and PON filters to the CRM Monitoring Authorized tab at
`pages/subscribers/monitoring/index.php`.

**Behavior:** `?olt=<id>&pon=<number>` narrows the authorized rows. The live
OLT/PON slot wins; the mapped slot is the fallback. PON is ignored without a
valid OLT. Invalid, zero, negative, and unknown values reset to “All”.

**UI:** GET filter bar with OLT and dependent PON selects, Apply, Reset, and an
active-filter chip. Refresh and status filter links preserve both values.

**Counts:** Authorized stat tiles, tab badge, and status filter badges follow the
selected OLT/PON. The chip shows `X of Y`.

**OLT list:** All non-deleted OLTs; inactive devices are labeled `(inactive)`.

**Files:** `helpers/monitoring.php`,
`pages/subscribers/monitoring/index.php`,
`tests/test_crm_subscriber_monitoring_20261129_132823.php`, plus the new
`tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php`.

**Tests:** PHP lint clean; new test 48/48; existing CRM test 54/54; Python
discovery 37/37; mapper validation 0 problems.

**Data:** No migration, schema, index, seeder, or database record changed.

**Docs:** New append-only prompt, walkthrough, change log, change record,
history, and usage records; guidelines Section 32 appended.
