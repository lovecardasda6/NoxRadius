"""Data model and persistence for the NoxRadius Module Mapper.

The map is stored as a single JSON file.  Writes are atomic (temporary file
plus replace) so an interrupted save cannot corrupt the map.
"""

from __future__ import annotations

import json
import os
import tempfile
import uuid
from datetime import datetime
from pathlib import Path

APP_NAME = "NoxRadius Module Mapper"
DATA_VERSION = 1

PROJECT_ROOT = Path(__file__).resolve().parent.parent
DEFAULT_DATA_PATH = PROJECT_ROOT / "module_map" / "module_map.json"

NODE_KINDS = ("Area", "Sidebar Menu", "Page", "Section", "Tab", "Other")
ENTRY_TYPES = ("Feature", "Change Log", "Idea", "Bug Fix")
ENTRY_STATUSES = ("Planned", "In Progress", "Done", "On Hold")
LINK_RELATIONS = ("connected to", "pulls from", "writes to", "depends on")


class ValidationError(ValueError):
    """Raised when the on-disk map is structurally invalid."""


def now_iso() -> str:
    return datetime.now().astimezone().isoformat(timespec="seconds")


def new_id(prefix: str) -> str:
    return f"{prefix}-{uuid.uuid4().hex[:10]}"


def split_columns(value: object) -> list[str]:
    """Normalise a comma-separated string or iterable into column names."""

    if isinstance(value, str):
        parts = value.split(",")
    elif isinstance(value, (list, tuple)):
        parts = [str(item) for item in value]
    elif value in (None, ""):
        parts = []
    else:
        parts = [str(value)]
    return [part.strip() for part in parts if str(part).strip()]


