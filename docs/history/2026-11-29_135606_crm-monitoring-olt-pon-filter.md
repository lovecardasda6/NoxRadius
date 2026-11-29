# Implementation history — 2026-11-29_135606 — CRM monitoring OLT/PON filter

## Timeline

1. The mapper handoff selected the Authorized tab (`n-4a6245c76c`) and feature
   `e-623371c871`, “Filter Onu by OLT and PON”.
2. Reviewed the existing CRM Monitoring page and confirmed the query already
   exposes live and mapped OLT/PON values.
3. Presented three options: server-side GET filter, DataTables column filter,
   and SQL filter. Recommended the server-side GET filter.
4. The client approved with “yes”, accepting the recommended defaults.
5. Added normalization, effective-slot, filtering, and PON option helpers.
6. Added the OLT/PON filter bar, scoped counts, URL preservation, and dependent
   PON select to the page.
7. Tightened the existing CRM test to allow a read-only GET form.
8. Added and ran the new OLT/PON filter regression test.
9. Ran the existing CRM test, Python discovery, and mapper validation.
10. Created append-only documentation and appended guidelines Section 32.
11. Wrote the result back to the Module Mapper.

## Lineage

- Builds on `docs/walkthroughs/2026-11-29_132823_crm-subscriber-monitoring.md`.
- Uses the existing Authorized tab and `helpers/monitoring.php`.
- No schema or query change; the filter runs over the rows the page already
  loads.

## Notes

- The Unauthorized tab and Main Monitoring page remain unchanged.
- No migration or database record changed.
- The previous documentation files were not edited.
