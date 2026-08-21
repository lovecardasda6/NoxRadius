# Change — Internet Plan Form "Save Plan" Renamed to "Save Plan and View"

- **Timestamp:** 2026-08-21 10:54:18 (UTC+8)
- **Change ID:** NXR-20260821-105418
- **Author/Agent:** ox-alpha (opencode)

## Summary

Label-only rename of the create-mode primary submit button on
`pages/items/internet-plan-form.php`: **Save Plan** → **Save Plan and View**.
Behavior is unchanged — the button saves the internet plan and redirects to
the plan's information page (`internet-plan-form.php?id=<newId>`).

## Files Created

- `docs/walkthroughs/2026-08-21_105418-internet-plan-save-plan-and-view-rename.md`
- `docs/changes/2026-08-21_105418-internet-plan-save-plan-and-view-rename.md`

## Files Modified

- `pages/items/internet-plan-form.php` — button label text only.

## Operations Performed

- Single-line label edit; `php -l` clean.

## Database Changes

- None.

## API Changes

- None.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None.

## Security Implications

- None.

## Rollback Requirements

- Revert the label text in `pages/items/internet-plan-form.php`. No data
  rollback needed.

## Compatibility Notes

- None of note; markup, handlers, and endpoints untouched.
