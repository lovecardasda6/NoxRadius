# Prompt Record — Blueprint Studio Add Feature + AI Command

Timestamp: `2026-11-28_203050`

## User request

The user asked for a feature where they can add a new feature to the blueprint and click a **Generate AI command** button, then copy and paste the result for an AI to follow.

## Clarification

Question: Where should the "Add feature + Generate AI command" workflow live?
Options: HTML blueprint / Blueprint Studio GUI / Both interfaces.
Answer: **Blueprint Studio GUI**.

## Assistant actions

1. Read the repository guidelines (`AGENTS.md`, safety, documentation, appendable, structure).
2. Inspected the Blueprint Studio Python application and its tests/guides.
3. Implemented:
   - `AddFeatureDialog` for name + optional summary,
   - `specs.prefill_summary()`,
   - `renderer.render_ai_command()`,
   - `BlueprintService.generate_ai_command()`,
   - a new **AI command** notebook tab with generate/copy/open controls.
4. Added Python and PHP regression tests and the append-only documentation set.
5. Verified compile, 34 Python tests, and GUI smoke/flow tests.

## Outcome

The GUI can now create a feature spec and produce a copyable AI command. No PHP code, config, database, or migration was changed.

## Raw prompt

See `docs/prompts/raw/2026-11-28_203050_blueprint-studio-ai-command.md`.
