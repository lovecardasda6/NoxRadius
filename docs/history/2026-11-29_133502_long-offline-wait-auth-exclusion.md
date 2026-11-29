# Implementation history — 2026-11-29_133502 — Long-offline wait-auth exclusion

## Timeline

1. The CRM Monitoring implementation at `2026-11-29_132823` classified every
   non-online row older than 7 days as Long Offline.
2. Review found that `wait_auth` rows are reachable but unauthenticated, so they
   should not be grouped with long-offline ONUs.
3. Added the `wait_auth` guard to `monitoring_is_long_offline()`.
4. Added direct and filter-level regression checks to the CRM monitoring test.
5. Re-ran PHP lint, the PHP test, Python discovery, and mapper validation.

## Lineage

- Follow-up to `docs/walkthroughs/2026-11-29_132823_crm-subscriber-monitoring.md`.
- Same helper, test, page, and permission model; no schema or query change.

## Notes

- The earlier walkthrough and change log remain untouched.
- The Long Offline filter still covers LOS, power-off, wired-down, and generic
  offline states.
