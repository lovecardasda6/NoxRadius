"""Tkinter desktop UI for the NoxRadius Module Mapper."""

from __future__ import annotations

import contextlib
import io
import json
import shutil
import subprocess
import sys
import tkinter as tk
from pathlib import Path
from tkinter import filedialog, messagebox, ttk
from tkinter.scrolledtext import ScrolledText

from .implementation import (
    DEFAULT_PROMPT_DIR,
    build_prompt,
    record_implementation,
    save_prompt,
    suggested_prompt_name,
)
from .model import (
    APP_NAME,
    DEFAULT_DATA_PATH,
    ENTRY_STATUSES,
    ENTRY_TYPES,
    LINK_RELATIONS,
    NODE_KINDS,
    Store,
    ValidationError,
)

PROJECT_ROOT = Path(__file__).resolve().parent.parent
PHP_SEARCH_ROOTS = (Path(r"C:\laragon\bin\php"),)
PHP_CLI_NAMES = ("php.exe", "php-back.exe", "php-win.exe")


def find_php_cli() -> Path | None:
    """Return a usable PHP CLI, including Laragon installations without php.exe."""

    from_path = shutil.which("php")
    if from_path:
        return Path(from_path)
    for name in PHP_CLI_NAMES:
        for root in PHP_SEARCH_ROOTS:
            if not root.is_dir():
                continue
            for candidate in sorted(root.glob(f"*/{name}")):
                if candidate.is_file():
                    return candidate
    return None


HELP_TEXT = """WHAT THIS TOOL IS
A planning map of NoxRadius modules. It does not connect to the database and it
never edits migrations, PHP pages or historical documentation.

DATA FILE
{path}

MODULE TREE
Area -> Sidebar Menu -> Page / Section -> Tab.
Select a module, then use "Add Child" for a new menu, section or tab under it.
"Add Sibling" creates an entry at the same level. Move Up / Move Down reorders
siblings. Delete removes the module, its children and their entries. Expanded
branches are preserved after add, edit, delete and reorder actions.

FEATURES / CHANGE LOGS
Each entry belongs to the selected module. Use Type to distinguish a Feature,
Change Log, Idea or Bug Fix. Source table and comma-separated columns record
exactly which data the feature may read. Linked module records the relationship
to another part of the system.

CONNECTIONS
Record that one module is connected to, pulls from, writes to or depends on
another module, plus the table and the specific columns involved.

REPORT
Generates a Markdown snapshot with numbered rows. Export it or copy it into
your project documentation.

ACTION BUTTONS
Validate checks the map structure. Export Report saves the Markdown snapshot.
Regenerate Map adds any new repository modules and reapplies canonical project
order while preserving existing modules, entries and connections. Run Tests
executes Python test files and PHP test files when a PHP CLI is found, including
Laragon installations where the CLI is named php-back.exe.
Implement generates an AI command for the selected module/feature. Record Result
writes the approved implementation back as an auditable change log.

IMPLEMENTATION WORKFLOW
New or edited modules/features prompt you to generate an AI command. The command
covers brainstorming, a blueprint, English/Tagalog Q&A and approval, approved
implementation, tests, mapper change log and documentation. Feed it to an MCP
server or AI agent; nothing is implemented until you approve the blueprint.
"Save to Default" writes the command to module_map/ai_prompts/ with a timestamped,
append-only filename.

LAUNCH
  python -m module_map_app
  python module_map_launcher.pyw   (double-click on Windows)

DATA SAFETY
The map is a separate JSON file. Changes to the NoxRadius database schema still
require a NEW timestamped migration; this tool cannot create one.
"""


class FieldDialog(tk.Toplevel):
    """Small reusable modal form dialog."""

    def __init__(self, parent, title: str, fields: list[dict], initial: dict | None = None):
        super().__init__(parent)
        self.title(title)
        self.transient(parent)
        self.resizable(True, True)
        self.result: dict | None = None
        self.fields = fields
        self.initial = initial or {}
        self.vars: dict[str, tk.StringVar] = {}
        self.texts: dict[str, ScrolledText] = {}

        container = ttk.Frame(self, padding=14)
        container.grid(row=0, column=0, sticky="nsew")
        self.columnconfigure(0, weight=1)
        self.rowconfigure(0, weight=1)
        container.columnconfigure(1, weight=1)

        for row, field in enumerate(fields):
            label = ttk.Label(container, text=field["label"])
            label.grid(row=row, column=0, sticky="nw", padx=(0, 10), pady=5)
            if field.get("required"):
                label.configure(text=field["label"] + " *")

            key = field["key"]
            value = str(self.initial.get(key, ""))
            var = tk.StringVar(value=value)
            self.vars[key] = var

            if field["type"] == "text":
                text = ScrolledText(container, height=field.get("height", 5), wrap="word")
                text.grid(row=row, column=1, sticky="nsew", pady=5)
                text.insert("1.0", value)
                self.texts[key] = text
                container.rowconfigure(row, weight=1)
            elif field["type"] == "combo":
                combo = ttk.Combobox(container, textvariable=var,
                                     values=list(field.get("options", [])),
                                     state="readonly", width=field.get("width", 46))
                combo.grid(row=row, column=1, sticky="ew", pady=5)
            else:
                entry = ttk.Entry(container, textvariable=var, width=field.get("width", 52))
                entry.grid(row=row, column=1, sticky="ew", pady=5)

        buttons = ttk.Frame(container)
        buttons.grid(row=len(fields), column=0, columnspan=2, sticky="e", pady=(12, 0))
        ttk.Button(buttons, text="Cancel", command=self.destroy).pack(side="right", padx=(8, 0))
        ttk.Button(buttons, text="OK", command=self._confirm).pack(side="right")

        self.bind("<Escape>", lambda _event: self.destroy())
        self.update_idletasks()
        self.grab_set()
        self.focus_set()

    def _confirm(self) -> None:
        values: dict[str, str] = {}
        for field in self.fields:
            key = field["key"]
            if key in self.texts:
                values[key] = self.texts[key].get("1.0", "end-1c").strip()
            else:
                values[key] = self.vars[key].get().strip()
            if field.get("required") and not values[key]:
                messagebox.showwarning("Missing value",
                                       f"{field['label'].rstrip(' *')} is required.",
                                       parent=self)
                return
        self.result = values
        self.destroy()


