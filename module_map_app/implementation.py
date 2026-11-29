"""AI implementation handoff helpers for the NoxRadius Module Mapper.

This module generates a single prompt that can be pasted into an AI agent or
fed to an MCP server.  It never runs generated code or touches the database.
"""

from __future__ import annotations

import re
from datetime import datetime
from pathlib import Path

from .model import ENTRY_STATUSES, Store

PROJECT_ROOT = Path(__file__).resolve().parent.parent
DEFAULT_PROMPT_DIR = PROJECT_ROOT / "module_map" / "ai_prompts"

WORKFLOW_TEXT = """MANDATORY WORKFLOW — follow this order exactly:

1. MODULE MAPPER
   Read the selected module, feature details, source table, columns and linked
   modules from the context below. Treat the mapper as planning data only.

2. IMPLEMENT MODULE/FEATURE
   Identify the exact PHP pages, helpers, endpoints, templates, tests and docs
   that must change. State any assumptions before continuing.

3. AI CODE
   Produce the implementation plan and code only after the approval gate below
   has passed. Keep code minimal, consistent with existing project patterns and
   covered by tests.

4. BRAINSTORMING
   List at least two practical implementation options. Compare them by safety,
   migration impact, maintainability and effort. Recommend one option and say
   why.

5. BLUEPRINT AND ACTION STEPS
   Write a concrete blueprint with ordered steps and actions. Include exact
   file paths, data flow, permission checks, CSRF rules, validation, UI changes,
   tests and documentation. Explicitly say whether a NEW timestamped migration
   is required. Never edit or rewrite an existing migration.

6. Q&A — ENGLISH AND TAGALOG
   Ask the client the clarifying questions in BOTH languages in one message,
   then STOP and wait for the answer:

   English:
   "Before I write code, please confirm: What exact outcome do you expect?
   Which roles may view or manage this feature? What should happen on invalid
   input? May I add a new migration or index if the blueprint requires one?
   Which tests should prove success?"

   Tagalog:
   "Bago ako magsulat ng code, paki-confirm: Ano ang eksaktong resulta na
   inaasahan mo? Sino ang may pahintulot na makita o pamahalaan ang feature
   na ito? Ano ang mangyayari kung mali ang input? Maaari ba akong magdagdag
   ng bagong migration o index kung kailangan ito ng blueprint? Anong mga test
   ang magpapatunay na gumana ito?"

7. APPROVAL GATE — ENGLISH AND TAGALOG
   Present the final blueprint and ask for explicit approval in BOTH languages,
   then STOP until the client says yes:

   English: "I have completed the blueprint. Do you approve this plan?"
   Tagalog: "Tapos ko na ang blueprint. Aprubado mo ba ang planong ito?"

8. IMPLEMENT THE APPROVED FEATURE
   Follow `project-init/_appendable_guidelines.md`, `_safety_guidelines.md` and
   `_documentation_guidelines.md`. Use auth_require_permission(), CSRF on
   mutating endpoints, trimmed inputs, htmlspecialchars() on output, and a
   sequential # first column on every DataTable. Keep MySQL/SQLite portability.
   Create a NEW timestamped migration only if schema/index changes are needed.

9. TEST AND VERIFY
   Create and run the required PHP test and any relevant Python tests. Report
   exact commands and results. Do not claim success if tests were not run.

10. UPDATE THE MODULE MAPPER AND AUDIT TRAIL
    After implementation, write the result back to the module map as a change
    log and mark the feature Done. Use the GUI "Record Result" button or run
    the callback command included below. The command adds a timestamped change
    log entry with summary, files, migration, tests and documentation, so the
    work is auditable in the module tree and Markdown report.
"""


def slugify(text: str) -> str:
    """Return a short filesystem-safe slug."""

    value = re.sub(r"[^a-z0-9]+", "-", str(text).lower()).strip("-")
    return value[:60].strip("-") or "feature"


def _entry_title(entry: dict) -> str:
    return str(entry.get("title") or entry.get("id") or "Unnamed entry")


def build_callback(store: Store, node_id: str, entry_id: str | None) -> str:
    """Return the CLI command used to write implementation results back."""

    target_flag = f'--entry "{entry_id}"' if entry_id else f'--node "{node_id}"'
    return (
        f'python -m module_map_app implement-complete '
        f'--data "{store.path}" {target_flag} '
        f'--summary "What was implemented" '
        f'--files "path/to/file.php, tests/test_example.php" '
        f'--migration "none or NEW timestamped migration" '
        f'--tests "commands that were run" '
        f'--docs "timestamped docs created"'
    )


