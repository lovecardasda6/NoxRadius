# Subscriber Bulk SMS

> EXAMPLE ONLY. This spec exists to demonstrate the blueprint workflow. It is
> not an approved feature request. Replace it with the real feature before
> using the generated brief for implementation.

## Summary

Add a Bulk SMS action to the Subscribers module so staff can send one templated
SMS to a filtered set of subscribers, preview the exact recipient list before
sending, and review a per-recipient delivery result afterwards.

## Problem

SMS can currently be sent one recipient at a time from the SMS Gateway page, and
the LOS page can notify a whole zone. There is no way to target subscribers by
branch, plan, or status, no preview of who will receive the message, and no
campaign history. Staff therefore send messages manually and cannot prove who
was notified.

## Scope

In scope:
- Filter subscribers by branch, plan, status, and a name/account search term.
- Compose from an active SMS template or free text, capped at 160 characters.
- Preview the normalized, de-duplicated recipient list before sending.
- Send in batches and store one result row per recipient.
- Show recent campaign history on the Subscribers page.

Out of scope:
- Scheduled or recurring campaigns.
- Delivery webhooks and automatic retries.
- Subscriber opt-out management.
- Attachments, MMS, or email fallback.

## Modules

- `subscribers`
- `sms-gateway`

## Roles and permissions

| Role | Permission | Access |
| --- | --- | --- |
| admin | `*` | full |
| staff | `sms_gateway.view` | view campaign history |
| staff | `sms_gateway.manage` | preview and send |
| viewer | `subscribers.view` | view campaign history only |

## UI

- Entry point: `pages/subscribers/index.php` — add a `Bulk SMS` button next to
  the existing page actions.
- Modal `#bulkSmsModal` with branch, plan, and status selects, a template
  select, a message textarea, a live character counter, a `Preview recipients`
  button, a preview table, and a `Send SMS` button.
- Preview table columns: `#`, Account ID, Subscriber, Phone, Branch.
- Campaign history card below the subscriber table with columns: `#`, Campaign,
  Message, Recipients, Sent, Failed, Status, Sent at, Sent by.
- Every DataTable starts with a sequential `#` column numbered within the
  currently displayed rows.
- On mobile the modal becomes full width and the preview table scrolls
  horizontally. Show a clear empty state when no subscriber matches the filter.
- Sending shows a spinner, disables the send button, and reports the final
  sent/failed counts.

## Data model

Existing tables:
- `subscribers` — recipient source (`id`, `first_name`, `last_name`, `phone`,
  `branch_id`, `plan_id`, `status`, `deleted_at`).
- `sms_templates` — reusable message bodies (`template_name`, `body`,
  `is_active`).
- `sms_gateway_config` — active gateway credentials used by
  `sms_gateway_send()`.
- `sms_logs` — one row per delivered or failed message.
- `sms_blasts` — existing LOS zone blasts; keep this feature separate.

New tables (one new migration):
- `sms_campaigns` — `id`, `name`, `message`, `template_id`, `filter_json`,
  `recipient_count`, `sent_count`, `failed_count`, `status`
  (`queued`, `sending`, `sent`, `partial`, `failed`), `started_at`,
  `finished_at`, plus audit and soft-delete columns.
- `sms_campaign_recipients` — `id`, `campaign_id`, `subscriber_id`, `phone`,
  `status` (`pending`, `sent`, `failed`), `error_message`, `sent_at`, plus
  audit columns.

Indexes: `sms_campaign_recipients (campaign_id, status)` and a unique key on
`(campaign_id, phone)` to prevent duplicate sends inside one campaign.

No backfill is needed; both tables start empty.

## Endpoints

| Method | Path | Purpose | Permission | CSRF |
| --- | --- | --- | --- | --- |
| POST | `ajax/subscribers/bulk_sms_preview.php` | Validate filters and return the normalized recipient list | `sms_gateway.manage` | yes |
| POST | `ajax/subscribers/bulk_sms_send.php` | Create the campaign and send in batches | `sms_gateway.manage` | yes |
| GET | `ajax/subscribers/bulk_sms_campaigns.php` | List the latest 50 campaigns for the history table | `sms_gateway.view` | no |

All three endpoints return JSON through `json_response()` and use
`db_helper.php`; no endpoint may echo HTML.

## Business rules

- Trim every input with `trim_inputs()`; the message is required and must be
  1–160 characters after trimming.
- A subscriber is eligible only when `deleted_at IS NULL`, `status = 'active'`,
  and `phone` normalizes to a non-empty value with `sms_normalize_phone()`.
- De-duplicate recipients by normalized phone number.
- Reject a send when the active gateway config is missing or inactive.
- Cap one campaign at 500 recipients and reject larger sets with a clear
  message.
- Create the campaign and all recipient rows in one transaction, then send in
  batches of 50 so a timeout does not lose the campaign.
- Each send calls `sms_gateway_send()`, updates the recipient row, and writes
  an `sms_logs` row.
- Derive the campaign status from the sent/failed counts after the last batch.
- Write one `audit_log()` entry when the campaign is created and one when it
  finishes.
- Store `created_by` / `updated_by` with `audit_add_columns()` and
  `audit_update_columns()`.
- Escape every rendered value with `htmlspecialchars()`.

## Acceptance criteria

- [ ] Staff with `sms_gateway.manage` can open the Bulk SMS modal from the
  subscribers page.
- [ ] Preview returns the exact de-duplicated list that will be sent.
- [ ] Subscribers without a valid phone, or who are inactive or deleted, are
  excluded.
- [ ] Sending creates one `sms_campaigns` row and one
  `sms_campaign_recipients` row per recipient.
- [ ] Each recipient ends as `sent` or `failed`, with an error message when it
  failed.
- [ ] Campaign counts and status match the recipient rows.
- [ ] Users without `sms_gateway.manage` receive JSON 403 from both POST
  endpoints.
- [ ] Requests without a valid CSRF token receive HTTP 419.
- [ ] Campaign history shows a sequential `#` column and only the latest 50
  campaigns.
- [ ] No existing migration file is modified.

## Tests

- `tests/test_subscriber_bulk_sms_<YYYYMMDD_HHMMSS>.php`
  - Migration exists and both new tables exist.
  - The recipient filter excludes deleted, inactive, and phone-less
    subscribers.
  - Phone normalization and de-duplication work.
  - Message length validation rejects empty and 161-character messages and
    accepts 160.
  - Both POST endpoints contain permission and CSRF guards.
  - Campaign and recipient rows are created and the counts are consistent.
  - The campaign history markup includes the sequential `#` column.

## Files

- `pages/subscribers/index.php`
- `ajax/subscribers/bulk_sms_preview.php`
- `ajax/subscribers/bulk_sms_send.php`
- `ajax/subscribers/bulk_sms_campaigns.php`
- `helpers/sms_campaigns.php`
- `helpers/sms_gateway.php`
- `database/migrations/YYYYMMDDHHMMSS_create_sms_campaigns_tables.sql`
- `tests/test_subscriber_bulk_sms_<YYYYMMDD_HHMMSS>.php`

## Open questions

- Should staff be limited to subscribers in their own branch, or may they
  target any branch?
- Is 500 recipients per campaign acceptable, or should it be configurable?
