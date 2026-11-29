# Condensed change record — 2026-11-29_135931 — OLT/PON filter scoped-count checks

**Change:** Added two assertions to
`tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php` proving the
Authorized count is scoped to the selected OLT and the unfiltered total is kept
for the `X of Y` chip.

**Files modified:** `tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php`

**Tests:** PHP lint clean; OLT/PON filter test 50/50 passed.

**Data:** No migration, schema, index, seeder, or database record changed.

**Docs:** New append-only walkthrough, change record, and history.
