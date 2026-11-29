# Condensed change record — 2026-11-29_141548 — List-page tag modal NAP fields

**Change:** Added required NAP Box and NAP Port fields to the tag modal on
`pages/networks/unauthorized-onu.php` so it still satisfies the updated tag
endpoint.

**Behavior:** NAP nodes are loaded from the same node query as the detail page.
Both fields are required, cleared when the modal opens, and validated before
submit.

**Files:** `pages/networks/unauthorized-onu.php` and
`tests/test_unauthorized_onu_nap_fields_20261129_140826.php`.

**Tests:** PHP lint clean; new test 54/54 passed.

**Data:** No migration, schema, index, seeder, or database record changed.

**Docs:** New append-only walkthrough, change record, and history; guidelines
Section 34 appended.
