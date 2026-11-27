# billing reminders

> Spec slug: `billing-reminders` · Created: 2026-11-27
>
> Fill in every section below. Keep the `##` headings exactly as they are —
> `blueprint/generate.php` matches them by name and refuses to generate a brief
> when a required section is empty. Delete these notes when you are done.

## Summary

One short paragraph: what this feature does, who uses it, and what changes for
them. No implementation details.

## Problem

What is missing, broken, or manual today? Why is the feature needed now? If
there is a workaround, say why it is not good enough.

## Scope

In scope:
- <what this change will do>

Out of scope:
- <what this change will deliberately not do>

## Modules

List the existing modules this feature touches. Use the module names from
`blueprint/project.md` (the folder names under `pages/` and `ajax/`).

- `<module>`
- `<module>`

## Roles and permissions

Name the permission strings the feature will check. Prefer reusing an existing
permission from `helpers/permissions.php`; add a new one only when necessary.

| Role | Permission | Access |
| --- | --- | --- |
| admin | `*` | full |
| staff | `<module>.view` | view |
| staff | `<module>.manage` | create / edit / send |
| viewer | `<module>.view` | read only |

## UI

- Entry point: `pages/<module>/<page>.php`
- New buttons / modal / page: <describe>
- DataTable columns (the first column must be a sequential `#`): <list>
- Empty state and error state: <describe>
- Mobile behaviour: <describe>

## Data model

Existing tables used:
- `<table>` — <how it is used>

New tables or columns (one new migration, never edit an old one):
- `<table>` — <columns, indexes, why>

State clearly whether existing data needs a backfill.

## Endpoints

| Method | Path | Purpose | Permission | CSRF |
| --- | --- | --- | --- | --- |
| POST | `ajax/<module>/<action>.php` | <purpose> | `<permission>` | yes |
| GET | `ajax/<module>/<list>.php` | <purpose> | `<permission>` | no |

Every mutating endpoint must call `csrf_require()` and return JSON through
`json_response()`.

## Business rules

- <validation rule>
- <authorization rule>
- <calculation or state transition>
- <what happens on partial failure>
- <audit / soft-delete requirement>

## Acceptance criteria

- [ ] <observable outcome the user can verify>
- [ ] <validation rejects bad input with a clear message>
- [ ] <unauthorized users get JSON 401/403>
- [ ] <missing or invalid CSRF token gets HTTP 419>
- [ ] <data is persisted correctly, including audit columns>
- [ ] <every DataTable starts with a sequential `#` column>
- [ ] <existing tests still pass>

## Tests

- `tests/test_<feature>_<YYYYMMDD_HHMMSS>.php`
  - <happy path case>
  - <validation case>
  - <authorization case>
  - <data integrity case>
  - <UI markup / DataTable case>

## Files

Optional but recommended: list the files the implementation will create or
modify so the AI reads the right code first.

- `pages/<module>/<page>.php`
- `ajax/<module>/<action>.php`
- `helpers/<helper>.php`
- `database/migrations/YYYYMMDDHHMMSS_<action>_<description>.sql`
- `tests/test_<feature>_<YYYYMMDD_HHMMSS>.php`

## Open questions

Anything genuinely ambiguous. The AI brief tells the assistant to ask instead
of guessing.

- <question>
