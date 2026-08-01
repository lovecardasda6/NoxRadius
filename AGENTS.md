# Project Rules (NoxRadius)

The following repository guideline files are PERMANENT project rules. Read them fully and follow them for ALL work in this repository.

- `project-init/_safety_guidelines.md` — Database safety: migrations are immutable, append-only, timestamped (`YYYYMMDDHHMMSS_action_description`). NEVER edit/delete/rewrite migration files. ALL schema changes require a NEW migration. Destructive DB operations need explicit user approval.
- `project-init/_documentation_guidelines.md` — Documentation is immutable and append-only. Every change requires NEW timestamped docs (walkthrough, change log). NEVER edit/delete/rewrite historical docs.
- `project-init/_appendable_guidelines.md` — Living coding standards (trim inputs, naming, error handling, security, UI, tests, MySQL/SQLite portability, and DataTables conventions).
- `project-init/structure.md` — Repository folder/file structure.

## DataTables Rule

Every DataTable MUST have an incrementing number in the first column showing the row position within the currently displayed dataset (see Section 13 of `_appendable_guidelines.md`).
