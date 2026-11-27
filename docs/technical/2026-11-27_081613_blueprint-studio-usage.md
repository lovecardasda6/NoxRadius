# Blueprint Studio Usage Guide

Timestamp: `2026-11-27_081613`
Change ID: `BLUEPRINT-STUDIO-20261127-081613`

## What this is

NoxRadius Blueprint Studio is an open-source contributor tool. It scans this repository, manages feature specs, and generates an AI-ready implementation brief for new features.

## Requirements

- Python 3.x
- Tkinter for the desktop UI
- No third-party packages
- No database connection

## Launch

From the project root:

```powershell
python -m blueprint_app
```

Or double-click:

```text
blueprint_studio.pyw
```

## Card Tables UI

The first tab is **Card Tables**. Use the top arrows:

```text
‹ Previous   N / 5 — Card title   Next ›
```

Cards:

1. Project snapshot
2. Module map
3. Known gaps
4. Feature specs
5. AI brief

Every table starts with a sequential `#` column.

The left rail lists feature specs. Use its `‹` / `›` buttons to cycle through them.

## Feature workflow

1. Click **New spec**.
2. Enter a feature name.
3. Open the **Feature spec** tab.
4. Fill in every required section.
5. Click **Save spec**.
6. Click **Generate AI brief**.
7. Open or copy the brief from the **AI brief** tab.

Required spec sections:

- Summary
- Problem
- Scope
- Modules
- Roles and permissions
- UI
- Data model
- Endpoints
- Business rules
- Acceptance criteria
- Tests

## CLI

```powershell
python -m blueprint_app scan
python -m blueprint_app list-features
python -m blueprint_app new-feature "My Feature"
python -m blueprint_app show-feature my-feature
python -m blueprint_app generate my-feature
```

Add `--force` to generate from an incomplete spec. Add `--refresh` to rescan the project first.

## Generated files

- `blueprint/project.json` — machine-readable project manifest
- `blueprint/project.md` — human-readable project blueprint
- `blueprint/features/<slug>.md` — feature spec
- `blueprint/output/<slug>-ai-prompt.md` — AI implementation brief

## Safety

- Only this project root is allowed.
- Spec paths are constrained to `blueprint/features/`.
- Web access to the Python app folder is denied by `.htaccess`.
- The app never connects to the database.
- Generated briefs may contain internal paths and table names.

## Open-source contribution tip

Start with a clear spec, generate the brief, and paste it into your AI coding assistant. The brief tells the assistant to follow NoxRadius rules: append-only migrations, auth/CSRF checks, audit columns, soft delete, DataTables numbering, PHP tests, and no docs unless explicitly re-enabled.