class ImplementationDialog(tk.Toplevel):
    """Display a generated AI implementation handoff command."""

    def __init__(self, parent, prompt: str, on_mark_in_progress=None,
                 node: dict | None = None, entry: dict | None = None):
        super().__init__(parent)
        self.title("AI Implementation Command")
        self.transient(parent)
        self.geometry("980x720")
        self.prompt = prompt
        self.on_mark_in_progress = on_mark_in_progress
        self.node = node or {"name": "module"}
        self.entry = entry

        container = ttk.Frame(self, padding=12)
        container.grid(row=0, column=0, sticky="nsew")
        self.columnconfigure(0, weight=1)
        self.rowconfigure(0, weight=1)
        container.columnconfigure(0, weight=1)
        container.rowconfigure(0, weight=1)

        ttk.Label(
            container,
            text="Copy or save this command for your MCP server / AI agent.",
            font=("TkDefaultFont", 10, "bold"),
        ).grid(row=0, column=0, sticky="w", pady=(0, 8))
        text = ScrolledText(container, wrap="word", height=28)
        text.grid(row=1, column=0, sticky="nsew")
        text.insert("1.0", prompt)
        text.configure(state="disabled")

        actions = ttk.Frame(container)
        actions.grid(row=2, column=0, sticky="e", pady=(10, 0))
        ttk.Button(actions, text="Copy Command", command=self._copy).pack(side="left")
        ttk.Button(actions, text="Save to Default", command=self._save_default).pack(
            side="left", padx=(6, 0))
        ttk.Button(actions, text="Save Command", command=self._save).pack(
            side="left", padx=(6, 0))
        if on_mark_in_progress is not None:
            ttk.Button(actions, text="Mark In Progress",
                       command=on_mark_in_progress).pack(side="left", padx=(6, 0))
        ttk.Button(actions, text="Close", command=self.destroy).pack(
            side="left", padx=(6, 0))

        self.bind("<Escape>", lambda _event: self.destroy())
        self.update_idletasks()
        self.grab_set()
        self.focus_set()

    def _copy(self) -> None:
        self.clipboard_clear()
        self.clipboard_append(self.prompt)
        self._set_status("AI implementation command copied to clipboard.")

    def _save_default(self) -> None:
        try:
            path = save_prompt(self.prompt, self.node, self.entry)
        except OSError as exc:
            messagebox.showerror(APP_NAME, str(exc), parent=self)
            return
        self._set_status(f"AI implementation command saved to {path}")

    def _save(self) -> None:
        path = filedialog.asksaveasfilename(
            title="Save AI implementation command", defaultextension=".md",
            initialdir=str(DEFAULT_PROMPT_DIR),
            initialfile=suggested_prompt_name(self.node, self.entry),
            filetypes=[("Markdown", "*.md"), ("Text", "*.txt")],
        )
        if not path:
            return
        try:
            with open(path, "w", encoding="utf-8") as handle:
                handle.write(self.prompt)
        except OSError as exc:
            messagebox.showerror(APP_NAME, str(exc), parent=self)
            return
        self._set_status(f"AI implementation command saved to {path}")

    def _set_status(self, message: str) -> None:
        status_var = getattr(self.master, "status_var", None)
        if status_var is not None:
            status_var.set(message)


