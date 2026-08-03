# Prompt — Subscribers Module (Add New Subscriber)

**Timestamp:** 2026-08-03 12:27:03 UTC
**Change ID:** NXR-20260803-122703
**References:** NXR-20260801-111752 (record audit/soft delete), NXR-20260801-102507 (network nodes CRUD pattern)

Build the CRM Subscribers module. Creating a new subscriber opens a dedicated page (`pages/subscribers/add.php`) with the following field groups:

- **Primary Details:** First Name*, Middle Name, Last Name*, Extension (Jr, Sr), Gender (select), Country (default Philippines)
- **Contact Information:** Email, Phone
- **Installation Address:** House/Block/Lot No., Street, Subdivision/Village, Barangay*, City/Municipality*, Province*
- **Additional Information & Location:** Date of Birth (dd/mm/yyyy), Place of Birth, GPS Latitude, GPS Longitude
- **Account Details:** Client Type* (default Residential), Branch* (select), Internet Plan* (select), Initial Status* (Pending; status restricted to Pending), General Address / Notes
- **Network/Radius Credentials:** PPPoE/Hotspot Username* (auto-generated based on Name), Radius Password* (auto-generated 10-digit PIN), Simultaneous Use

Decisions confirmed with the user:
1. Internet Plan is a new `internet_plans` table seeded with common plans (Fiber 25/50/100/200).
2. Simultaneous Use is a number input defaulting to 1 (allowed concurrent sessions).
3. RADIUS credentials are stored in `subscribers` only for now; `radcheck`/`radreply`/`radusergroup` syncing is deferred (user planning PPPoE and IPoE later).

## Work Performed

1. Migration `20260803122703_create_internet_plans_and_subscribers.sql`: created `internet_plans` (seeded) and `subscribers` (with record-audit/soft-delete columns); applied via `migration.php`.
2. Added `subscribers.view`/`subscribers.manage` to the role permission map and gated the sidebar Subscribers entry.
3. Created `helpers/subscribers.php`: `subscriber_full_name`, `subscriber_generate_username`, `subscriber_generate_pin`, `subscriber_parse_dob`, plus option-list helpers.
4. Created `pages/subscribers/index.php` (DataTable list + Add New Subscriber button), `add.php`, `edit.php`, and the shared `_form.php`.
5. Created `ajax/subscribers/save.php` (validation, auto-generated username/PIN, audit, status forced to pending on create) and `ajax/subscribers/delete.php` (soft delete + audit).
6. Added `CRUD.initSubscribers` and `CRUD.initSubscriberForm` (auto-generate username/PIN, geo-locate, AJAX submit) to `assets/js/crud.js`.
7. Wrote `tests/test_subscribers_20260803122703.php` (89 assertions, transaction-wrapped/non-destructive) and end-to-end verified the real `save.php` path via a transaction harness (valid save, missing required fields, bad DOB, duplicate username — all handled, all rolled back).
8. Also wrapped `test_auth_audit_20260801_093649.php` in a transaction (it was committing 3 audit rows per run).
9. Updated `project-init/structure.md`; created the timestamped documentation set.