def make_seed() -> dict:
    """Return the starter map.

    The seed captures the CRM Subscriber menu and its Read/Update tabs from
    pages/subscribers/view.php, plus the proposed Monitor sidebar menu and the
    tab / connection examples requested by the user.  It documents plans only;
    it does not change the PHP application.
    """

    created = now_iso()

    nodes = [
        dict(id="n-crm", parent_id=None, kind="Area", name="CRM",
             path="templates/partials/sidebar.php",
             description="CRM group in the application sidebar.", order=0),
        dict(id="n-crm-subscribers", parent_id="n-crm", kind="Sidebar Menu",
             name="Subscribers", path="pages/subscribers/index.php",
             description="Subscriber Menu: list, add, edit and read/update.", order=0),
        dict(id="n-crm-subscribers-list", parent_id="n-crm-subscribers", kind="Page",
             name="Subscriber List", path="pages/subscribers/index.php",
             description="Searchable subscriber list.", order=0),
        dict(id="n-crm-subscribers-add", parent_id="n-crm-subscribers", kind="Page",
             name="Add Subscriber", path="pages/subscribers/add.php",
             description="Create a subscriber record.", order=1),
        dict(id="n-crm-subscribers-edit", parent_id="n-crm-subscribers", kind="Page",
             name="Edit Subscriber", path="pages/subscribers/edit.php",
             description="Update subscriber record fields.", order=2),
        dict(id="n-crm-subscribers-readupdate", parent_id="n-crm-subscribers",
             kind="Section", name="Read/Update",
             path="pages/subscribers/view.php",
             description="Subscriber profile with tabbed read/update sections.", order=3),
    ]

    tab_names = ("Personal", "Network", "Billing", "Monitoring", "Auth",
                 "Tickets", "Documents", "Inventory", "Audit")
    for index, tab_name in enumerate(tab_names):
        nodes.append(dict(
            id=f"n-tab-{tab_name.lower()}",
            parent_id="n-crm-subscribers-readupdate",
            kind="Tab",
            name=tab_name,
            path="pages/subscribers/view.php",
            description=f"Existing '{tab_name}' tab in the subscriber profile.",
            order=index,
        ))

    nodes.append(dict(
        id="n-tab-proposed", parent_id="n-crm-subscribers-readupdate", kind="Tab",
        name="New Tab (example: Bla Bla Bla)", path="pages/subscribers/view.php",
        description=(
            "Planned tab. Replace the placeholder name and details with the real "
            "requirement before implementation."
        ),
        order=len(tab_names),
    ))

    nodes.extend([
        dict(id="n-crm-monitor", parent_id="n-crm", kind="Sidebar Menu",
             name="Monitor (Proposed)", path="pages/monitor/index.php",
             description=(
                 "Proposed new sidebar menu under CRM. The page does not exist "
                 "yet; this entry is only a map/plan."
             ), order=1),
        dict(id="n-monitor-overview", parent_id="n-crm-monitor", kind="Page",
             name="Subscriber Health Overview", path="pages/monitor/index.php",
             description="Proposed subscriber status overview.", order=0),
        dict(id="n-monitor-onu", parent_id="n-crm-monitor", kind="Page",
             name="ONU Optical Power Reading", path="pages/monitor/onu.php",
             description="Proposed optical power reading display per subscriber ONU.", order=1),
        dict(id="n-crm-livemaps", parent_id="n-crm", kind="Sidebar Menu",
             name="Live Maps", path="pages/live-maps/index.php",
             description="Existing live node/subscriber maps.", order=3),
    ])

    entries = [
        dict(
            id="e-new-tab", node_id="n-tab-proposed", type="Feature",
            title="Add a new tab to Subscriber Read/Update",
            details=(
                "Add a new tab in pages/subscribers/view.php. Placeholder request: "
                "\"this tab is bla bla bla\". Replace it with the real purpose, "
                "fields, actions, permission check and read-only/edit behaviour. "
                "Update the tab whitelist, tab button and matching pane together. "
                "Any DataTable on the tab must start with a sequential # column."
            ),
            status="Planned", target_table="subscribers",
            target_columns=["id", "first_name", "last_name", "status"],
            linked_node_id="n-crm-subscribers-readupdate",
            author="Starter seed", created_at=created,
        ),
        dict(
            id="e-monitor-menu", node_id="n-crm-monitor", type="Feature",
            title="Add Monitor sidebar menu under CRM",
            details=(
                "Proposed item in templates/partials/sidebar.php under CRM: "
                "page key 'monitor', label 'Monitor', icon 'bi bi-activity', "
                "permission 'subscribers.view'. Create pages/monitor/index.php "
                "with $activePage = 'monitor'. No PHP sidebar code was changed by "
                "this map entry."
            ),
            status="Planned", target_table="", target_columns=[],
            linked_node_id="n-crm-subscribers",
            author="Starter seed", created_at=created,
        ),
        dict(
            id="e-monitor-overview", node_id="n-monitor-overview", type="Feature",
            title="Subscriber health overview list",
            details=(
                "Show a filterable list of subscriber health. Pull only these "
                "columns: subscribers.id, first_name, last_name, status, "
                "expiration_date and node_id. First column must be a sequential #."
            ),
            status="Planned", target_table="subscribers",
            target_columns=["id", "first_name", "last_name", "status",
                            "expiration_date", "node_id"],
            linked_node_id="n-crm-subscribers",
            author="Starter seed", created_at=created,
        ),
        dict(
            id="e-monitor-optical", node_id="n-monitor-onu", type="Feature",
            title="Monitor Subscriber OLT Optical Power Reading",
            details=(
                "Adapted from the saved CRM Monitoring spec. Read optical/link "
                "data for the subscriber's ONU via subscriber_onu (subscriber_id, "
                "olt_id, pon_port, onu_index, ont_serial) and onu_link_status "
                "(state, last_seen, last_change). Any new column or table requires "
                "a NEW timestamped migration; existing migrations are immutable."
            ),
            status="Planned", target_table="subscriber_onu",
            target_columns=["subscriber_id", "olt_id", "pon_port", "onu_index",
                            "ont_serial", "state", "last_seen", "last_change"],
            linked_node_id="n-crm-subscribers-readupdate",
            author="Starter seed", created_at=created,
        ),
        dict(
            id="e-readupdate-changelog", node_id="n-crm-subscribers-readupdate",
            type="Change Log",
            title="Mapped existing Read/Update tabs",
            details=(
                "Captured the nine existing tabs in pages/subscribers/view.php: "
                "Personal, Network, Billing, Monitoring, Auth, Tickets, Documents, "
                "Inventory and Audit. Mapping only; no application code changed."
            ),
            status="Done", target_table="", target_columns=[],
            linked_node_id=None, author="Starter seed", created_at=created,
        ),
        dict(
            id="e-mapper-changelog", node_id="n-crm-monitor", type="Change Log",
            title="Module Mapper replaces Blueprint Studio in this map",
            details=(
                "The Blueprint Studio code was removed and this standalone Tkinter "
                "mapper was added. Historical Blueprint documentation was preserved "
                "unchanged. This entry records the transition in the module map."
            ),
            status="Done", target_table="", target_columns=[],
            linked_node_id=None, author="Starter seed", created_at=created,
        ),
    ]

    links = [
        dict(id="l-monitor-subscribers", from_node_id="n-crm-monitor",
             relation="connected to", to_node_id="n-crm-subscribers",
             table="subscribers",
             columns=["id", "first_name", "last_name", "status",
                      "expiration_date", "node_id"],
             note="Monitor reads only the listed subscriber columns.",
             created_at=created),
        dict(id="l-onu-readupdate", from_node_id="n-monitor-onu",
             relation="pulls from", to_node_id="n-crm-subscribers-readupdate",
             table="subscriber_onu",
             columns=["subscriber_id", "olt_id", "pon_port", "onu_index", "ont_serial"],
             note="Join subscriber_onu.subscriber_id to subscribers.id.",
             created_at=created),
        dict(id="l-linkstatus", from_node_id="n-monitor-onu",
             relation="depends on", to_node_id="n-monitor-overview",
             table="onu_link_status",
             columns=["state", "last_seen", "last_change"],
             note="Latest link state per ONU; used by the health overview.",
             created_at=created),
        dict(id="l-tab-subscribers", from_node_id="n-tab-proposed",
             relation="connected to", to_node_id="n-crm-subscribers-readupdate",
             table="subscribers", columns=["id", "status"],
             note="Example data source for the planned tab; replace with real fields.",
             created_at=created),
    ]

    return {
        "version": DATA_VERSION,
        "generated_at": created,
        "app": APP_NAME,
        "nodes": nodes,
        "entries": entries,
        "links": links,
    }


