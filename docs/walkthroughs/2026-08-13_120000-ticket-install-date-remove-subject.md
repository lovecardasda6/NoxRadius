# Walkthrough: Ticket Install Date Field + Subject Removal

**Date:** 2026-08-13

**Scope:** New Ticket page Install tab — add Installation Date, remove Subject.

## Before

The **Install** tab of `pages/tickets/new.php` had a required **Subject** text
input (`#subject`). Install tickets could not be created without posting a
subject; `ajax/tickets/save.php` rejected empty subjects with
`Subject is required.`. There was no date field on the Install tab (the
Repair tab already had `scheduled_at`).

## Change

1. **Markup (`pages/tickets/new.php`)**
   - Replaced the Subject `<input id="subject">` block with an
     `Installation Date` input: `<input type="datetime-local"
     class="form-control" id="installation_date" name="installation_date">`.
   - Removed the group-repair `#subject` autofill snippet in
     `renderAffectedChips()`.
- Removed the `if (isInstall && $("#subject").val() === "") { ... focus }`
  shortcut in the type-toggle handler.
- Moved the **Agent Name** input out of the Install tab so it renders next to
  **Priority** in the bottom shared row. The four bottom-row columns
  (Category / Status / Priority / Agent Name) use `col-md-3` instead of
  `col-md-4`.
- Added a **Locate Technician** button under the Install tab's **Assigned
  Personnel** select (`locateTechBtnInstall`), wired to
  `window.NXTechLocationMap.open` with `#branch_id` and `#assigned_to`.

2. **Client submit (`assets/js/crud.js`)**
   - `CRUD.initNewTicket()` install branch: dropped `data.subject = ...` and
     added `data.scheduled_at = $("#installation_date").val();`.

3. **Backend (`ajax/tickets/save.php`)**
   - Install branch of the subject derivation no longer rejects empties.
   - Derives `Install - <contact person>` (fallback `Install ticket`).
   - The install date is carried as `scheduled_at` into
     `tickets.scheduled_at` (datetime column already existed, install and
     repair are mutually exclusive so no migration was required).

## After

- The Install tab renders **Installation Date** (datetime-local) and has no
  Subject field.
- Creating an install ticket without a subject succeeds; the list shows a
  derived subject like `Install - Juan Cruz`.
- The chosen installation date is persisted to `tickets.scheduled_at`.

## How to verify

1. Log in as an admin, open the New Ticket page, switch to **Install**.
2. Confirm there is no Subject field and there is an Installation Date field.
3. Fill in contact/address/date, submit — toast shows "Ticket created!".
4. On the Tickets list/DB, confirm the subject is auto-derived
   (`Install - <contact person>`) and `scheduled_at` holds the chosen date.