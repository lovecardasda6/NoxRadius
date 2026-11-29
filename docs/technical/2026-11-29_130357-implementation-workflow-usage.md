# Usage guide — 2026-11-29_130357 — Module Mapper implementation workflow

## What changed

The Module Mapper can now turn a selected module or feature into an AI-ready
implementation command. It can also record the completed result back into the
module tree as an auditable change log.

## In the app

1. Launch the mapper:

   ```powershell
   python -m module_map_app
   ```

2. Select a module in the tree, then click **Implement**.
   - If the module has several features, choose the target in the dialog.
   - If you added or edited a module/feature, a detection modal appears after
     saving. Choose **Yes** to generate the command immediately.

3. In the **AI Implementation Command** window:
   - **Copy Command** copies the complete prompt for an MCP server or AI agent.
   - **Save to Default** writes to `module_map/ai_prompts/` with a timestamped,
     append-only filename.
   - **Save Command** opens a save dialog, pre-filled with the default folder and
     timestamped filename.
   - **Mark In Progress** sets the selected feature status to `In Progress`.

4. Feed the entire prompt to the AI agent. The prompt requires:
   - brainstorming with multiple options;
   - a concrete blueprint and ordered actions;
   - clarifying Q&A in English and Tagalog;
   - explicit approval in English and Tagalog;
   - implementation only after approval;
   - PHP/Python tests with reported commands and results;
   - mapper write-back and documentation.

5. After implementation, click **Record Result** and supply the summary, files,
   migration note, tests and documentation. The feature becomes `Done` and a new
   `Change Log` entry appears under the module.

## From the command line

Generate a command without opening the GUI:

```powershell
python -m module_map_app implement --entry <entry_id>
python -m module_map_app implement --entry <entry_id> --output command.md
```

Record a completed implementation:

```powershell
python -m module_map_app implement-complete --entry <entry_id> --summary "What was implemented" --files "path/to/file.php, tests/test_example.php" --migration "none" --tests "commands that were run" --docs "timestamped docs created"
```

Use `--node <node_id>` instead of `--entry <entry_id>` when implementing the
module itself.

## Audit behavior

- The original feature requirement is preserved.
- An `IMPLEMENTATION RESULT` block is appended with timestamp, summary, files,
  migration, tests, docs and audit note.
- A new `Change Log` entry is added with author `AI Agent`.
- The Markdown report shows the status and change log in the module tree.

## Safety notes

- The generated prompt is a handoff only; the mapper does not run generated
  code.
- The prompt requires permission checks, CSRF, trimmed inputs, escaped output
  and a sequential `#` column on every DataTable.
- A new migration is required only if the approved blueprint changes schema.
  Existing migrations are immutable.

## Tests

```powershell
python -m unittest discover -s tests -p "test_*.py"
python -m module_map_app validate
```

`tests/test_implementation_workflow_20261129_130357.php` is provided for
environments with PHP installed.
