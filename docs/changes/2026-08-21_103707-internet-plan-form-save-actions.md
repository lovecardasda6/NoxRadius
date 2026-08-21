# Change — Internet Plan Form Save Actions Rework (Create Mode)

- **Timestamp:** 2026-08-21 10:37:07 (UTC+8)
- **Change ID:** NXR-20260821-103707
- **Author/Agent:** ox-alpha (opencode)

## Summary

Reworked the button layout of the Add New Internet Plan page
(`pages/items/internet-plan-form.php`):

1. Removed the bottom **Cancel** button and moved the exit action to the very
   top of the page as **Return to Internet Plan**.
2. In create mode the bottom row now has two submit buttons:
   - **Save and Create New Plan** — saves the plan, then resets all input
     fields (and the Radius attribute tables) for immediate next entry.
   - **Save Plan** — saves the plan, then redirects to the plan's profile
     (`internet-plan-form.php?id=<newId>`).
3. Edit mode keeps a single **Save Changes** button with unchanged behavior.

## Files Created

- `docs/walkthroughs/2026-08-21_103707-internet-plan-form-save-actions.md`
- `docs/changes/2026-08-21_103707-internet-plan-form-save-actions.md`

## Files Modified

- `pages/items/internet-plan-form.php` — top Return button; mode-aware bottom
  button row; Cancel link removed.
- `assets/js/crud.js` — `CRUD.initPlanForm`: action tracking
  (`data-action`), `resetPlanForm()` helper, create-mode success branching
  (reset vs redirect).

## Operations Performed

- Markup edit + JS handler rework.
- `php -l` on the modified PHP page: clean.
- `node --check` on `assets/js/crud.js`: clean.

## Database Changes

- None. No migrations added or required.

## API Changes

- None. `ajax/items/plan_save.php` contract unchanged (already returns
  `id` on create, which the new redirect consumes).

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None functional. The old "Add Internet Plan" single-button flow is replaced;
  clients of this page only are affected. Edit-mode behavior is preserved.

## Security Implications

- None. CSRF token handling unchanged; reset path is client-side only.

## Rollback Requirements

- Revert the two modified files (`pages/items/internet-plan-form.php`,
  `assets/js/crud.js`) to their prior state. No data rollback needed.

## Compatibility Notes

- Works with existing Bootstrap 5.3 markup/icons and jQuery-based crud.js
  conventions; no new libraries introduced.