class ModuleMapperApp(tk.Tk):
    def __init__(self, data_path=None):
        super().__init__()
        self.store = Store(data_path)
        try:
            self.store.load()
        except (OSError, ValueError, ValidationError) as exc:
            messagebox.showerror(
                APP_NAME,
                f"Could not load the module map:\n{exc}\n\n"
                "The data file was left untouched. Fix it manually before retrying.",
            )
            raise SystemExit(1)

        self.title(APP_NAME)
        self.geometry("1320x800")
        self.selected_node_id: str | None = None
        self.include_children = tk.BooleanVar(value=False)
        self._module_labels: dict[str, str] = {}
        self._module_ids: dict[str, str] = {}
        self._expanded_node_ids: set[str] = set()
        self._expansion_initialised = False

        self._build_ui()
        self.protocol("WM_DELETE_WINDOW", self.destroy)
        self.refresh_all()

    # -- UI construction ---------------------------------------------
    def _build_ui(self) -> None:
        self.columnconfigure(1, weight=1)
        self.rowconfigure(0, weight=1)

        left = ttk.Frame(self, padding=(10, 10, 6, 10), width=400)
        left.grid(row=0, column=0, sticky="nsew")
        left.columnconfigure(0, weight=1)
        left.rowconfigure(2, weight=1)

        ttk.Label(left, text="MODULE TREE", font=("TkDefaultFont", 10, "bold")).grid(
            row=0, column=0, sticky="w", pady=(0, 6))

        search_frame = ttk.Frame(left)
        search_frame.grid(row=1, column=0, sticky="ew")
        search_frame.columnconfigure(0, weight=1)
        self.search_var = tk.StringVar()
        search = ttk.Entry(search_frame, textvariable=self.search_var)
        search.grid(row=0, column=0, sticky="ew")
        search.bind("<KeyRelease>", lambda _event: self.refresh_tree())
        ttk.Button(search_frame, text="Clear", command=self._clear_search).grid(
            row=0, column=1, padx=(6, 0))

        tree_frame = ttk.Frame(left)
        tree_frame.grid(row=2, column=0, sticky="nsew", pady=8)
        tree_frame.columnconfigure(0, weight=1)
        tree_frame.rowconfigure(0, weight=1)
        self.tree = ttk.Treeview(tree_frame, columns=("num", "kind"),
                                 show="tree headings", selectmode="browse")
        self.tree.heading("#0", text="Module")
        self.tree.heading("num", text="#")
        self.tree.heading("kind", text="Kind")
        self.tree.column("#0", width=270, stretch=True)
        self.tree.column("num", width=42, stretch=False, anchor="center")
        self.tree.column("kind", width=120, stretch=False)
        self.tree.grid(row=0, column=0, sticky="nsew")
        tree_y = ttk.Scrollbar(tree_frame, orient="vertical", command=self.tree.yview)
        tree_y.grid(row=0, column=1, sticky="ns")
        tree_x = ttk.Scrollbar(tree_frame, orient="horizontal", command=self.tree.xview)
        tree_x.grid(row=1, column=0, sticky="ew")
        self.tree.configure(yscrollcommand=tree_y.set, xscrollcommand=tree_x.set)
        self.tree.bind("<<TreeviewSelect>>", self._on_tree_select)
        self.tree.bind("<<TreeviewOpen>>", self._on_tree_open)
        self.tree.bind("<<TreeviewClose>>", self._on_tree_close)

        buttons1 = ttk.Frame(left)
        buttons1.grid(row=3, column=0, sticky="ew")
        ttk.Button(buttons1, text="Add Child", command=self.add_child).pack(side="left", fill="x", expand=True)
        ttk.Button(buttons1, text="Add Sibling", command=self.add_sibling).pack(side="left", fill="x", expand=True, padx=(6, 0))
        buttons2 = ttk.Frame(left)
        buttons2.grid(row=4, column=0, sticky="ew", pady=(6, 0))
        ttk.Button(buttons2, text="Move Up", command=lambda: self.move_node(-1)).pack(side="left", fill="x", expand=True)
        ttk.Button(buttons2, text="Move Down", command=lambda: self.move_node(1)).pack(side="left", fill="x", expand=True, padx=(6, 0))
        buttons3 = ttk.Frame(left)
        buttons3.grid(row=5, column=0, sticky="ew", pady=(6, 0))
        ttk.Button(buttons3, text="Edit Module", command=self.edit_node).pack(side="left", fill="x", expand=True)
        ttk.Button(buttons3, text="Delete", command=self.delete_node).pack(side="left", fill="x", expand=True, padx=(6, 0))

        ttk.Label(left, text="ACTIONS", font=("TkDefaultFont", 10, "bold")).grid(
            row=6, column=0, sticky="w", pady=(10, 0))
        actions1 = ttk.Frame(left)
        actions1.grid(row=7, column=0, sticky="ew", pady=(6, 0))
        ttk.Button(actions1, text="Validate", command=self.action_validate).pack(
            side="left", fill="x", expand=True)
        ttk.Button(actions1, text="Export Report", command=self.action_export_report).pack(
            side="left", fill="x", expand=True, padx=(6, 0))
        actions2 = ttk.Frame(left)
        actions2.grid(row=8, column=0, sticky="ew", pady=(6, 0))
        ttk.Button(actions2, text="Regenerate Map", command=self.action_regenerate).pack(
            side="left", fill="x", expand=True)
        ttk.Button(actions2, text="Run Tests", command=self.action_run_tests).pack(
            side="left", fill="x", expand=True, padx=(6, 0))
        actions3 = ttk.Frame(left)
        actions3.grid(row=9, column=0, sticky="ew", pady=(6, 0))
        ttk.Button(actions3, text="Implement", command=self.action_implement).pack(
            side="left", fill="x", expand=True)
        ttk.Button(actions3, text="Record Result", command=self.record_result).pack(
            side="left", fill="x", expand=True, padx=(6, 0))

        notebook = ttk.Notebook(self)
        notebook.grid(row=0, column=1, sticky="nsew", padx=(0, 10), pady=10)
        self.notebook = notebook

        notebook.add(self._build_module_tab(notebook), text="Module")
        notebook.add(self._build_entries_tab(notebook), text="Features / Change Logs")
        notebook.add(self._build_links_tab(notebook), text="Connections")
        notebook.add(self._build_report_tab(notebook), text="Report")
        notebook.add(self._build_help_tab(notebook), text="Help")

        self.status_var = tk.StringVar(value="Ready")
        status = ttk.Label(self, textvariable=self.status_var, anchor="w",
                           relief="sunken", padding=(6, 3))
        status.grid(row=1, column=0, columnspan=2, sticky="ew", padx=10, pady=(0, 8))

    def _build_module_tab(self, parent) -> ttk.Frame:
        frame = ttk.Frame(parent, padding=16)
        frame.columnconfigure(1, weight=1)
        self.detail_vars = {key: tk.StringVar() for key in ("name", "kind", "path")}
        ttk.Label(frame, text="Selected module", font=("TkDefaultFont", 11, "bold")).grid(
            row=0, column=0, columnspan=2, sticky="w", pady=(0, 12))

        for row, (key, label) in enumerate((("name", "Name *"), ("kind", "Kind"), ("path", "File / path")), start=1):
            ttk.Label(frame, text=label).grid(row=row, column=0, sticky="nw", pady=6, padx=(0, 10))
            if key == "kind":
                ttk.Combobox(frame, textvariable=self.detail_vars[key], values=list(NODE_KINDS),
                             state="readonly", width=48).grid(row=row, column=1, sticky="ew", pady=6)
            else:
                ttk.Entry(frame, textvariable=self.detail_vars[key]).grid(
                    row=row, column=1, sticky="ew", pady=6)

        ttk.Label(frame, text="Description").grid(row=4, column=0, sticky="nw", pady=6, padx=(0, 10))
        self.detail_desc = ScrolledText(frame, height=10, wrap="word")
        self.detail_desc.grid(row=4, column=1, sticky="nsew", pady=6)
        frame.rowconfigure(4, weight=1)

        self.full_path_var = tk.StringVar(value="—")
        ttk.Label(frame, text="Full path").grid(row=5, column=0, sticky="nw", pady=6, padx=(0, 10))
        ttk.Label(frame, textvariable=self.full_path_var, wraplength=680,
                  foreground="#555555").grid(row=5, column=1, sticky="w", pady=6)

        actions = ttk.Frame(frame)
        actions.grid(row=6, column=0, columnspan=2, sticky="e", pady=(12, 0))
        ttk.Button(actions, text="Reload Fields", command=self.refresh_detail).pack(side="left")
        ttk.Button(actions, text="Save Changes", command=self.save_detail).pack(side="left", padx=(8, 0))
        return frame

    def _build_entries_tab(self, parent) -> ttk.Frame:
        frame = ttk.Frame(parent, padding=12)
        frame.columnconfigure(0, weight=1)
        frame.rowconfigure(1, weight=1)

        top = ttk.Frame(frame)
        top.grid(row=0, column=0, sticky="ew", pady=(0, 8))
        ttk.Label(top, text="Entries for selected module").grid(row=0, column=0, sticky="w")
        ttk.Checkbutton(top, text="Include child modules",
                        variable=self.include_children,
                        command=self.refresh_entries).grid(row=0, column=1, padx=(16, 0))

        list_frame = ttk.Frame(frame)
        list_frame.grid(row=1, column=0, sticky="nsew")
        list_frame.columnconfigure(0, weight=1)
        list_frame.rowconfigure(0, weight=1)
        columns = ("num", "type", "title", "status", "table", "columns", "linked")
        self.entry_tree = ttk.Treeview(list_frame, columns=columns, show="headings",
                                       selectmode="browse")
        for key, text, width in (
            ("num", "#", 44), ("type", "Type", 110), ("title", "Title", 300),
            ("status", "Status", 100), ("table", "Source table", 150),
            ("columns", "Columns", 240), ("linked", "Linked module", 180),
        ):
            self.entry_tree.heading(key, text=text)
            self.entry_tree.column(key, width=width,
                                   anchor="center" if key == "num" else "w",
                                   stretch=key in ("title", "columns"))
        self.entry_tree.grid(row=0, column=0, sticky="nsew")
        scroll = ttk.Scrollbar(list_frame, orient="vertical", command=self.entry_tree.yview)
        scroll.grid(row=0, column=1, sticky="ns")
        self.entry_tree.configure(yscrollcommand=scroll.set)
        self.entry_tree.bind("<Double-1>", lambda _event: self.edit_entry())

        actions = ttk.Frame(frame)
        actions.grid(row=2, column=0, sticky="e", pady=(8, 0))
        ttk.Button(actions, text="Add Entry", command=self.add_entry).pack(side="left")
        ttk.Button(actions, text="Edit", command=self.edit_entry).pack(side="left", padx=(6, 0))
        ttk.Button(actions, text="Delete", command=self.delete_entry).pack(side="left", padx=(6, 0))
        return frame

    def _build_links_tab(self, parent) -> ttk.Frame:
        frame = ttk.Frame(parent, padding=12)
        frame.columnconfigure(0, weight=1)
        frame.rowconfigure(1, weight=1)
        ttk.Label(frame, text="Connections involving the selected module").grid(
            row=0, column=0, sticky="w", pady=(0, 8))

        list_frame = ttk.Frame(frame)
        list_frame.grid(row=1, column=0, sticky="nsew")
        list_frame.columnconfigure(0, weight=1)
        list_frame.rowconfigure(0, weight=1)
        columns = ("num", "source", "relation", "target", "table", "columns", "note")
        self.link_tree = ttk.Treeview(list_frame, columns=columns, show="headings",
                                      selectmode="browse")
        for key, text, width in (
            ("num", "#", 44), ("source", "From", 200), ("relation", "Relation", 120),
            ("target", "To", 200), ("table", "Table", 160), ("columns", "Columns", 230),
            ("note", "Note", 280),
        ):
            self.link_tree.heading(key, text=text)
            self.link_tree.column(key, width=width,
                                  anchor="center" if key == "num" else "w",
                                  stretch=key == "note")
        self.link_tree.grid(row=0, column=0, sticky="nsew")
        scroll = ttk.Scrollbar(list_frame, orient="vertical", command=self.link_tree.yview)
        scroll.grid(row=0, column=1, sticky="ns")
        self.link_tree.configure(yscrollcommand=scroll.set)
        self.link_tree.bind("<Double-1>", lambda _event: self.edit_link())

        actions = ttk.Frame(frame)
        actions.grid(row=2, column=0, sticky="e", pady=(8, 0))
        ttk.Button(actions, text="Add Connection", command=self.add_link).pack(side="left")
        ttk.Button(actions, text="Edit", command=self.edit_link).pack(side="left", padx=(6, 0))
        ttk.Button(actions, text="Delete", command=self.delete_link).pack(side="left", padx=(6, 0))
        return frame

    def _build_report_tab(self, parent) -> ttk.Frame:
        frame = ttk.Frame(parent, padding=12)
        frame.columnconfigure(0, weight=1)
        frame.rowconfigure(1, weight=1)
        ttk.Label(frame, text="Markdown snapshot of the whole map").grid(
            row=0, column=0, sticky="w", pady=(0, 8))
        self.report_text = ScrolledText(frame, wrap="word", height=18)
        self.report_text.grid(row=1, column=0, sticky="nsew")
        actions = ttk.Frame(frame)
        actions.grid(row=2, column=0, sticky="e", pady=(8, 0))
        ttk.Button(actions, text="Refresh", command=self.refresh_report).pack(side="left")
        ttk.Button(actions, text="Copy", command=self.copy_report).pack(side="left", padx=(6, 0))
        ttk.Button(actions, text="Export Markdown", command=self.export_report).pack(side="left", padx=(6, 0))
        return frame

    def _build_help_tab(self, parent) -> ttk.Frame:
        frame = ttk.Frame(parent, padding=12)
        frame.columnconfigure(0, weight=1)
        frame.rowconfigure(0, weight=1)
        text = ScrolledText(frame, wrap="word", height=18)
        text.grid(row=0, column=0, sticky="nsew")
        text.insert("1.0", HELP_TEXT.format(path=self.store.path))
        text.configure(state="disabled")
        return frame

    # -- refresh helpers ---------------------------------------------
    @staticmethod
    def _set_text(widget: ScrolledText, value: str) -> None:
        widget.configure(state="normal")
        widget.delete("1.0", "end")
        widget.insert("1.0", value)
        widget.configure(state="disabled")

    def _clear_search(self) -> None:
        self.search_var.set("")
        self.refresh_tree()

    def refresh_all(self, select_id: str | None = None) -> None:
        if select_id is not None:
            self.selected_node_id = select_id
            self._reveal_node(select_id)
        self._index_modules()
        self.refresh_tree()
        self.refresh_detail()
        self.refresh_entries()
        self.refresh_links()
        self.refresh_report()
        self.update_status()

    def _index_modules(self) -> None:
        self._module_labels = {}
        self._module_ids = {}
        for node in self.store.nodes():
            label = f"{self.store.path_of(node)} ({node['kind']})"
            self._module_labels[node["id"]] = label
            self._module_ids[label] = node["id"]

    def _on_tree_open(self, _event=None) -> None:
        if self.search_var.get().strip():
            return
        item = self.tree.focus()
        if item:
            self._expanded_node_ids.add(item)

    def _on_tree_close(self, _event=None) -> None:
        if self.search_var.get().strip():
            return
        item = self.tree.focus()
        if item:
            self._expanded_node_ids.discard(item)

    def _reveal_node(self, node_id: str | None) -> None:
        if not node_id:
            return
        cursor = self.store.by_id(node_id)
        while cursor is not None:
            parent_id = cursor.get("parent_id")
            if parent_id:
                self._expanded_node_ids.add(str(parent_id))
            cursor = self.store.by_id(parent_id) if parent_id else None
        node = self.store.by_id(node_id)
        if node is not None and self.store.children(node["id"]):
            self._expanded_node_ids.add(node["id"])

    def refresh_tree(self) -> None:
        yview = self.tree.yview()
        xview = self.tree.xview()
        for item in self.tree.get_children():
            self.tree.delete(item)

        query = self.search_var.get().strip().lower()
        if not query and not self._expansion_initialised:
            parents_with_children = {
                str(node.get("parent_id"))
                for node in self.store.data["nodes"]
                if node.get("parent_id")
            }
            self._expanded_node_ids = {
                node["id"] for node in self.store.nodes()
                if self.store.depth(node) < 2 and node["id"] in parents_with_children
            }
            self._expansion_initialised = True
        visible: set[str] | None = None
        if query:
            visible = set()
            for node in self.store.nodes():
                haystack = " ".join(str(node.get(key, "")) for key in
                                    ("name", "kind", "path", "description")).lower()
                entry_titles = " ".join(
                    str(entry.get("title", ""))
                    for entry in self.store.entries_for(node["id"])
                ).lower()
                if query in haystack or query in entry_titles:
                    cursor = node
                    while cursor is not None and cursor["id"] not in visible:
                        visible.add(cursor["id"])
                        cursor = self.store.by_id(cursor.get("parent_id")) if cursor.get("parent_id") else None

        counter = [0]

        def add_children(parent_id: str | None, parent_iid: str) -> None:
            for node in self.store.children(parent_id):
                if visible is not None and node["id"] not in visible:
                    continue
                counter[0] += 1
                iid = self.tree.insert(parent_iid, "end", iid=node["id"],
                                       text=node["name"],
                                       values=(counter[0], node["kind"]))
                self.tree.item(iid, open=bool(query) or node["id"] in self._expanded_node_ids)
                add_children(node["id"], iid)

        for root in self.store.children(None):
            if visible is not None and root["id"] not in visible:
                continue
            counter[0] += 1
            iid = self.tree.insert("", "end", iid=root["id"], text=root["name"],
                                   values=(counter[0], root["kind"]))
            self.tree.item(iid, open=bool(query) or iid in self._expanded_node_ids)
            add_children(root["id"], iid)

        nodes_without_parent = [node for node in self.store.nodes()
                                if node.get("parent_id") and
                                self.store.by_id(node["parent_id"]) is None]
        for node in nodes_without_parent:
            if visible is not None and node["id"] not in visible:
                continue
            counter[0] += 1
            self.tree.insert("", "end", iid=node["id"], text=node["name"],
                             values=(counter[0], node["kind"]))

        if self.selected_node_id and self.tree.exists(self.selected_node_id):
            self.tree.selection_set(self.selected_node_id)
            self.tree.focus(self.selected_node_id)
            self.tree.see(self.selected_node_id)
        elif not query:
            self.tree.yview_moveto(yview[0])
            self.tree.xview_moveto(xview[0])

    def _on_tree_select(self, _event=None) -> None:
        selection = self.tree.selection()
        if not selection:
            return
        self.selected_node_id = selection[0]
        self.refresh_detail()
        self.refresh_entries()
        self.refresh_links()

    def refresh_detail(self) -> None:
        node = self.store.by_id(self.selected_node_id or "")
        if node is None:
            for var in self.detail_vars.values():
                var.set("")
            self.detail_desc.configure(state="normal")
            self.detail_desc.delete("1.0", "end")
            self.detail_desc.configure(state="disabled")
            self.full_path_var.set("—")
            return
        for key, var in self.detail_vars.items():
            var.set(str(node.get(key, "")))
        self.detail_desc.configure(state="normal")
        self.detail_desc.delete("1.0", "end")
        self.detail_desc.insert("1.0", str(node.get("description", "")))
        self.detail_desc.configure(state="disabled")
        self.full_path_var.set(self.store.path_of(node))

    def _entry_module_ids(self) -> list[str]:
        if not self.selected_node_id:
            return []
        ids = [self.selected_node_id]
        if self.include_children.get():
            pending = [self.selected_node_id]
            while pending:
                current = pending.pop()
                for child in self.store.children(current):
                    ids.append(child["id"])
                    pending.append(child["id"])
        return ids

    def refresh_entries(self) -> None:
        for item in self.entry_tree.get_children():
            self.entry_tree.delete(item)
        module_ids = set(self._entry_module_ids())
        entries = sorted(
            (entry for entry in self.store.data["entries"] if entry.get("node_id") in module_ids),
            key=lambda entry: (str(entry.get("type", "")), str(entry.get("title", ""))),
        )
        for number, entry in enumerate(entries, start=1):
            linked = self.store.by_id(entry.get("linked_node_id") or "")
            self.entry_tree.insert(
                "", "end", iid=entry["id"],
                values=(number, entry.get("type", ""), entry.get("title", ""),
                        entry.get("status", ""), entry.get("target_table") or "—",
                        ", ".join(entry.get("target_columns", [])) or "—",
                        linked["name"] if linked else "—"),
            )

    def refresh_links(self) -> None:
        for item in self.link_tree.get_children():
            self.link_tree.delete(item)
        links = self.store.links_for(self.selected_node_id or "")
        for number, link in enumerate(links, start=1):
            source = self.store.by_id(link.get("from_node_id") or "")
            target = self.store.by_id(link.get("to_node_id") or "")
            self.link_tree.insert(
                "", "end", iid=link["id"],
                values=(number, source["name"] if source else "—",
                        link.get("relation", ""), target["name"] if target else "—",
                        link.get("table") or "—",
                        ", ".join(link.get("columns", [])) or "—",
                        link.get("note", "")),
            )

    def refresh_report(self) -> None:
        self._set_text(self.report_text, self.store.report())

    def update_status(self) -> None:
        nodes, entries, links = self.store.counts()
        self.status_var.set(
            f"Modules: {nodes} | Entries: {entries} | Connections: {links} | "
            f"Saved: {self.store.path}"
        )

    # -- actions ------------------------------------------------------
    def _require_selection(self) -> bool:
        if self.selected_node_id and self.store.by_id(self.selected_node_id):
            return True
        messagebox.showinfo(APP_NAME, "Select a module in the tree first.")
        return False

    def _save_and_refresh(self, message: str, select_id: str | None = None) -> None:
        self.store.save()
        self.refresh_all(select_id or self.selected_node_id)
        self.status_var.set(message + "  |  " + self.status_var.get().split("  |  ")[-1])

    def add_child(self) -> None:
        parent_id = self.selected_node_id if self._require_selection() else None
        dialog = FieldDialog(self, "Add child module", [
            dict(key="name", label="Name", type="entry", required=True),
            dict(key="kind", label="Kind", type="combo", options=list(NODE_KINDS)),
            dict(key="path", label="File / path", type="entry"),
            dict(key="description", label="Description", type="text", height=4),
        ], initial={"kind": "Tab"})
        self.wait_window(dialog)
        if dialog.result is None:
            return
        try:
            node_id = self.store.add_node(parent_id, **dialog.result)
            self._save_and_refresh("Child module added.", node_id)
            self._offer_implementation(node_id)
        except ValidationError as exc:
            messagebox.showerror(APP_NAME, str(exc))

    def add_sibling(self) -> None:
        if not self._require_selection():
            return
        node = self.store.by_id(self.selected_node_id)
        dialog = FieldDialog(self, "Add sibling module", [
            dict(key="name", label="Name", type="entry", required=True),
            dict(key="kind", label="Kind", type="combo", options=list(NODE_KINDS)),
            dict(key="path", label="File / path", type="entry"),
            dict(key="description", label="Description", type="text", height=4),
        ], initial={"kind": node["kind"]})
        self.wait_window(dialog)
        if dialog.result is None:
            return
        try:
            node_id = self.store.add_node(node.get("parent_id"), **dialog.result)
            self._save_and_refresh("Sibling module added.", node_id)
            self._offer_implementation(node_id)
        except ValidationError as exc:
            messagebox.showerror(APP_NAME, str(exc))

    def edit_node(self) -> None:
        if not self._require_selection():
            return
        node = self.store.by_id(self.selected_node_id)
        dialog = FieldDialog(self, "Edit module", [
            dict(key="name", label="Name", type="entry", required=True),
            dict(key="kind", label="Kind", type="combo", options=list(NODE_KINDS)),
            dict(key="path", label="File / path", type="entry"),
            dict(key="description", label="Description", type="text", height=5),
        ], initial=node)
        self.wait_window(dialog)
        if dialog.result is None:
            return
        try:
            self.store.update_node(node["id"], **dialog.result)
            self._save_and_refresh("Module updated.", node["id"])
            self._offer_implementation(node["id"])
        except ValidationError as exc:
            messagebox.showerror(APP_NAME, str(exc))

    def save_detail(self) -> None:
        if not self._require_selection():
            return
        values = {key: var.get() for key, var in self.detail_vars.items()}
        values["description"] = self.detail_desc.get("1.0", "end-1c")
        try:
            self.store.update_node(self.selected_node_id, **values)
            self._save_and_refresh("Module details saved.", self.selected_node_id)
            self._offer_implementation(self.selected_node_id)
        except (ValidationError, ValueError) as exc:
            messagebox.showerror(APP_NAME, str(exc))

    def delete_node(self) -> None:
        if not self._require_selection():
            return
        node = self.store.by_id(self.selected_node_id)
        if not messagebox.askyesno(
            APP_NAME,
            f"Delete '{node['name']}' and all of its children, entries and connections?",
        ):
            return
        count = self.store.delete_node(node["id"])
        self.selected_node_id = None
        self._save_and_refresh(f"Deleted {count} module(s).")

    def move_node(self, direction: int) -> None:
        if not self._require_selection():
            return
        if self.store.move_node(self.selected_node_id, direction):
            self._save_and_refresh("Module order updated.", self.selected_node_id)

    def _module_choices(self) -> list[str]:
        return ["(none)"] + [self._module_labels[node_id]
                             for node_id in sorted(self._module_labels,
                                                   key=lambda key: self.store.path_of(self.store.by_id(key)))]

    def _entry_dialog(self, entry: dict | None = None) -> None:
        linked_initial = "(none)"
        if entry and entry.get("linked_node_id") in self._module_labels:
            linked_initial = self._module_labels[entry["linked_node_id"]]
        dialog = FieldDialog(self, "Entry" if entry is None else "Edit entry", [
            dict(key="type", label="Type", type="combo", options=list(ENTRY_TYPES)),
            dict(key="title", label="Title", type="entry", required=True),
            dict(key="status", label="Status", type="combo", options=list(ENTRY_STATUSES)),
            dict(key="details", label="Details", type="text", height=6),
            dict(key="target_table", label="Source table", type="entry"),
            dict(key="target_columns", label="Columns (comma separated)", type="entry"),
            dict(key="linked_module", label="Linked module", type="combo",
                 options=self._module_choices()),
            dict(key="author", label="Author", type="entry"),
        ], initial={
            "type": entry.get("type", "Feature") if entry else "Feature",
            "title": entry.get("title", "") if entry else "",
            "status": entry.get("status", "Planned") if entry else "Planned",
            "details": entry.get("details", "") if entry else "",
            "target_table": entry.get("target_table", "") if entry else "",
            "target_columns": ", ".join(entry.get("target_columns", [])) if entry else "",
            "linked_module": linked_initial,
            "author": entry.get("author", "") if entry else "",
        })
        self.wait_window(dialog)
        if dialog.result is None:
            return
        values = dict(dialog.result)
        label = values.pop("linked_module")
        values["linked_node_id"] = None if label == "(none)" else self._module_ids.get(label)
        try:
            if entry is None:
                entry_id = self.store.add_entry(self.selected_node_id, **values)
                self._save_and_refresh("Entry added.")
                self._offer_implementation(self.selected_node_id, entry_id)
            else:
                self.store.update_entry(entry["id"], **values)
                self._save_and_refresh("Entry updated.")
                self._offer_implementation(self.selected_node_id, entry["id"])
        except ValidationError as exc:
            messagebox.showerror(APP_NAME, str(exc))

    def add_entry(self) -> None:
        if self._require_selection():
            self._entry_dialog()

    def edit_entry(self) -> None:
        selection = self.entry_tree.selection()
        if not selection:
            messagebox.showinfo(APP_NAME, "Select an entry to edit.")
            return
        entry = next((item for item in self.store.data["entries"]
                      if item["id"] == selection[0]), None)
        if entry is not None:
            self._entry_dialog(entry)

    def delete_entry(self) -> None:
        selection = self.entry_tree.selection()
        if not selection:
            messagebox.showinfo(APP_NAME, "Select an entry to delete.")
            return
        if not messagebox.askyesno(APP_NAME, "Delete the selected entry?"):
            return
        for entry_id in selection:
            self.store.delete_entry(entry_id)
        self._save_and_refresh("Entry deleted.")

    def _link_dialog(self, link: dict | None = None) -> None:
        choices = self._module_choices()
        source = self._module_labels.get((link or {}).get("from_node_id"), "(none)")
        target = self._module_labels.get((link or {}).get("to_node_id"), "(none)")
        dialog = FieldDialog(self, "Connection" if link is None else "Edit connection", [
            dict(key="from_node_id", label="From module", type="combo", options=choices),
            dict(key="relation", label="Relation", type="combo", options=list(LINK_RELATIONS)),
            dict(key="to_node_id", label="To module", type="combo", options=choices),
            dict(key="table", label="Table", type="entry"),
            dict(key="columns", label="Columns (comma separated)", type="entry"),
            dict(key="note", label="Note", type="text", height=4),
        ], initial={
            "from_node_id": source if source in choices else "(none)",
            "relation": link.get("relation", "connected to") if link else "connected to",
            "to_node_id": target if target in choices else "(none)",
            "table": link.get("table", "") if link else "",
            "columns": ", ".join(link.get("columns", [])) if link else "",
            "note": link.get("note", "") if link else "",
        })
        self.wait_window(dialog)
        if dialog.result is None:
            return
        values = dict(dialog.result)
        for key in ("from_node_id", "to_node_id"):
            values[key] = self._module_ids.get(values[key])
        try:
            if link is None:
                self.store.add_link(**values)
                self._save_and_refresh("Connection added.")
            else:
                self.store.update_link(link["id"], **values)
                self._save_and_refresh("Connection updated.")
        except ValidationError as exc:
            messagebox.showerror(APP_NAME, str(exc))

    def add_link(self) -> None:
        self._link_dialog()

    def edit_link(self) -> None:
        selection = self.link_tree.selection()
        if not selection:
            messagebox.showinfo(APP_NAME, "Select a connection to edit.")
            return
        link = next((item for item in self.store.data["links"]
                     if item["id"] == selection[0]), None)
        if link is not None:
            self._link_dialog(link)

    def delete_link(self) -> None:
        selection = self.link_tree.selection()
        if not selection:
            messagebox.showinfo(APP_NAME, "Select a connection to delete.")
            return
        if not messagebox.askyesno(APP_NAME, "Delete the selected connection?"):
            return
        for link_id in selection:
            self.store.delete_link(link_id)
        self._save_and_refresh("Connection deleted.")

    def copy_report(self) -> None:
        self.clipboard_clear()
        self.clipboard_append(self.report_text.get("1.0", "end-1c"))
        self.status_var.set("Report copied to clipboard.")

    def export_report(self) -> None:
        path = filedialog.asksaveasfilename(
            title="Export module map", defaultextension=".md",
            initialfile="noxradius-module-map.md",
            filetypes=[("Markdown", "*.md"), ("Text", "*.txt")],
        )
        if not path:
            return
        try:
            with open(path, "w", encoding="utf-8") as handle:
                handle.write(self.report_text.get("1.0", "end-1c"))
            self.status_var.set(f"Report exported to {path}")
        except OSError as exc:
            messagebox.showerror(APP_NAME, str(exc))

    # -- action buttons ----------------------------------------------
    def action_validate(self) -> None:
        try:
            self.store.validate()
        except ValidationError as exc:
            self.status_var.set("Validation failed.")
            messagebox.showerror(APP_NAME, f"Map validation failed:\n{exc}")
            return
        nodes, entries, links = self.store.counts()
        message = (
            f"Valid map: {nodes} modules, {entries} entries, "
            f"{links} connections | Problems: 0"
        )
        self.status_var.set(message)
        messagebox.showinfo(APP_NAME, message)

    def action_export_report(self) -> None:
        self.refresh_report()
        self.export_report()

    def action_regenerate(self) -> None:
        confirmed = messagebox.askyesno(
            APP_NAME,
            "Regenerate the full module map from the repository inventory?\n\n"
            "Existing modules, entries and connections are preserved. Canonical "
            "project order will be reapplied. No migration, PHP source or "
            "database record will be changed.",
        )
        if not confirmed:
            return

        self.status_var.set("Regenerating map...")
        self.update_idletasks()
        try:
            scripts_dir = PROJECT_ROOT / "scripts"
            if str(scripts_dir) not in sys.path:
                sys.path.insert(0, str(scripts_dir))
            from build_full_module_map import build

            output = io.StringIO()
            with contextlib.redirect_stdout(output):
                build(self.store.path)
            self.store.load()
        except (OSError, ValueError, ValidationError) as exc:
            self.status_var.set("Regenerate failed.")
            messagebox.showerror(APP_NAME, f"Could not regenerate the map:\n{exc}")
            return

        self.refresh_all()
        nodes, entries, links = self.store.counts()
        message = (
            f"Map regenerated: {nodes} modules, {entries} entries, "
            f"{links} connections"
        )
        self.status_var.set(message)
        detail = output.getvalue().strip()
        messagebox.showinfo(
            APP_NAME,
            message + ("\n\n" + detail if detail else "")
            + "\n\nExisting modules, entries and connections were preserved.",
        )

    def action_run_tests(self) -> None:
        tests_dir = PROJECT_ROOT / "tests"
        python_scripts = sorted(tests_dir.glob("test_*.py"))
        php_scripts = sorted(tests_dir.glob("test_*.php"))
        if not python_scripts and not php_scripts:
            messagebox.showinfo(APP_NAME, "No test files found in tests/.")
            return

        php_cli = find_php_cli() if php_scripts else None
        total = len(python_scripts) + len(php_scripts)
        self.status_var.set(f"Running {total} test file(s)...")
        self.update_idletasks()
        results: list[str] = []
        failures: list[str] = []

        def run_script(command: list[str], script: Path) -> bool:
            try:
                completed = subprocess.run(
                    command,
                    cwd=str(PROJECT_ROOT),
                    capture_output=True,
                    text=True,
                    encoding="utf-8",
                    errors="replace",
                    timeout=120,
                )
            except (OSError, subprocess.SubprocessError) as exc:
                results.append(f"ERROR {script.name}: {exc}")
                failures.append(f"{script.name}: {exc}")
                return False
            if completed.returncode == 0:
                results.append(f"PASS  {script.name}")
                return True
            detail = (completed.stderr or completed.stdout).strip()
            results.append(f"FAIL  {script.name} (exit {completed.returncode})")
            failures.append(
                f"{script.name} (exit {completed.returncode})\n{detail}"
            )
            return False

        python_passed = sum(
            run_script([sys.executable, str(script)], script)
            for script in python_scripts
        )
        php_passed = 0
        if php_scripts:
            if php_cli is None:
                results.append("SKIP  PHP test scripts (no PHP CLI found)")
            else:
                php_passed = sum(
                    run_script([str(php_cli), str(script)], script)
                    for script in php_scripts
                )

        parts = [f"Python tests: {python_passed}/{len(python_scripts)} file(s) passed."]
        if php_scripts:
            if php_cli is None:
                parts.append("PHP tests: skipped (no PHP CLI found).")
            else:
                parts.append(f"PHP tests: {php_passed}/{len(php_scripts)} file(s) passed.")
        summary = " ".join(parts)
        self.status_var.set(summary)
        output = summary + "\n\n" + "\n".join(results)
        if php_cli is not None:
            output += f"\n\nPHP CLI: {php_cli}"
        if failures:
            messagebox.showerror(APP_NAME, output + "\n\n" + "\n\n".join(failures))
        else:
            messagebox.showinfo(APP_NAME, output)

    # -- implementation workflow -------------------------------------
    def _offer_implementation(self, node_id: str | None,
                              entry_id: str | None = None) -> None:
        if not node_id:
            return
        node = self.store.by_id(node_id)
        if node is None:
            return
        entry = next((item for item in self.store.data["entries"]
                      if item.get("id") == entry_id), None)
        label = (
            f"feature '{entry.get('title')}'" if entry
            else f"module '{node.get('name')}'"
        )
        if messagebox.askyesno(
            APP_NAME,
            f"Detected new or updated {label}.\n\n"
            "Generate an AI implementation command now?",
        ):
            self.action_implement(node_id=node_id, entry_id=entry_id,
                                  mark_in_progress=True)

    def _implementation_target(self, node_id: str | None = None,
                               entry_id: str | None = None):
        entry = None
        if entry_id:
            entry = next((item for item in self.store.data["entries"]
                          if item.get("id") == entry_id), None)
            if entry is not None:
                return str(entry["node_id"]), entry

        if node_id is None:
            if not self._require_selection():
                return None, None
            node_id = self.selected_node_id

        entries = [
            item for item in self.store.entries_for(node_id)
            if item.get("type") in ("Feature", "Idea", "Bug Fix")
        ]
        if not entries:
            return str(node_id), None
        if len(entries) == 1:
            return str(node_id), entries[0]

        labels = [
            f"{item.get('type', '')}: {item.get('title', '')} "
            f"({item.get('status', '')})"
            for item in entries
        ]
        module_only = "(module only — no specific feature)"
        dialog = FieldDialog(self, "Choose what to implement", [
            dict(key="target", label="Target", type="combo",
                 options=labels + [module_only], required=True),
        ])
        self.wait_window(dialog)
        if dialog.result is None:
            return None, None
        label = dialog.result["target"]
        if label == module_only:
            return str(node_id), None
        return str(node_id), entries[labels.index(label)]

    def action_implement(self, node_id: str | None = None,
                         entry_id: str | None = None,
                         mark_in_progress: bool = False) -> None:
        target_node_id, entry = self._implementation_target(node_id, entry_id)
        if not target_node_id:
            return
        try:
            prompt = build_prompt(
                self.store,
                node_id=target_node_id,
                entry_id=entry["id"] if entry else None,
            )
        except (OSError, ValueError, ValidationError) as exc:
            messagebox.showerror(APP_NAME, str(exc))
            return

        callback = None
        if entry:
            callback = lambda: self._mark_in_progress(entry)
            if mark_in_progress:
                callback()

        ImplementationDialog(
            self,
            prompt,
            callback,
            node=self.store.by_id(target_node_id),
            entry=entry,
        )
        self.status_var.set("AI implementation command generated.")

    def _mark_in_progress(self, entry: dict | None = None) -> None:
        if entry is None:
            _node_id, entry = self._implementation_target()
        if not entry:
            messagebox.showinfo(APP_NAME, "Select a feature entry first.")
            return
        try:
            self.store.update_entry(entry["id"], status="In Progress")
            self.store.save()
        except (OSError, ValueError, ValidationError) as exc:
            messagebox.showerror(APP_NAME, str(exc))
            return
        self.refresh_all(str(entry["node_id"]))
        self.status_var.set(f"Marked '{entry['title']}' as In Progress.")

    def record_result(self) -> None:
        node_id, entry = self._implementation_target()
        if not node_id:
            return
        node = self.store.by_id(node_id)
        default_title = (
            f"Implemented: {entry['title']}" if entry
            else f"Implemented: {node['name'] if node else node_id}"
        )
        dialog = FieldDialog(self, "Record implementation result", [
            dict(key="title", label="Change log title", type="entry",
                 required=True),
            dict(key="status", label="Feature status", type="combo",
                 options=list(ENTRY_STATUSES)),
            dict(key="summary", label="Implementation summary", type="text",
                 height=5, required=True),
            dict(key="files", label="Files changed (comma separated)", type="entry"),
            dict(key="migration", label="Migration / schema change", type="entry"),
            dict(key="tests", label="Tests performed", type="entry"),
            dict(key="docs", label="Documentation created", type="entry"),
        ], initial={"title": default_title, "status": "Done"})
        self.wait_window(dialog)
        if dialog.result is None:
            return
        values = dialog.result
        try:
            change_id = record_implementation(
                self.store,
                node_id=node_id,
                entry_id=entry["id"] if entry else None,
                title=values["title"],
                status=values["status"],
                summary=values["summary"],
                files=values["files"],
                migration=values["migration"] or "none",
                tests=values["tests"],
                docs=values["docs"],
            )
            self.store.save()
        except (OSError, ValueError, ValidationError) as exc:
            messagebox.showerror(APP_NAME, str(exc))
            return
        self.refresh_all(node_id)
        self.status_var.set(f"Implementation recorded as change log {change_id}.")
        messagebox.showinfo(
            APP_NAME,
            f"Implementation recorded as change log {change_id}.\n\n"
            "The module tree, entries and Markdown report now include the audit record.",
        )


def run_gui(data_path=None) -> None:
    """Launch the desktop application."""

    app = ModuleMapperApp(data_path)
    app.mainloop()
