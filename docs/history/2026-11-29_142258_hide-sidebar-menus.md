# Implementation history — 2026-11-29_142258 — Hide four sidebar menu entries

## Timeline

1. The user asked to remove or hide four sidebar menu entries, but only after
   checking whether they are unused or unreferenced.
2. Searched application code (excluding tests, docs, and module-map metadata)
   for each target page path.
3. Found inbound links to `pages/main/monitoring.php` and the Unauthorized ONU
   pages; found no inbound app links to High Readings or LOS Subscribers.
4. Chose the non-destructive option: remove navigation entries, retain all page
   files, and remove now-unused badge queries/markup.
5. Updated the module map builder, seed model, live map JSON, and generated
   markdown so the hidden pages are no longer represented as sidebar menus.
6. Updated existing tests that asserted the old sidebar state and added a new
   focused regression test.
7. Ran lint, focused PHP tests, Python discovery, and map validation.
8. Created append-only documentation and appended guidelines Section 35.

## Lineage

- Follows the CRM Monitoring and Unauthorized ONU NAP work from earlier the same
  day. Those pages and their flows are preserved.
- No prior menu-removal feature entry existed.

## Notes

- No migration or persistent database record changed.
- Legacy PHP test failures remain for unrelated fixture/schema/markup issues.
- The two pages without inbound links are retained for direct URL access and
  future restoration.
