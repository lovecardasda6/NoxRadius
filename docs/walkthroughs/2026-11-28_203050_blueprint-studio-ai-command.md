# Blueprint Studio — Add Feature + Copyable AI Command

Timestamp: `2026-11-28_203050`
Change ID: `BLUEPRINT-STUDIO-AI-COMMAND-20261128-203050`

## Summary

Blueprint Studio can now create a new feature spec from a small form (name plus optional one-line summary) and generate a short, copy-paste-ready AI command for the selected feature. The command names the spec, any generated brief, the non-negotiable project rules, the touched modules, and the expected reply format. It is editable in the UI and can be copied to the clipboard with one click.

## Purpose

The previous workflow required a CLI-style name prompt via `simpledialog`, then produced a long AI brief that had to be manually pasted along with instructions. The user asked for a faster path: add a feature to the blueprint and press a button that produces an AI command they can copy and paste directly.

## Scope

Affected application: `blueprint_app` (Python/Tkinter desktop tool).

Affected files:

- `C:\laragon\www\NoxRadius\blueprint_app\gui.py`
- `C:\laragon\www\NoxRadius\blueprint_app\renderer.py`
- `C:\laragon\www\NoxRadius\blueprint_app\service.py`
- `C:\laragon\www\NoxRadius\blueprint_app\specs.py`

Not affected: PHP application code, `pages/`, `ajax/`, `helpers/`, `config/`, cron, templates, `blueprint/project.json`, `blueprint/project.md`, and `database/migrations/`.

## Technical Details

### 1. Add-feature dialog

`AddFeatureDialog` is a modal `tk.Toplevel` with two fields: **Feature name** (required) and **One-line summary** (optional). Enter submits, Escape cancels. The dialog returns `{"name": ..., "summary": ...}`. `BlueprintApp.new_spec()` now uses this dialog instead of `simpledialog.askstring()` and passes `summary=` into `BlueprintService.create_feature()`.

### 2. Summary prefill

`specs.prefill_summary(content, summary)` replaces the placeholder paragraph under `## Summary` in `blueprint/feature-template.md`. It collapses whitespace, leaves the template untouched when the summary is empty, and leaves content untouched if the heading is missing. `BlueprintService.create_feature()` calls it after `specs.create_spec()` so a new spec starts with a real summary line.

### 3. AI command renderer

`renderer.render_ai_command(manifest, feature, spec_path=None, brief_path=None)` returns a compact Markdown command:

- identifies the feature title;
- lists files to read first (spec, brief when one exists, `AGENTS.md`, safety/appendable guidelines);
- copies the key convention rules into the command (migrations, destructive DB, bootstrap, auth, CSRF, input, JSON, audit, soft delete, DataTables, DB portability, tests);
- names the modules parsed from the spec's `## Modules` section;
- states implementation constraints (reuse helpers/AJAX, one new migration only if needed, timestamped PHP test, no destructive DB commands);
- fixes the reply order (plan, files, migration, code, test result, open questions).

The brief path is included only when a brief actually exists, so the command never points to a missing file.

### 4. Service method

`BlueprintService.generate_ai_command(reference, brief_path=None, refresh=False)` loads the manifest, reads/parses the spec, calls the renderer, and returns `{"command", "spec_path", "brief_path", "feature"}`.

### 5. GUI wiring

A fifth notebook tab, **AI command**, was added with:

- `Generate AI command` — saves the current spec silently, finds an existing brief (current one or `blueprint/output/<stem>-ai-prompt.md`), generates the command, and displays it;
- `Copy command` — copies the current text (including any manual edits) to the clipboard;
- `Open spec` — opens the selected `.md` spec;
- `Generate AI brief` — reuses the existing brief workflow for deeper context.

The command is shown in an editable `ScrolledText` so the operator can trim scope before copying.

## Files Modified

Modified:

- `blueprint_app/gui.py` — added `AddFeatureDialog`, `current_command`, `AI command` tab, `_build_command_tab`, `_existing_brief_path`, `generate_ai_command`, `copy_ai_command`, `open_spec`; replaced `new_spec()` dialog; removed unused `simpledialog` import.
- `blueprint_app/renderer.py` — added `COMMAND_RULE_IDS`, `_relative`, `render_ai_command`; made the brief reference conditional.
- `blueprint_app/service.py` — added `summary` support to `create_feature()` and added `generate_ai_command()`.
- `blueprint_app/specs.py` — added `prefill_summary()`.

Created:

- `tests/test_blueprint_ai_command_20261128_203050.py`
- `tests/test_blueprint_ai_command_20261128_203050.php`
- This walkthrough and the companion change/prompt/history/usage records listed in the change log.

## Database Impact

None. No migration was added, no SQL was executed, and no table or row was touched.

## API Impact

No HTTP endpoint or contract changed. New Python-internal APIs:

- `BlueprintService.generate_ai_command(reference, brief_path=None, refresh=False) -> dict`
- `renderer.render_ai_command(manifest, feature, spec_path=None, brief_path=None) -> str`
- `specs.prefill_summary(content, summary) -> str`
- `BlueprintService.create_feature(name, force=False, summary="") -> Path` (new optional argument; existing callers remain valid)

## Infrastructure Impact

None. No dependency added; still Python 3 + Tkinter with third-party packages.

## Risks

- Clipboard content on Windows can be lost when the owning process exits; the GUI calls `update()` after `clipboard_append()` to flush it, matching Tkinter practice.
- The command intentionally omits the brief path when no brief exists; operators who want deeper context should click `Generate AI brief` first.
- Static GUI-wiring assertions in tests can drift if button labels are renamed; this is a small, deliberate trade-off to test Tkinter wiring without a display server.
- No PHP runtime was available in the execution environment, so the PHP regression wrapper was written but not executed here.

## Rollback Considerations

Restore the four `blueprint_app/*.py` files from a prior backup and remove the two new test files plus the new timestamped docs. Do not delete `blueprint/features/*`, `blueprint/output/*`, or any migration file. No database rollback is required.

## Testing Performed

- `python -m compileall -q blueprint_app` — passed.
- `python tests/test_blueprint_ai_command_20261128_203050.py` — 10/10 passed.
- `python tests/test_blueprint_python_app_20261127_075427.py` — 17/17 passed (no regression).
- `python tests/test_blueprint_card_tables_20261127_080116.py` — 7/7 passed (no regression).
- GUI construction smoke test with startup file rewrite suppressed — `BlueprintApp` built successfully and the command widget was present.
- End-to-end GUI flow test: select `billing-reminders.md` → generate command → verify text and clipboard status (3317 characters) — passed.
- Add-feature dialog submit test — passed.
- PHP wrapper test created; PHP binary not present on PATH in this environment, so it was not run.

## Compatibility Notes

All changes are additive. Existing CLI commands, spec files, generated briefs, and the four existing notebook tabs keep working. `create_feature()` remains callable with a single argument.

## Future Considerations

- Add a `python -m blueprint_app ai-command <slug>` CLI command for parity if requested.
- Include a preview of the resolved module files in the command when the spec names modules that do not match `blueprint/project.json`.
- Offer a checkbox to force-generate a brief before building the command.
