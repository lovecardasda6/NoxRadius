# Walkthrough: Internet Plan Form — Save Actions Rework (Create Mode)

**Date:** 2026-08-21

**Scope:** Add New Internet Plan page (`pages/items/internet-plan-form.php`) and
its submit handler (`CRUD.initPlanForm` in `assets/js/crud.js`). Edit mode is
unchanged.

## Before

- The bottom button row had a **Cancel** link (back to
  `index.php?tab=internet-plan`) plus a single **Add Internet Plan** submit.
- Saving a new plan kept the user on the form with values still filled in; the
  hidden `id` was silently set to the new plan id, turning the page into edit
  mode without any navigation or reset.
- There was no back/return affordance at the top of the page.

## Change

1. **Page markup (`pages/items/internet-plan-form.php`)**
   - Added a **Return to Internet Plan** button (`btn btn-sm
     btn-outline-secondary`, `bi-arrow-left` icon) at the very top of the page
     content, above the page title. It links to `index.php?tab=internet-plan`.
   - Removed the bottom **Cancel** link entirely.
   - Bottom row is now mode-aware:
     - **Edit mode:** single **Save Changes** primary button (unchanged
       behavior), now with a `bi-check-lg` icon.
     - **Create mode:** two submit buttons —
       - **Save and Create New Plan** (`btn-outline-primary`,
         `#planSaveNewBtn`, `data-action="save_new"`, `bi-plus-circle` icon)
       - **Save Plan** (`btn-primary`, `#planSaveBtn`,
         `data-action="save_profile"`, `bi-save` icon)

2. **Submit handler (`assets/js/crud.js` → `CRUD.initPlanForm`)**
   - A delegated click listener on `#planForm button[type='submit']` records
     the clicked action (`data-action`) into `planFormAction`
     (default `save_profile`).
   - `isNew` is captured at submit time from the hidden `#planId` field.
   - On create success:
     - `save_new` → success toast, then `resetPlanForm()`: native
       `form.reset()` back to server-rendered defaults, clears `#planId`,
       forces Category = Postpaid (triggering `change` so the Duration field
       visibility re-syncs), Active = 1, empties Duration, rebuilds the Radius
       Check / Reply attribute tables with one blank row each (reusing the
       existing `checkRowHtml()` / `replyRowHtml()` helpers), and focuses
       **Plan Name** for the next entry.
     - `save_profile` → success toast, then redirect to
       `internet-plan-form.php?id=<newId>` after 700 ms. This is the plan's
       profile view (the app has no dedicated plan profile page; the id-loaded
       form shows all persisted details).
     - Fallback: if the response has no `id`, the legacy "stay on page, set id"
       path applies.
   - Edit-mode saves keep the previous behavior exactly (toast + stay).

## After

- Create mode offers **Save and Create New Plan** (save + blank form for the
  next plan) and **Save Plan** (save + open the saved plan's profile).
- **Return to Internet Plan** sits at the very top of the page on both modes.
- Edit mode is visually unchanged apart from the icon on Save Changes.

## How to verify

1. Open `pages/items/internet-plan-form.php` (no `id`): confirm the top-left
   **Return to Internet Plan** button and the two bottom save buttons; no
   Cancel button.
2. Fill the form, click **Save and Create New Plan**: toast appears, all
   fields clear, attribute tables reset to one empty row, focus returns to
   Plan Name; URL stays without `id`; the plan exists in the list.
3. Fill the form again, click **Save Plan**: toast appears, then the browser
   navigates to `internet-plan-form.php?id=<newId>` showing the saved data in
   edit mode.
4. Open an existing plan (`?id=...`): only **Save Changes** renders; saving
   stays on the page as before.
