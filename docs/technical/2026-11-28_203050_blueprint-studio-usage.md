# Blueprint Studio Usage Guide — AI Command Edition

Timestamp: `2026-11-28_203050`
Change ID: `BLUEPRINT-STUDIO-AI-COMMAND-20261128-203050`

This record supersedes the workflow guidance in `2026-11-27_081613_blueprint-studio-usage.md` for the add-feature and AI-command flow. The earlier guide is preserved unchanged.

## Launch

```powershell
python -m blueprint_app
```

Or double-click `blueprint_studio.pyw`.

## Add a feature to the blueprint

1. Click **New spec** in the left rail.
2. Enter the feature name (required) and a one-line summary (optional).
3. Press **Add feature** or Enter. The summary is written into the spec's `## Summary` section.
4. Fill in the remaining required sections in the **Feature spec** tab and click **Save spec**.

## Generate and copy an AI command

1. Select the feature in the left rail.
2. Open the **AI command** tab.
3. Optional: click **Generate AI brief** if you want the command to reference a detailed brief.
4. Click **Generate AI command**.
5. Review or edit the text in the box.
6. Click **Copy command** and paste it into your AI assistant.

The generated command already includes the spec path, the project rule files, the key non-negotiable rules, the touched modules, and the expected reply order.

## Button reference — AI command tab

| Button | Action |
| --- | --- |
| Generate AI command | Saves the spec, finds an existing brief, renders the command |
| Copy command | Copies the visible text (including edits) to the clipboard |
| Open spec | Opens the selected `blueprint/features/<slug>.md` |
| Generate AI brief | Runs the existing AI brief workflow for deeper context |

## Card tables

The first tab still contains five cards (project snapshot, module map, known gaps, feature specs, AI brief), each with a sequential `#` first column.

## Tests

```powershell
python tests/test_blueprint_ai_command_20261128_203050.py
php tests/test_blueprint_ai_command_20261128_203050.php
```
