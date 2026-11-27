# Project Blueprint Kit

A dependency-free PHP kit that turns a codebase plus a Markdown feature spec
into a self-contained implementation brief you can hand to an AI coding
assistant.

The kit scans the code that is actually on disk. It does not use a database, a
framework, Composer, or the YAML extension.

## What it does

1. **Import the project** — scans pages, AJAX endpoints, helpers, migrations,
   tests, assets, and project conventions into `blueprint/project.json` and
   `blueprint/project.md`.
2. **Add a feature** — creates a structured Markdown spec from a template.
3. **Generate the brief** — combines the project manifest and the spec into
   `blueprint/output/<slug>-ai-prompt.md`.

The brief contains the project snapshot, non-negotiable rules, the relevant
existing files and helpers, the full feature spec, an implementation protocol,
an output contract, and a definition of done.

## Requirements

- PHP 8.1 or newer, CLI only.
- No Composer packages, no database connection, no YAML extension.

## Install the kit

Copy the whole `blueprint/` folder into the root of the project you want to
document. Nothing else is required.

```text
my-project/
├── blueprint/
│   ├── import.php
│   ├── new-feature.php
│   ├── generate.php
│   ├── feature-template.md
│   ├── lib/blueprint.php
│   ├── features/
│   └── output/
├── pages/
├── ajax/
└── ...
```

Then run:

```bash
php blueprint/import.php
```

This creates `blueprint/project.json` and `blueprint/project.md`.

The project name is taken from `blueprint/kit.json` when that file exists:

```json
{
  "project_name": "My Project"
}
```

Otherwise the kit uses the project folder name. The rest of the manifest is
detected from the files on disk, so the same folder can be copied to another
PHP project and re-imported without editing code.

## Workflow

```bash
# 1. Scan or refresh the project
php blueprint/import.php

# 2. Create a feature spec
php blueprint/new-feature.php "Subscriber Bulk SMS"

# 3. Edit blueprint/features/subscriber-bulk-sms.md

# 4. Generate the AI brief
php blueprint/generate.php blueprint/features/subscriber-bulk-sms.md

# 5. Paste blueprint/output/subscriber-bulk-sms-ai-prompt.md into the AI
```

`generate.php` accepts a path, a filename inside `blueprint/features/`, or a
slug:

```bash
php blueprint/generate.php subscriber-bulk-sms
php blueprint/generate.php blueprint/features/subscriber-bulk-sms.md
```

Options:

| Option | Applies to | Meaning |
| --- | --- | --- |
| `--force`, `-f` | `new-feature.php` | Overwrite an existing spec. |
| `--force`, `-f` | `generate.php` | Generate even when required sections are empty. |
| `--refresh`, `-r` | `generate.php` | Rescan the project before generating. |
| `--quiet`, `-q` | `import.php` | Only write the files, no summary. |

Re-run `import.php` whenever the project structure changes. The generated
`project.json` and `project.md` are meant to be kept with the repository; the
files in `output/` are working artifacts.

## Feature spec format

A spec is a Markdown file with one `#` title and these `##` sections:

| Section | What to write |
| --- | --- |
| `Summary` | One paragraph: what the feature does and who uses it. |
| `Problem` | What is missing or painful today. |
| `Scope` | In scope and out of scope. |
| `Modules` | Existing modules the feature touches, as bullets. |
| `Roles and permissions` | Role / permission / access table. |
| `UI` | Entry point, controls, columns, states, mobile behaviour. |
| `Data model` | Existing tables, new tables or columns, indexes, backfill. |
| `Endpoints` | Method, path, purpose, permission, CSRF. |
| `Business rules` | Validation, authorization, calculations, failure handling. |
| `Acceptance criteria` | Observable, testable outcomes as checkboxes. |
| `Tests` | The PHP test file and the cases it must cover. |

Optional sections: `Files` (files to read or change first) and `Open questions`.
The generator refuses to run when a required section is missing, unless
`--force` is passed.

