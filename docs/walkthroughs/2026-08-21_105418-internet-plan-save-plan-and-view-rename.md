# Walkthrough: Internet Plan Form — "Save Plan" Renamed to "Save Plan and View"

**Date:** 2026-08-21

**Scope:** Add New Internet Plan page (`pages/items/internet-plan-form.php`),
create-mode bottom button row only.

## Before

The create-mode primary submit button was labeled **Save Plan**
(`#planSaveBtn`, `data-action="save_profile"`). On success it saved the plan
and redirected to the plan's information page
(`internet-plan-form.php?id=<newId>`).

## Change

- Label renamed from **Save Plan** to **Save Plan and View** to make the
  post-save navigation explicit. Icon (`bi-save`), id, classes, and
  `data-action="save_profile"` are unchanged.
- No behavior change: clicking it still saves the internet plan via
  `ajax/items/plan_save.php` and redirects to the saved plan's information
  page after the success toast (700 ms), handled by `CRUD.initPlanForm` in
  `assets/js/crud.js`.
- The sibling **Save and Create New Plan** button and edit-mode **Save
  Changes** button are untouched.

## After

Create mode renders: `[Save and Create New Plan] [Save Plan and View]`.

## How to verify

1. Open `pages/items/internet-plan-form.php` (no `id`).
2. Confirm the second bottom button reads **Save Plan and View**.
3. Fill the form, click it: success toast appears, then the browser lands on
   `internet-plan-form.php?id=<newId>` showing the saved plan's details.

## Testing Performed

- `php -l pages/items/internet-plan-form.php` — clean.
