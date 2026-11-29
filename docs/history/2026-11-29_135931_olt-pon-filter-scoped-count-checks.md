# Implementation history — 2026-11-29_135931 — OLT/PON filter scoped-count checks

## Timeline

1. The OLT/PON filter implementation passed its first test run with 48 checks.
2. Review found that the test did not prove the stat tiles and badges were
   scoped to the selected OLT.
3. Added a scoped-count assertion and an unfiltered-total assertion.
4. Re-ran the test: 50 checks passed.

## Lineage

- Follow-up to `docs/walkthroughs/2026-11-29_135606_crm-monitoring-olt-pon-filter.md`.
- Test-only; production behavior is unchanged.

## Notes

- The original walkthrough records the first run; this record captures the
  final test count.
- No migration or database record changed.
