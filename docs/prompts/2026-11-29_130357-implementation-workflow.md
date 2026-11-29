# Interpreted prompt — 2026-11-29_130357

## Request

Add an implementation workflow to the standalone NoxRadius Module Mapper. The
user selects a module or feature in the tree, clicks **Implement**, and receives
a generated AI command that can be fed to an MCP server or AI agent.

## Required workflow

1. Module Mapper — read the selected module, feature, source table, columns and
   linked modules.
2. Implement Module/Feature — identify exact pages, helpers, endpoints,
   templates, tests and docs to change.
3. AI Code — produce code only after the approval gate passes.
4. Brainstorming — list at least two practical options and recommend one.
5. Blueprint and action steps — give ordered steps, file paths, data flow,
   permissions, CSRF, validation, UI changes, tests and docs; state whether a
   NEW timestamped migration is required.
6. Q&A in English and Tagalog — ask clarifying questions in both languages and
   stop for the client's answer.
7. Approval gate in English and Tagalog — present the blueprint and stop until
   explicit approval is given.
8. Implement the approved feature — follow repository safety, security and
   coding guidelines.
9. Test and verify — create and run PHP/Python tests and report exact commands.
10. Update the Module Mapper — write the result back as a change log with
    summary, files, migration, tests and docs for audit.

## Detection requirement

Adding or editing an existing module or feature MUST show a modal asking whether
to generate the AI implementation command. Accepting returns the user to the
same workflow.

## Write-back requirement

All implemented changes MUST reflect back in the module tree. The write-back
MUST add a `Change Log` entry, append audit details to the feature, and mark the
feature `Done`.

## Constraints

- Generated output is a handoff prompt only; the mapper does not execute code.
- Prompt files default to `module_map/ai_prompts/` with append-only timestamped
  filenames.
- Tests MUST use temporary map copies so the live user-edited map is preserved.
- No migration, seeder, schema or database record may be changed by this mapper
  workflow.