class Store:
    """Load, validate, mutate and persist the module map."""

    def __init__(self, path: str | os.PathLike | None = None):
        self.path = Path(path) if path else DEFAULT_DATA_PATH
        self.data: dict = {}

    # -- persistence -------------------------------------------------
    def exists(self) -> bool:
        return self.path.exists()

    def load(self) -> dict:
        if not self.exists():
            self.data = make_seed()
            self.save()
            return self.data
        with self.path.open("r", encoding="utf-8") as handle:
            self.data = json.load(handle)
        self.validate()
        return self.data

    def save(self) -> None:
        self.path.parent.mkdir(parents=True, exist_ok=True)
        fd, temp_name = tempfile.mkstemp(prefix=".module_map-", suffix=".json",
                                         dir=str(self.path.parent))
        try:
            with os.fdopen(fd, "w", encoding="utf-8") as handle:
                json.dump(self.data, handle, indent=2, ensure_ascii=False)
                handle.write("\n")
                handle.flush()
                os.fsync(handle.fileno())
            os.replace(temp_name, self.path)
        finally:
            if os.path.exists(temp_name):
                os.unlink(temp_name)

    def reset_to_seed(self) -> None:
        self.data = make_seed()
        self.save()

    # -- validation --------------------------------------------------
    def validate(self) -> list[str]:
        """Return a list of structural problems; empty list means valid."""

        issues: list[str] = []
        data = self.data
        if not isinstance(data, dict):
            raise ValidationError("Map root must be a JSON object")

        if data.get("version") != DATA_VERSION:
            issues.append(f"Unsupported version: {data.get('version')!r}")

        for key in ("nodes", "entries", "links"):
            if not isinstance(data.get(key), list):
                issues.append(f"'{key}' must be a list")
                data[key] = []

        node_ids = set()
        for node in data["nodes"]:
            node_id = node.get("id")
            if not node_id:
                issues.append("A node has no id")
                continue
            if node_id in node_ids:
                issues.append(f"Duplicate node id: {node_id}")
            node_ids.add(node_id)
            if not str(node.get("name", "")).strip():
                issues.append(f"Node {node_id} has no name")
            if node.get("kind") not in NODE_KINDS:
                issues.append(f"Node {node_id} has invalid kind: {node.get('kind')!r}")
            parent = node.get("parent_id")
            if parent is not None and parent not in node_ids and parent not in {
                item.get("id") for item in data["nodes"]
            }:
                issues.append(f"Node {node_id} has unknown parent: {parent}")
            if parent == node_id:
                issues.append(f"Node {node_id} is its own parent")

        # Cycle check (parent links must terminate at a root node).
        by_id = {node.get("id"): node for node in data["nodes"]}
        for node in data["nodes"]:
            seen = {node.get("id")}
            cursor = by_id.get(node.get("parent_id"))
            while cursor is not None:
                if cursor.get("id") in seen:
                    issues.append(f"Cycle in node ancestry at {node.get('id')}")
                    break
                seen.add(cursor.get("id"))
                cursor = by_id.get(cursor.get("parent_id"))

        entry_ids = set()
        for entry in data["entries"]:
            entry_id = entry.get("id")
            if not entry_id:
                issues.append("An entry has no id")
                continue
            if entry_id in entry_ids:
                issues.append(f"Duplicate entry id: {entry_id}")
            entry_ids.add(entry_id)
            if entry.get("node_id") not in node_ids:
                issues.append(f"Entry {entry_id} references unknown module")
            if entry.get("type") not in ENTRY_TYPES:
                issues.append(f"Entry {entry_id} has invalid type")
            if not str(entry.get("title", "")).strip():
                issues.append(f"Entry {entry_id} has no title")
            linked = entry.get("linked_node_id")
            if linked is not None and linked not in node_ids:
                issues.append(f"Entry {entry_id} has unknown linked module")

        link_ids = set()
        for link in data["links"]:
            link_id = link.get("id")
            if not link_id:
                issues.append("A connection has no id")
                continue
            if link_id in link_ids:
                issues.append(f"Duplicate connection id: {link_id}")
            link_ids.add(link_id)
            for field in ("from_node_id", "to_node_id"):
                if link.get(field) not in node_ids:
                    issues.append(f"Connection {link_id} has unknown {field}")
            if link.get("relation") not in LINK_RELATIONS:
                issues.append(f"Connection {link_id} has invalid relation")

        if issues:
            raise ValidationError("; ".join(issues))
        return []

    # -- queries -----------------------------------------------------
    def nodes(self) -> list[dict]:
        return sorted(self.data["nodes"], key=lambda n: (self.depth(n), int(n.get("order", 0)), str(n.get("name", ""))))

    def by_id(self, node_id: str) -> dict | None:
        return next((node for node in self.data["nodes"] if node["id"] == node_id), None)

    def children(self, parent_id: str | None) -> list[dict]:
        return sorted(
            (node for node in self.data["nodes"] if node.get("parent_id") == parent_id),
            key=lambda n: (int(n.get("order", 0)), str(n.get("name", ""))),
        )

    def depth(self, node: dict) -> int:
        depth = 0
        cursor = self.by_id(node.get("parent_id")) if node.get("parent_id") else None
        while cursor is not None:
            depth += 1
            cursor = self.by_id(cursor.get("parent_id")) if cursor.get("parent_id") else None
        return depth

    def path_of(self, node: dict) -> str:
        names = [str(node.get("name", ""))]
        cursor = self.by_id(node.get("parent_id")) if node.get("parent_id") else None
        while cursor is not None:
            names.append(str(cursor.get("name", "")))
            cursor = self.by_id(cursor.get("parent_id")) if cursor.get("parent_id") else None
        return " / ".join(reversed(names))

    def entries_for(self, node_id: str) -> list[dict]:
        return sorted(
            (entry for entry in self.data["entries"] if entry.get("node_id") == node_id),
            key=lambda e: (str(e.get("type", "")), str(e.get("title", ""))),
        )

    def links_for(self, node_id: str) -> list[dict]:
        return [link for link in self.data["links"]
                if node_id in (link.get("from_node_id"), link.get("to_node_id"))]

    def counts(self) -> tuple[int, int, int]:
        return (len(self.data["nodes"]), len(self.data["entries"]), len(self.data["links"]))

    # -- mutations ---------------------------------------------------
    def add_node(self, parent_id: str | None, name: str, kind: str,
                 path: str = "", description: str = "",
                 order: int | None = None) -> str:
        name = name.strip()
        if not name:
            raise ValidationError("Module name is required")
        if kind not in NODE_KINDS:
            raise ValidationError(f"Invalid module kind: {kind}")
        if parent_id is not None and self.by_id(parent_id) is None:
            raise ValidationError("Parent module does not exist")
        siblings = self.children(parent_id)
        node_id = new_id("n")
        self.data["nodes"].append(dict(
            id=node_id, parent_id=parent_id, kind=kind, name=name,
            path=path.strip(), description=description.strip(),
            order=len(siblings) if order is None else int(order),
        ))
        return node_id

    def update_node(self, node_id: str, **fields) -> None:
        node = self.by_id(node_id)
        if node is None:
            raise ValidationError("Module does not exist")
        allowed = ("name", "kind", "path", "description", "order")
        for key, value in fields.items():
            if key not in allowed:
                continue
            if key in ("name", "path", "description"):
                value = str(value).strip()
                if key == "name" and not value:
                    raise ValidationError("Module name is required")
            if key == "kind" and value not in NODE_KINDS:
                raise ValidationError("Invalid module kind")
            if key == "order":
                value = int(value)
            node[key] = value

    def delete_node(self, node_id: str) -> int:
        """Delete a module, its descendants and their entries/connections."""

        doomed = {node_id}
        changed = True
        while changed:
            changed = False
            for node in self.data["nodes"]:
                if node.get("parent_id") in doomed and node["id"] not in doomed:
                    doomed.add(node["id"])
                    changed = True
        self.data["nodes"] = [node for node in self.data["nodes"] if node["id"] not in doomed]
        self.data["entries"] = [entry for entry in self.data["entries"]
                                if entry.get("node_id") not in doomed]
        for entry in self.data["entries"]:
            if entry.get("linked_node_id") in doomed:
                entry["linked_node_id"] = None
        self.data["links"] = [link for link in self.data["links"]
                              if link.get("from_node_id") not in doomed
                              and link.get("to_node_id") not in doomed]
        return len(doomed)

    def move_node(self, node_id: str, direction: int) -> bool:
        node = self.by_id(node_id)
        if node is None:
            return False
        siblings = self.children(node.get("parent_id"))
        ids = [item["id"] for item in siblings]
        if node_id not in ids:
            return False
        index = ids.index(node_id)
        target = index + direction
        if target < 0 or target >= len(ids):
            return False
        siblings[index], siblings[target] = siblings[target], siblings[index]
        for order, item in enumerate(siblings):
            item["order"] = order
        return True

    def _normalise_entry(self, values: dict, entry_id: str) -> dict:
        entry_type = values.get("type", "Feature")
        if entry_type not in ENTRY_TYPES:
            raise ValidationError("Invalid entry type")
        title = str(values.get("title", "")).strip()
        if not title:
            raise ValidationError("Entry title is required")
        linked = values.get("linked_node_id") or None
        if linked is not None and self.by_id(linked) is None:
            raise ValidationError("Linked module does not exist")
        return dict(
            id=entry_id,
            node_id=values["node_id"],
            type=entry_type,
            title=title,
            details=str(values.get("details", "")).strip(),
            status=values.get("status", "Planned"),
            target_table=str(values.get("target_table", "")).strip(),
            target_columns=split_columns(values.get("target_columns", "")),
            linked_node_id=linked,
            author=str(values.get("author", "")).strip(),
            created_at=values.get("created_at") or now_iso(),
        )

    def add_entry(self, node_id: str, **values) -> str:
        if self.by_id(node_id) is None:
            raise ValidationError("Module does not exist")
        entry_id = new_id("e")
        values = dict(values, node_id=node_id, created_at=now_iso())
        self.data["entries"].append(self._normalise_entry(values, entry_id))
        return entry_id

    def update_entry(self, entry_id: str, **values) -> None:
        entry = next((item for item in self.data["entries"] if item["id"] == entry_id), None)
        if entry is None:
            raise ValidationError("Entry does not exist")
        merged = dict(entry, **values)
        self.data["entries"][self.data["entries"].index(entry)] = self._normalise_entry(
            merged, entry_id
        )

    def delete_entry(self, entry_id: str) -> None:
        self.data["entries"] = [item for item in self.data["entries"] if item["id"] != entry_id]

    def _normalise_link(self, values: dict, link_id: str) -> dict:
        relation = values.get("relation")
        if relation not in LINK_RELATIONS:
            raise ValidationError("Invalid connection relation")
        for field in ("from_node_id", "to_node_id"):
            if self.by_id(values.get(field)) is None:
                raise ValidationError("Connection module does not exist")
        return dict(
            id=link_id,
            from_node_id=values["from_node_id"],
            relation=relation,
            to_node_id=values["to_node_id"],
            table=str(values.get("table", "")).strip(),
            columns=split_columns(values.get("columns", "")),
            note=str(values.get("note", "")).strip(),
            created_at=values.get("created_at") or now_iso(),
        )

    def add_link(self, **values) -> str:
        link_id = new_id("l")
        values = dict(values, created_at=now_iso())
        self.data["links"].append(self._normalise_link(values, link_id))
        return link_id

    def update_link(self, link_id: str, **values) -> None:
        link = next((item for item in self.data["links"] if item["id"] == link_id), None)
        if link is None:
            raise ValidationError("Connection does not exist")
        merged = dict(link, **values)
        self.data["links"][self.data["links"].index(link)] = self._normalise_link(
            merged, link_id
        )

    def delete_link(self, link_id: str) -> None:
        self.data["links"] = [item for item in self.data["links"] if item["id"] != link_id]

    # -- output ------------------------------------------------------
    def report(self) -> str:
        """Render the map as a Markdown report."""

        lines = [
            f"# {APP_NAME} — Module Map",
            "",
            f"Generated: {now_iso()}",
            f"Source: `{self.path}`",
            "",
            "Modules: {0} | Entries: {1} | Connections: {2}".format(*self.counts()),
            "",
            "## Module tree",
            "",
        ]

        def walk(parent: str | None, indent: str) -> None:
            for index, node in enumerate(self.children(parent), start=1):
                lines.append(
                    f"{indent}{index}. **{node['name']}** — `{node['kind']}`"
                    + (f" — `{node['path']}`" if node.get("path") else "")
                )
                if node.get("description"):
                    lines.append(f"{indent}   {node['description']}")
                walk(node["id"], indent + "   ")

        walk(None, "")
        lines.extend(["", "## Features and change logs", ""])

        for node in self.nodes():
            entries = self.entries_for(node["id"])
            if not entries:
                continue
            lines.extend([f"### {self.path_of(node)}", ""])
            lines.append("| # | Type | Title | Status | Source table | Columns | Linked module |")
            lines.append("|---|------|-------|--------|--------------|---------|---------------|")
            for number, entry in enumerate(entries, start=1):
                linked = self.by_id(entry.get("linked_node_id") or "")
                columns = ", ".join(entry.get("target_columns", [])) or "—"
                lines.append("| {0} | {1} | {2} | {3} | {4} | {5} | {6} |".format(
                    number,
                    entry.get("type", ""),
                    str(entry.get("title", "")).replace("|", "\\|"),
                    entry.get("status", ""),
                    entry.get("target_table") or "—",
                    columns.replace("|", "\\|"),
                    linked["name"] if linked else "—",
                ))
                if entry.get("details"):
                    lines.extend(["", f"- **{entry['title']}**: {entry['details']}"])
            lines.append("")

        lines.extend(["## Connections", ""])
        lines.append("| # | From | Relation | To | Table | Columns | Note |")
        lines.append("|---|------|----------|----|-------|---------|------|")
        for number, link in enumerate(self.data["links"], start=1):
            source = self.by_id(link.get("from_node_id"))
            target = self.by_id(link.get("to_node_id"))
            lines.append("| {0} | {1} | {2} | {3} | {4} | {5} | {6} |".format(
                number,
                source["name"] if source else "—",
                link.get("relation", ""),
                target["name"] if target else "—",
                link.get("table") or "—",
                ", ".join(link.get("columns", [])) or "—",
                str(link.get("note", "")).replace("|", "\\|"),
            ))

        lines.extend([
            "",
            "---",
            "",
            "This map is a planning artifact. It does not modify the NoxRadius "
            "database, migrations or application code.",
            "",
        ])
        return "\n".join(lines)
