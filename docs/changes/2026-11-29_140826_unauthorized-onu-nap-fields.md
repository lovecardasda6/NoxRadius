# Condensed change record — 2026-11-29_140826 — Unauthorized ONU NAP box and port

**Change:** Added NAP box and NAP port fields to
`pages/networks/unauthorized-onu-view.php` and its tag endpoint.

**Storage:** `subscribers.node_id` and `subscribers.port_number` via the
existing Tag to Subscriber form. No migration.

**Required:** Both fields are required in the browser and on the server. NAP
must be a non-deleted `nodes` row of type `NAP` or `Access Point`. Port is
trimmed text up to 50 characters.

**Display:** ONU Details and Quick Info show the NAP box name and port once the
ONU is tagged; untagged ONUs show `Not set` / `—`.

**Audit:** NAP node id, NAP name and port are included in the audit record and
success message.

**Files:** `pages/networks/unauthorized-onu-view.php`,
`ajax/networks/unauthorized_onu_tag.php`, and
`tests/test_unauthorized_onu_nap_fields_20261129_140826.php`.

**Tests:** PHP lint clean; new test 48/48; Python discovery 37/37; mapper
validation 0 problems; live page render with the requested URL succeeded.

**Data:** No migration, schema, index, seeder, or persistent database record
changed.

**Docs:** New append-only prompt, walkthrough, change log, change record,
history, and usage records; guidelines Section 33 appended.
