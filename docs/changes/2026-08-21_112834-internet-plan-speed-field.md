# Change — Internet Plan Speed Field (Form) + Speed Column Removed From Plans List

- **Timestamp:** 2026-08-21 11:28:34 (UTC+8)
- **Change ID:** NXR-20260821-112834
- **Author/Agent:** ox-alpha (opencode)

## Summary

Adds a Speed input to the Internet Plan form (`internet-plan-form.php`) as a
visual representation of the plan, persisted to the existing
`internet_plans.speed VARCHAR(50)` column, and removes the Speed column from
the Internet Plans DataTable on `pages/items/index.php?tab=internet-plan` per
user request. No RADIUS sync logic was altered.

## Files Created

- `docs/walkthroughs/2026-08-21_112834-internet-plan-speed-field.md`
- `docs/changes/2026-08-21_112834-internet-plan-speed-field.md`

## Files Modified

- `pages/items/internet-plan-form.php` — added `'speed' => ''` to the create-mode
  `$formPlan` defaults; new optional Speed text input (`name="speed"`,
  `maxlength="50"`, placeholder "e.g. 100 Mbps", help text "Visual representation
  only.") placed beside "is Active"; value pre-fills from `$formPlan['speed']`
  in edit mode.
- `ajax/items/plan_save.php` — validates `speed` (max 50 chars, friendly
  message) and includes `'speed' => $speed` in the persisted `$data` used by
  both INSERT and UPDATE paths.
- `pages/items/index.php` — removed `<th>Speed</th>`, the per-row speed `<td>`,
  and `p.speed` from the plans SELECT query.
- `tests/test_internet_plans_20260807170000.php` — assertion flipped from
  "plan form has no speed field" to "plan form has speed field" (presence).

## Operations Performed

- Verified no JS changes required: `resetPlanForm()` uses native
  `form.reset()` and submit serializes all inputs.
- Risk probe before implementation: live plan id=3 "DAL-100M" already stores
  speed "100 Mbps" with 1 active subscriber; `freeradius_plan_rate()`
  (helpers/freeradius.php) derives Mikrotik-Rate-Limit from this column during
  subscriber sync. Per user decision (clarifying question dismissed), backend
  sync behavior was left untouched.
- Verification: `php -l` clean on all three modified PHP files; test suite
  `tests/test_internet_plans_20260807170000.php` 214 passed / 1 failed
  ("sidebar no longer links to items" — pre-existing failure in an untouched
  file, unrelated); authenticated HTTP replay: create with speed "999 Mbps"
  succeeded (id=27), update to "777 Mbps" succeeded, edit mode pre-filled
  correctly, list page confirmed free of the Speed column; probe row 27
  soft-deleted afterwards, DB restored to plans 3 and 5.

## Database Changes

- None. The `speed` column already exists on `internet_plans`
  (migration `20260803122703_create_internet_plans_and_subscribers.sql`);
  no new migration required.

## API Changes

- `POST ajax/items/plan_save.php` now accepts an optional `speed` field
  (string, max 50 chars). Response contract unchanged.

## Config Changes

- None.

## Dependencies Changed

- None.

## Breaking Changes

- None for the API. UI-only removal of the list column; consumers of
  `internet_plans.speed` elsewhere (subscriber view, SOA PDF, payments,
  ONU authorize dropdown) are untouched.

## Security Implications

- Input length-capped (50), escaped via `htmlspecialchars` on output;
  parameterized queries throughout. No new exposure.

## Rollback Requirements

- Revert the four modified files. Soft-deleted probe row (id=27) can be
  hard-deleted if desired; no schema rollback needed.

## Compatibility Notes

- MySQL/SQLite portable: plain varchar write/read only.
- Known nuance (documented, unchanged): because `freeradius_plan_rate()`
  still parses `internet_plans.speed`, a non-empty speed combined with
  subscriber sync continues to auto-push `Mikrotik-Rate-Limit` into
  `radreply` when the plan has no manual Reply attribute overriding it.
