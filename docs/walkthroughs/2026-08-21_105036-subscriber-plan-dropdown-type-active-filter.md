# Walkthrough: Subscriber Profile — Internet Plan Dropdown Filtered by Plan Type and Active Status

**Date:** 2026-08-21

**Scope:** Subscriber profile page (`pages/subscribers/view.php`) — the
Internet Plan dropdown in the **Network / Radius** tab (and the identical
sidebar quick-edit "plan" dropdown, which shares the same `$plans` source).

## Before

The plan list was fetched with:

```php
$plans = db_fetch_all('SELECT id, name FROM internet_plans WHERE deleted_at IS NULL ORDER BY name');
```

Every non-deleted plan was offered regardless of the subscriber's Plan Type
(Postpaid/Prepaid) or the plan's active flag, so a Postpaid subscriber could
be assigned a Prepaid plan (or an inactive one).

## Change

`pages/subscribers/view.php` only — the `$plans` query block was replaced:

1. **Plan Type match.** The subscriber's Plan Type is the `category` of their
   currently assigned plan (`$s['plan_category']`, joined from
   `internet_plans`). When known, the list is filtered to
   `category = :category` — Postpaid subscribers see Postpaid plans, Prepaid
   subscribers see Prepaid plans.
2. **Active only.** Both branches add `is_active = 1`.
3. **No-plan fallback.** If the subscriber has no assigned plan (no type to
   match yet), all active plans are shown so a first plan can still be
   selected.
4. **Current-plan safety net.** The subscriber's currently assigned plan is
   always re-added to the list if the filter would exclude it (e.g. it has
   since been deactivated). Without this, the `<select>` would render with no
   matching option, display "No Plan Assigned", and saving the Network form
   would silently null out `subscribers.plan_id`. The merged list is re-sorted
   by name.

Both consumers of `$plans` benefit automatically:

- `#network_plan_id` select in the Network / Radius tab (line ~825)
- `#qe_plan_id` select in the sidebar quick-edit modal (`data-field="plan"`)

## After

- Postpaid subscriber → only active Postpaid plans (+ current plan).
- Prepaid subscriber → only active Prepaid plans (+ current plan).
- Subscriber without a plan → all active plans.
- An inactive current plan remains selectable so existing assignments are
  never lost on save.

## How to verify

1. Open `pages/subscribers/view.php?id=1`.
2. Network / Radius tab → Internet Plan dropdown: options must match the
   subscriber's Plan Type badge category and exclude inactive plans.
3. Sidebar pencil next to Internet Plan → quick-edit modal shows the same
   filtered set.
4. Regression check: with a subscriber whose current plan is inactive, the
   dropdown must still show that plan as selected (not "No Plan Assigned"),
   and saving the Network form must keep `plan_id` unchanged.

## Testing Performed

- `php -l pages/subscribers/view.php` — clean.
- Live DB probe: both seed plans are inactive (`Fiber 100` Postpaid,
  `DALP-20M-1W` Prepaid); filtered queries return 0 rows for each category,
  and subscriber #1 (Postpaid, plan 3) keeps plan 3 in the dropdown via the
  safety net.
