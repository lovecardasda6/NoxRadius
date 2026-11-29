# Change Log — Blueprint Studio Add Feature + AI Command

Timestamp: `2026-11-28_203050`
Change ID: `BLUEPRINT-STUDIO-AI-COMMAND-20261128-203050`
Author/Agent: OpenCode (AI coding assistant)

## What changed

- Replaced the name-only spec prompt with an **Add feature to blueprint** dialog that also captures an optional one-line summary.
- Prefilled the new spec's `## Summary` section from that summary.
- Added a shared `BlueprintService.generate_ai_command()` workflow and `renderer.render_ai_command()` formatter.
- Added an **AI command** tab with **Generate AI command**, **Copy command**, **Open spec**, and **Generate AI brief** buttons.
- Generated commands reference the spec, an existing brief when present, project rule files, key conventions, touched modules, and a fixed reply contract.

## Files created

- `tests/test_blueprint_ai_command_20261128_203050.py`
- `tests/test_blueprint_ai_command_20261128_203050.php`
- `docs/prompts/2026-11-28_203050_blueprint-studio-ai-command.md`
- `docs/prompts/raw/2026-11-28_203050_blueprint-studio-ai-command.md`
- `docs/walkthroughs/2026-11-28_203050_blueprint-studio-ai-command.md`
- `docs/feature/changelog/blueprint-studio/change_log_2026-11-28_203050.md`
- `docs/changes/2026-11-28_203050_blueprint-studio-ai-command.md`
- `docs/history/2026-11-28_203050_blueprint-studio-ai-command.md`
- `docs/technical/2026-11-28_203050_blueprint-studio-usage.md`

## Files modified

- `blueprint_app/gui.py`
- `blueprint_app/renderer.py`
- `blueprint_app/service.py`
- `blueprint_app/specs.py`

## Migrations added

None. `database/migrations/` was not touched.

## Config changes

None.

## Dependencies changed

None.

## API changes

- New internal Python APIs: `BlueprintService.generate_ai_command()`, `renderer.render_ai_command()`, `specs.prefill_summary()`.
- `BlueprintService.create_feature()` gained an optional `summary` argument; backward compatible.

## Security implications

None. This is a local desktop tool. Commands are generated from local spec content and copied to the local clipboard; no network call and no credential handling was added.

## Breaking changes

None.

## Rollback requirements

Restore the four modified Python files from backup and delete only the new timestamped test/documentation files. No database rollback needed. Do not delete any historical spec, brief, or migration file.

## Verification

- Python compile check: passed.
- New Python unittest suite: 10/10 passed.
- Existing Python blueprint suites: 17/17 and 7/7 passed.
- GUI construction, generate command, copy command, and add-feature dialog smoke tests: passed.
- PHP wrapper written but not executed — PHP runtime unavailable in this environment.
