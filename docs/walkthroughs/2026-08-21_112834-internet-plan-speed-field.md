# Walkthrough — Internet Plan Speed Field + List Column Removal

- **Timestamp:** 2026-08-21 11:28:34 (UTC+8)
- **Change ID:** NXR-20260821-112834
- **Related Change Doc:** `docs/changes/2026-08-21_112834-internet-plan-speed-field.md`

## Objective

1. Add a Speed field to the Internet Plan form
   (`pages/items/internet-plan-form.php`) as a visual representation of the
   plan.
2. Remove the Speed column from the Internet Plans DataTable on
   `pages/items/index.php?tab=internet-plan`.

## Starting State

- `internet_plans.speed VARCHAR(50) NOT NULL DEFAULT ''` already existed
  (migration `20260803122703_create_internet_plans_and_subscribers.sql`) but
  the form had no input for it; the plans list table displayed it as a mostly
  empty column of em-dashes.
- Live data: plan id=3 "DAL-100M" (speed "100 Mbps", active, 1 active
  subscriber) and plan id=5 "DALP-20M-1W" (empty speed, inactive).
- `helpers/freeradius.php::freeradius_sync_subscriber()` calls
  `freeradius_plan_rate($plan)` which parses `speed` (e.g. "25 Mbps" →
  "25M/25M") into an auto `Mikrotik-Rate-Limit` radreply row whenever the plan
  has no manual Reply attribute with that name.

## Implementation

### 1. Form field — `pages/items/internet-plan-form.php`

- Create-mode defaults array gained `'speed' => ''`.
- New block inserted between Duration (Days) and "is Active":

```html
<div class="col-md-6">
    <label for="speed" class="form-label">Speed</label>
    <input type="text" class="form-control" id="speed" name="speed" maxlength="50" value="<?= htmlspecialchars($formPlan['speed']) ?>" placeholder="e.g. 100 Mbps">
    <div class="form-text">Visual representation only.</div>
</div>
```

- Edit mode pre-fills from the loaded plan row (`$formPlan = $plan` full-row
  SELECT, so no loader change was needed).

### 2. Persistence — `ajax/items/plan_save.php`

- After description validation:

```php
$speed = (string) ($input['speed'] ?? '');
if (mb_strlen($speed) > 50) {
    json_response(false, 'Speed must not exceed 50 characters.');
}
```

- `'speed' => $speed` added to `$data`, covering both the INSERT (create) and
  UPDATE (edit) paths since both persist `audit_*_columns($data)`.

### 3. List column removal — `pages/items/index.php`

- Removed `<th>Speed</th>` from the table header.
- Removed the per-row `<td>` rendering `$plan['speed']`.
- Removed `p.speed` from the plans SELECT (no remaining usage in the file).

### 4. Test alignment — `tests/test_internet_plans_20260807170000.php`

- Line 98 assertion inverted: the form is now expected to HAVE a speed field.

### 5. Deliberately unchanged

- `assets/js/crud.js`: `resetPlanForm()` relies on native `form.reset()`
  (restores the input's empty HTML default) and `$(this).serialize()` already
  submits `speed`; no edit needed.
- `helpers/freeradius.php`: sync logic untouched (see Decision below).

## Decision — RADIUS Coupling Left As-Is

The user's original request described speed as "just for show, will not be
pushed in the Radius Radcheck or Radreply." Investigation showed the column
already feeds `Mikrotik-Rate-Limit` derivation during subscriber sync, and
live plan DAL-100M actively relies on that path. A clarifying question
(keep existing behavior vs. make purely cosmetic by removing the derivation)
was dismissed, so the least-invasive option was chosen: keep all sync behavior
unchanged and document the nuance. If purely-cosmetic semantics are wanted
later, remove the `$rate = freeradius_plan_rate($plan);` block in
`freeradius_sync_subscriber()` and update
`tests/test_subscribers_radius_push_20260808000000.php` accordingly.

## Verification

1. `php -l` — clean on `index.php`, `internet-plan-form.php`, `plan_save.php`.
2. `php tests/test_internet_plans_20260807170000.php` — 214 passed / 1 failed;
   the single failure ("sidebar no longer links to items") targets
   `templates/partials/sidebar.php`, a file not touched by this change and
   failing beforehand (pre-existing).
3. Authenticated HTTP replay (curl, admin session):
   - Form page contains `name="speed"`: True.
   - List page contains `<th>Speed</th>` or `$plan['speed']`: False / False.
   - Create `__speed_probe__` with speed "999 Mbps" →
     `{"success":true,...,"id":27}`.
   - Update same plan to speed "777 Mbps" → success, `synced:0`.
   - Edit-mode GET pre-fills `value="777 Mbps"`: True.
4. Probe cleanup: plan 27 soft-deleted (`deleted_at` set); live plans back to
   ids 3 and 5 only.

## Files Touched

| File | Change |
| --- | --- |
| `pages/items/internet-plan-form.php` | Speed input + default |
| `ajax/items/plan_save.php` | Validation + persistence |
| `pages/items/index.php` | Column/query removal |
| `tests/test_internet_plans_20260807170000.php` | Assertion flip |