A complete example is in
`blueprint/features/example-subscriber-bulk-sms.md`. It is marked as an example
only and should be replaced with the real feature.

## What the AI brief contains

1. Project snapshot: stack, code size, architecture, entry points.
2. Non-negotiable rules: migrations, destructive database operations,
   bootstrap, auth, CSRF, input, JSON, audit, soft delete, DataTables,
   database portability, tests, naming, UI.
3. Relevant existing code: modules named in the spec, files listed in `Files`,
   tables named in `Data model`, all helpers, and recent test scripts.
4. The full feature specification.
5. Implementation protocol: read first, plan, one new migration, helper →
   endpoint → UI, test, verify, report.
6. Output contract: plan, files, migration, code, test, verification, open
   questions.
7. Definition of done as a checklist.
8. Questions the assistant must ask before coding when the spec is ambiguous.

## Built-in project rules

The brief enforces the rules this kit was built for:

- Migrations are append-only and timestamped. Never edit an existing file.
- No destructive database command without explicit approval.
- Every web entry point requires `bootstrap.php`; pages do not call
  `session_start()` themselves.
- Every page and AJAX endpoint enforces authentication and the narrowest
  permission.
- Every mutating request calls `csrf_require()`.
- Inputs are trimmed and validated server-side; output is escaped.
- Mutations write an audit entry and persist `created_by` / `updated_by`.
- Business records use soft delete.
- Every DataTable starts with a sequential `#` column.
- Database access goes through `helpers/db_helper.php`.
- Every implementation adds and runs a PHP test script.
- Documentation is not created while the documentation hold is active.

If your project does not follow one of these rules, edit
`bp_conventions()` in `blueprint/lib/blueprint.php` before generating a brief.

## How the scan works

- **Modules** come from the first folder under `pages/` and `ajax/`.
- **Pages** record guards, permissions, roles, `$activePage`, `$pageTitle`,
  placeholder status, and bootstrap status.
- **AJAX endpoints** record guards, permissions, roles, CSRF usage, and whether
  they read `$_GET` / `$_POST`.
- **Helpers** record every declared function.
- **Migrations** record every created or altered table.
- **Tests** are listed most-recent-last by filename.
- **Known gaps** flag placeholder pages, AJAX endpoints without a recognizable
  auth guard, POST endpoints without CSRF, pages or AJAX endpoints without
  `bootstrap.php`, an empty `setup.php`, and an empty SQLite translation class.

The scanner is regex-based and intentionally conservative. It recognizes the
guards and helpers by name; if your project uses different names, add them to
`bp_extract_guards()` and `bp_extract_permissions()`.

## Files

```text
blueprint/
├── import.php              Scan the project
├── new-feature.php         Create a spec from the template
├── generate.php            Build the AI brief
├── feature-template.md     Spec skeleton
├── lib/blueprint.php       Scanner, parser, renderers
├── features/               Your feature specs
├── output/                 Generated AI briefs
├── project.json            Generated project manifest
└── project.md              Generated project blueprint
```

## Security

- The scripts are CLI-only and return HTTP 403 if requested through a web
  server.
- `blueprint/.htaccess` denies web access on Apache as a second layer.
- The kit reads source files and writes Markdown/JSON only. It never connects
  to the database and never modifies application code.
- Generated briefs can contain internal file paths and table names. Treat them
  as internal documents.

## Troubleshooting

**"Feature spec is incomplete"** — a required `##` section is empty or its
heading was renamed. Compare the file with `feature-template.md`, or pass
`--force` to generate anyway.

**"Feature spec not found"** — pass the full path, a filename inside
`blueprint/features/`, or the slug.

**The manifest looks stale** — run `php blueprint/import.php`, or pass
`--refresh` to `generate.php`.

**A module is not detected** — the spec's `Modules` bullets must match the
folder name under `pages/` or `ajax/`. Run `import.php` and check the module
table in `project.md`.