def build_prompt(store: Store, node_id: str | None = None,
                 entry_id: str | None = None) -> str:
    """Build the AI handoff prompt for a module or one of its entries."""

    entry = None
    if entry_id:
        entry = next((item for item in store.data["entries"]
                      if item.get("id") == entry_id), None)
        if entry is None:
            raise ValueError(f"Feature entry not found: {entry_id}")
        node_id = entry.get("node_id")

    node = store.by_id(str(node_id)) if node_id else None
    if node is None:
        raise ValueError("Select a module in the Module Mapper first.")

    linked = store.by_id(str(entry.get("linked_node_id"))) if entry and entry.get("linked_node_id") else None
    links = store.links_for(node["id"])
    lines = [
        "# AI Implementation Command",
        "",
        "Feed this entire prompt to your MCP server or AI agent as one request.",
        "This is a handoff command, not permission to skip the approval gate.",
        "",
        "## Selected module",
        "",
        f"- ID: `{node['id']}`",
        f"- Name: {node.get('name', '')}",
        f"- Kind: {node.get('kind', '')}",
        f"- File / path: `{node.get('path', '')}`",
        f"- Full path: {store.path_of(node)}",
        f"- Description: {node.get('description', '') or '(none)'}",
        "",
        "## Selected feature / change request",
        "",
    ]

    if entry:
        lines.extend([
            f"- ID: `{entry['id']}`",
            f"- Type: {entry.get('type', '')}",
            f"- Title: {_entry_title(entry)}",
            f"- Status: {entry.get('status', '')}",
            f"- Details: {entry.get('details', '') or '(none)'}",
            f"- Source table: {entry.get('target_table') or '(none)'}",
            f"- Columns: {', '.join(entry.get('target_columns', [])) or '(none)'}",
            f"- Linked module: {linked['name'] if linked else '(none)'}",
        ])
    else:
        lines.append("No specific entry was selected. Implement the module itself.")

    if links:
        lines.extend(["", "## Recorded connections", ""])
        for link in links:
            source = store.by_id(str(link.get("from_node_id")))
            target = store.by_id(str(link.get("to_node_id")))
            lines.append(
                f"- {source['name'] if source else link.get('from_node_id')} "
                f"{link.get('relation', '')} "
                f"{target['name'] if target else link.get('to_node_id')} "
                f"| table: {link.get('table') or '(none)'} "
                f"| columns: {', '.join(link.get('columns', [])) or '(none)'}"
            )

    lines.extend([
        "",
        "## Map file",
        "",
        f"`{store.path}`",
        "",
        WORKFLOW_TEXT.strip(),
        "",
        "## Write-back command",
        "",
        "After the client approves and the feature is implemented, run this "
        "command (or use the Module Mapper **Record Result** button) so the "
        "change log and audit details appear back in the module tree:",
        "",
        "```powershell",
        build_callback(store, node["id"], entry.get("id") if entry else None),
        "```",
        "",
        "Do not create or edit any `database/migrations/` file unless the "
        "approved blueprint requires a NEW timestamped migration.",
        "",
    ])
    return "\n".join(lines)


def suggested_prompt_name(node: dict, entry: dict | None = None) -> str:
    """Return the append-only timestamped filename used for prompts."""

    stamp = datetime.now().astimezone().strftime("%Y%m%d_%H%M%S")
    label = _entry_title(entry) if entry else str(node.get("name", "module"))
    return f"{stamp}_{slugify(label)}.md"


def save_prompt(prompt: str, node: dict, entry: dict | None,
                directory: str | Path | None = None) -> Path:
    """Save a generated prompt with an append-only timestamped filename."""

    target_dir = Path(directory) if directory else DEFAULT_PROMPT_DIR
    target_dir.mkdir(parents=True, exist_ok=True)
    stem = suggested_prompt_name(node, entry).removesuffix(".md")
    target = target_dir / f"{stem}.md"
    counter = 2
    while target.exists():
        target = target_dir / f"{stem}_{counter}.md"
        counter += 1
    target.write_text(prompt, encoding="utf-8")
    return target


def _append_result(existing: str, result: str) -> str:
    if not existing.strip():
        return result.strip()
    original = existing.rstrip()
    if not original.startswith("Original requirement:"):
        original = f"Original requirement:\n{original}"
    return f"{original}\n\n---\nIMPLEMENTATION RESULT\n\n{result.strip()}"


def record_implementation(store: Store, *, node_id: str | None = None,
                          entry_id: str | None = None, title: str = "",
                          summary: str = "", files: str = "",
                          migration: str = "", tests: str = "",
                          docs: str = "", status: str = "Done") -> str:
    """Mark an entry done and append an auditable change log to the map."""

    if status not in ENTRY_STATUSES:
        raise ValueError(f"Invalid status: {status}")

    entry = None
    if entry_id:
        entry = next((item for item in store.data["entries"]
                      if item.get("id") == entry_id), None)
        if entry is None:
            raise ValueError(f"Feature entry not found: {entry_id}")
        node_id = entry.get("node_id")

    node = store.by_id(str(node_id)) if node_id else None
    if node is None:
        raise ValueError("Select a module in the Module Mapper first.")

    timestamp = datetime.now().astimezone().isoformat(timespec="seconds")
    sections = [
        f"Recorded: {timestamp}",
        "",
        f"Implementation summary: {summary.strip() or '(not supplied)'}",
        f"Files changed: {files.strip() or '(none listed)'}",
        f"Migration / schema change: {migration.strip() or 'none'}",
        f"Tests performed: {tests.strip() or '(none listed)'}",
        f"Documentation: {docs.strip() or '(none listed)'}",
        "",
        "Audit: recorded by the Module Mapper implementation workflow.",
    ]
    result = "\n".join(sections)

    if entry:
        store.update_entry(
            entry["id"],
            status=status,
            details=_append_result(str(entry.get("details", "")), result),
        )

    change_title = title.strip() or f"Implemented: {_entry_title(entry) if entry else node.get('name', 'module')}"
    change_id = store.add_entry(
        node["id"],
        type="Change Log",
        title=change_title,
        details=result,
        status="Done",
        target_table=str(entry.get("target_table", "")) if entry else "",
        target_columns=list(entry.get("target_columns", [])) if entry else [],
        linked_node_id=entry.get("linked_node_id") if entry else None,
        author="AI Agent",
    )
    return change_id
