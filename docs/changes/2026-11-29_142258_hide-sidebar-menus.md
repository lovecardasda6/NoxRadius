# Condensed change record — 2026-11-29_142258 — Hide four sidebar menu entries

**Change:** Removed four sidebar menu entries after checking inbound references.

**Removed menus:** Main → Monitoring, Main → High Readings,
Main → Unauthorized ONU, CRM → LOS Subscribers.

**Audit result:** Monitoring and Unauthorized ONU pages are still referenced from
other pages. High Readings and LOS Subscribers have no in-app inbound links
beyond the sidebar. All page files were retained.

**Sidebar cleanup:** Removed the LOS and Unauthorized ONU badge count queries and
their badge markup. CRM Monitoring and Networks Health Monitoring remain.

**Module map:** Removed stale sidebar nodes, retained pages as unlinked page
nodes, updated builder/seed, and regenerated the markdown report.

**Tests:** New hidden-menu test 36/36; PHP menu-order test passed; Python
discovery 38/38; map validation 0 problems.

**Data:** No migration, schema, index, seeder, or database record changed.

**Docs:** New append-only prompt, walkthrough, change log, change record, and
history; guidelines Section 35 appended.
