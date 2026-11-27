from __future__ import annotations

import os
import subprocess
import sys
import tkinter as tk
from pathlib import Path
from tkinter import filedialog, messagebox, simpledialog, ttk
from tkinter.scrolledtext import ScrolledText

from . import config
from .cards import CardTableNavigator, build_cards
from .service import BlueprintService


def open_path(path: str | Path) -> None:
    target = Path(path)
    if not target.exists():
        raise FileNotFoundError(f"Path not found: {target}")

    if sys.platform.startswith("win"):
        os.startfile(str(target))  # type: ignore[attr-defined]
    elif sys.platform == "darwin":
        subprocess.Popen(["open", str(target)])
    else:
        subprocess.Popen(["xdg-open", str(target)])


class BlueprintApp(tk.Tk):
    def __init__(self) -> None:
        super().__init__()
        self.service = BlueprintService()
        self.manifest: dict | None = None
        self.spec_entries: list[dict] = []
        self.card_navigator: CardTableNavigator | None = None
        self.current_spec_path: Path | None = None
        self.current_brief_path: Path | None = None
        self.current_brief = ""

        self.spec_name_var = tk.StringVar(value="")
        self.card_title_var = tk.StringVar(value="Project snapshot")
        self.card_subtitle_var = tk.StringVar(value="")
        self.card_position_var = tk.StringVar(value="0 / 0")
        self.status_var = tk.StringVar(value="Ready")

        self.title("NoxRadius Blueprint Studio")
        self.geometry("1180x760")
        self.minsize(940, 640)

        self._build_ui()
        self.refresh_specs()
        self.refresh_project(silent=True)

    def _build_ui(self) -> None:
        main = ttk.Frame(self, padding=(8, 8, 8, 4))
        main.pack(fill="both", expand=True)

        left = ttk.Frame(main, width=300)
        left.pack(side="left", fill="y", padx=(0, 8))

        spec_header = ttk.Frame(left)
        spec_header.pack(fill="x", pady=(0, 4))
        ttk.Label(
            spec_header,
            text="Feature specs",
            font=("Segoe UI", 10, "bold"),
        ).pack(side="left", fill="x", expand=True)
        ttk.Button(spec_header, text="‹", width=3, command=self.previous_spec).pack(side="left")
        ttk.Button(spec_header, text="›", width=3, command=self.next_spec).pack(
            side="left", padx=(4, 0)
        )

        tree_frame = ttk.Frame(left)
        tree_frame.pack(fill="both", expand=True)
        self.spec_tree = ttk.Treeview(
            tree_frame,
            columns=("num", "spec", "status"),
            show="headings",
            selectmode="browse",
        )
        self.spec_tree.heading("num", text="#")
        self.spec_tree.heading("spec", text="Spec")
        self.spec_tree.heading("status", text="Status")
        self.spec_tree.column("num", width=38, anchor="center", stretch=False)
        self.spec_tree.column("spec", width=170, anchor="w")
        self.spec_tree.column("status", width=74, anchor="w", stretch=False)
        self.spec_tree.bind("<<TreeviewSelect>>", self.on_select_spec)

        spec_scroll = ttk.Scrollbar(
            tree_frame, orient="vertical", command=self.spec_tree.yview
        )
        self.spec_tree.configure(yscrollcommand=spec_scroll.set)
        self.spec_tree.pack(side="left", fill="both", expand=True)
        spec_scroll.pack(side="right", fill="y")

        actions = ttk.Frame(left)
        actions.pack(fill="x", pady=(6, 0))
        ttk.Button(actions, text="New spec", command=self.new_spec).pack(fill="x", pady=2)
        ttk.Button(actions, text="Refresh list", command=self.refresh_specs).pack(fill="x", pady=2)
        ttk.Button(actions, text="Open specs folder", command=self.open_specs_folder).pack(
            fill="x", pady=2
        )

        right = ttk.Frame(main)
        right.pack(side="right", fill="both", expand=True)

        nav = ttk.Frame(right)
        nav.pack(fill="x", pady=(0, 6))
        ttk.Button(nav, text="‹ Previous", command=self.previous_card).pack(side="left")
        ttk.Label(
            nav,
            textvariable=self.card_position_var,
            font=("Segoe UI", 9, "bold"),
        ).pack(side="left", padx=10)
        ttk.Button(nav, text="Next ›", command=self.next_card).pack(side="left")
        ttk.Label(nav, text="Use arrows to switch cards").pack(side="right")

        notebook = ttk.Notebook(right)
        notebook.pack(fill="both", expand=True)

        card_tab = ttk.Frame(notebook, padding=8)
        spec_tab = ttk.Frame(notebook, padding=8)
        brief_tab = ttk.Frame(notebook, padding=8)
        project_tab = ttk.Frame(notebook, padding=8)
        notebook.add(card_tab, text="Card Tables")
        notebook.add(spec_tab, text="Feature spec")
        notebook.add(brief_tab, text="AI brief")
        notebook.add(project_tab, text="Raw snapshot")

        self._build_card_tab(card_tab)
        self._build_spec_tab(spec_tab)
        self._build_brief_tab(brief_tab)
        self._build_project_tab(project_tab)

        ttk.Label(
            self,
            textvariable=self.status_var,
            relief="sunken",
            anchor="w",
            padding=(6, 3),
        ).pack(side="bottom", fill="x")

    def _build_card_tab(self, parent: ttk.Frame) -> None:
        self.card_frame = ttk.LabelFrame(parent, padding=10)
        self.card_frame.pack(fill="both", expand=True)

        ttk.Label(
            self.card_frame,
            textvariable=self.card_title_var,
            font=("Segoe UI", 14, "bold"),
        ).pack(anchor="w")
        ttk.Label(
            self.card_frame,
            textvariable=self.card_subtitle_var,
            font=("Segoe UI", 9),
        ).pack(anchor="w", pady=(2, 8))

        table_frame = ttk.Frame(self.card_frame)
        table_frame.pack(fill="both", expand=True)

        self.card_tree = ttk.Treeview(table_frame, show="headings", selectmode="browse")
        card_y_scroll = ttk.Scrollbar(
            table_frame, orient="vertical", command=self.card_tree.yview
        )
        card_x_scroll = ttk.Scrollbar(
            table_frame, orient="horizontal", command=self.card_tree.xview
        )
        self.card_tree.configure(
            yscrollcommand=card_y_scroll.set,
            xscrollcommand=card_x_scroll.set,
        )
        self.card_tree.pack(side="left", fill="both", expand=True)
        card_y_scroll.pack(side="right", fill="y")
        card_x_scroll.pack(side="bottom", fill="x")

        ttk.Button(
            self.card_frame,
            text="Open related files",
            command=self.open_related_files,
        ).pack(anchor="w", pady=(8, 0))

    def _build_project_tab(self, parent: ttk.Frame) -> None:
        toolbar = ttk.Frame(parent)
        toolbar.pack(fill="x", pady=(0, 6))
        ttk.Button(toolbar, text="Refresh project blueprint", command=self.refresh_project).pack(
            side="left"
        )
        ttk.Button(toolbar, text="Open project.md", command=self.open_project_md).pack(
            side="left", padx=(6, 0)
        )
        ttk.Button(toolbar, text="Open project.json", command=self.open_project_json).pack(
            side="left", padx=(6, 0)
        )

        ttk.Label(parent, text=f"Project root: {config.PROJECT_ROOT}").pack(anchor="w", pady=(0, 6))

        self.project_text = ScrolledText(parent, wrap="word", height=20)
        self.project_text.pack(fill="both", expand=True)
        self.project_text.configure(state="disabled")

    def _build_spec_tab(self, parent: ttk.Frame) -> None:
        name_row = ttk.Frame(parent)
        name_row.pack(fill="x", pady=(0, 6))
        ttk.Label(name_row, text="Spec file:").pack(side="left")
        ttk.Entry(name_row, textvariable=self.spec_name_var, state="readonly").pack(
            side="left", fill="x", expand=True, padx=(6, 0)
        )

        self.editor = ScrolledText(parent, wrap="none", font=("Consolas", 10))
        self.editor.pack(fill="both", expand=True)

        toolbar = ttk.Frame(parent)
        toolbar.pack(fill="x", pady=(6, 0))
        ttk.Button(toolbar, text="Reload", command=self.load_selected_spec).pack(side="left")
        ttk.Button(toolbar, text="Save spec", command=self.save_spec).pack(side="left", padx=(6, 0))
        ttk.Button(toolbar, text="Generate AI brief", command=self.generate_brief).pack(
            side="left", padx=(6, 0)
        )
        self.force_var = tk.BooleanVar(value=False)
        ttk.Checkbutton(
            toolbar,
            text="Force incomplete spec",
            variable=self.force_var,
        ).pack(side="left", padx=(12, 0))

    def _build_brief_tab(self, parent: ttk.Frame) -> None:
        toolbar = ttk.Frame(parent)
        toolbar.pack(fill="x", pady=(0, 6))
        ttk.Button(toolbar, text="Copy output path", command=self.copy_brief_path).pack(side="left")
        ttk.Button(toolbar, text="Open generated brief", command=self.open_brief).pack(
            side="left", padx=(6, 0)
        )
        ttk.Button(toolbar, text="Open output folder", command=self.open_output_folder).pack(
            side="left", padx=(6, 0)
        )
        ttk.Button(toolbar, text="Save a copy as...", command=self.save_brief_copy).pack(
            side="left", padx=(6, 0)
        )

        self.brief_text = ScrolledText(parent, wrap="word", font=("Consolas", 10))
        self.brief_text.pack(fill="both", expand=True)

    def set_status(self, message: str) -> None:
        self.status_var.set(message)
        self.update_idletasks()

    def _rebuild_cards(self) -> None:
        if self.manifest is None:
            return
        cards = build_cards(self.manifest, self.spec_entries, self.current_brief_path)
        previous_key = self.card_navigator.current().key if self.card_navigator else None
        self.card_navigator = CardTableNavigator(cards)
        if previous_key is not None:
            for index, card in enumerate(cards):
                if card.key == previous_key:
                    self.card_navigator.goto(index)
                    break
        self._show_current_card()

    def _show_current_card(self) -> None:
        if self.card_navigator is None:
            return

        card = self.card_navigator.current()
        self.card_frame.configure(text=card.title)
        self.card_title_var.set(card.title)
        self.card_subtitle_var.set(card.subtitle)
        self.card_position_var.set(f"{self.card_navigator.position()} — {card.title}")

        column_ids = [f"c{index}" for index in range(len(card.columns))]
        self.card_tree.configure(columns=column_ids)
        for column_id, heading in zip(column_ids, card.columns):
            self.card_tree.heading(column_id, text=heading)
            width = 48 if heading == "#" else 170
            self.card_tree.column(column_id, width=width, anchor="w", stretch=heading != "#")

        self.card_tree.delete(*self.card_tree.get_children())
        for row in card.rows:
            values = list(row)
            if len(values) < len(column_ids):
                values.extend([""] * (len(column_ids) - len(values)))
            self.card_tree.insert("", "end", values=values[: len(column_ids)])

    def next_card(self) -> None:
        if self.card_navigator is None:
            return
        card = self.card_navigator.next()
        self._show_current_card()
        self.set_status(f"Showing {card.title}.")

    def previous_card(self) -> None:
        if self.card_navigator is None:
            return
        card = self.card_navigator.previous()
        self._show_current_card()
        self.set_status(f"Showing {card.title}.")

    def open_related_files(self) -> None:
        if self.card_navigator is None:
            return
        key = self.card_navigator.current().key
        if key == "specs":
            self.open_specs_folder()
        elif key == "brief":
            self.open_output_folder()
        else:
            self.open_project_md()

    def refresh_specs(self) -> None:
        previous = self.spec_name_var.get()
        self.spec_entries = self.service.list_specs()

        for item in self.spec_tree.get_children():
            self.spec_tree.delete(item)

        selected_index = 0
        for index, entry in enumerate(self.spec_entries):
            marker = "complete" if entry["complete"] else "incomplete"
            self.spec_tree.insert(
                "",
                "end",
                iid=str(index),
                values=(index + 1, entry["name"], marker),
            )
            if entry["name"] == previous:
                selected_index = index

        if self.spec_entries:
            self.select_spec_index(selected_index)
        else:
            self.current_spec_path = None
            self.spec_name_var.set("")

        self._rebuild_cards()
        self.set_status(f"{len(self.spec_entries)} feature spec(s) found.")

    def _selected_spec_index(self) -> int | None:
        selection = self.spec_tree.selection()
        if not selection:
            return None
        values = self.spec_tree.item(selection[0], "values")
        if not values:
            return None
        return int(values[0]) - 1

    def select_spec_index(self, index: int) -> None:
        if not self.spec_entries:
            return
        bounded = max(0, min(index, len(self.spec_entries) - 1))
        self.spec_tree.selection_set(str(bounded))
        self.spec_tree.focus(str(bounded))
        self.spec_tree.see(str(bounded))
        self.load_selected_spec()

    def previous_spec(self) -> None:
        if not self.spec_entries:
            return
        current = self._selected_spec_index()
        current = 0 if current is None else current
        self.select_spec_index((current - 1) % len(self.spec_entries))
        self.set_status("Previous feature spec selected.")

    def next_spec(self) -> None:
        if not self.spec_entries:
            return
        current = self._selected_spec_index()
        current = 0 if current is None else current
        self.select_spec_index((current + 1) % len(self.spec_entries))
        self.set_status("Next feature spec selected.")

    def on_select_spec(self, _event: tk.Event) -> None:
        self.load_selected_spec()

    def load_selected_spec(self) -> None:
        index = self._selected_spec_index()
        if index is None or index >= len(self.spec_entries):
            return

        entry = self.spec_entries[index]
        try:
            path, content, _ = self.service.read_feature(entry["path"])
        except Exception as exc:
            messagebox.showerror("Unable to load spec", str(exc))
            return

        self.current_spec_path = path
        self.spec_name_var.set(path.name)
        self.editor.delete("1.0", "end")
        self.editor.insert("1.0", content)
        self.set_status(f"Loaded {path.name}.")

    def new_spec(self) -> None:
        name = simpledialog.askstring("New feature spec", "Feature name:", parent=self)
        if name is None or not name.strip():
            return

        try:
            path = self.service.create_feature(name.strip())
        except FileExistsError as exc:
            if not messagebox.askyesno("Spec exists", f"{exc}\n\nOverwrite it?", parent=self):
                return
            try:
                path = self.service.create_feature(name.strip(), force=True)
            except Exception as error:
                messagebox.showerror("Unable to create spec", str(error), parent=self)
                return
        except Exception as exc:
            messagebox.showerror("Unable to create spec", str(exc), parent=self)
            return

        self.refresh_specs()
        self.select_spec_by_name(path.name)
        self.set_status(f"Created {path.name}. Fill in every required section.")

    def select_spec_by_name(self, name: str) -> None:
        for index, entry in enumerate(self.spec_entries):
            if entry["name"] == name:
                self.select_spec_index(index)
                return

    def save_spec(self, show_message: bool = True) -> bool:
        if self.current_spec_path is None:
            if show_message:
                messagebox.showinfo("No spec selected", "Create or select a feature spec first.", parent=self)
            return False

        content = self.editor.get("1.0", "end-1c")
        try:
            path = self.service.save_feature(self.current_spec_path, content)
        except Exception as exc:
            messagebox.showerror("Unable to save spec", str(exc), parent=self)
            return False

        self.refresh_specs()
        self.set_status(f"Saved {path.name}.")
        if show_message:
            messagebox.showinfo("Spec saved", f"Saved {path.name}.", parent=self)
        return True

    def generate_brief(self) -> None:
        if not self.save_spec(show_message=False):
            return

        try:
            result = self.service.generate_brief(
                self.current_spec_path,
                force=self.force_var.get(),
            )
        except ValueError as exc:
            if "incomplete" not in str(exc).lower():
                messagebox.showerror("Unable to generate brief", str(exc), parent=self)
                return

            if not messagebox.askyesno(
                "Incomplete spec",
                f"{exc}\n\nGenerate anyway?",
                parent=self,
            ):
                return

            try:
                result = self.service.generate_brief(self.current_spec_path, force=True)
            except Exception as error:
                messagebox.showerror("Unable to generate brief", str(error), parent=self)
                return
        except Exception as exc:
            messagebox.showerror("Unable to generate brief", str(exc), parent=self)
            return

        self.current_brief_path = result["path"]
        self.current_brief = result["content"]
        self.brief_text.delete("1.0", "end")
        self.brief_text.insert("1.0", self.current_brief)
        self._rebuild_cards()
        self.set_status(f"Generated {self.current_brief_path.name}.")

        messagebox.showinfo(
            "AI brief generated",
            f"Generated {self.current_brief_path.relative_to(config.PROJECT_ROOT).as_posix()}",
            parent=self,
        )

    def refresh_project(self, silent: bool = False) -> None:
        try:
            manifest = self.service.refresh_project()
        except Exception as exc:
            messagebox.showerror("Unable to refresh project", str(exc), parent=self)
            return

        self.manifest = manifest
        counts = manifest["counts"]
        lines = [
            f"Project: {manifest['project']['name']}",
            f"Generated: {manifest['generated_at']}",
            f"Root: {self.service.root}",
            "",
            "Snapshot",
        ]
        lines.extend(f"  {key.replace('_', ' ').title()}: {value}" for key, value in counts.items())
        lines.append("")
        lines.append(f"Known gaps: {len(manifest['known_gaps'])}")
        for gap in manifest["known_gaps"]:
            lines.append(f"  - {gap['id']}: {gap['summary']}")

        self.project_text.configure(state="normal")
        self.project_text.delete("1.0", "end")
        self.project_text.insert("1.0", "\n".join(lines))
        self.project_text.configure(state="disabled")

        self._rebuild_cards()
        self.set_status("Project blueprint refreshed.")
        if not silent:
            messagebox.showinfo(
                "Project refreshed",
                "Wrote blueprint/project.json and blueprint/project.md.",
                parent=self,
            )

    def open_specs_folder(self) -> None:
        self._open(config.FEATURES_DIR)

    def open_project_md(self) -> None:
        self._open(config.PROJECT_MD)

    def open_project_json(self) -> None:
        self._open(config.PROJECT_JSON)

    def open_brief(self) -> None:
        if self.current_brief_path is None:
            messagebox.showinfo("No brief generated", "Generate an AI brief first.", parent=self)
            return
        self._open(self.current_brief_path)

    def open_output_folder(self) -> None:
        self._open(config.OUTPUT_DIR)

    def copy_brief_path(self) -> None:
        if self.current_brief_path is None:
            messagebox.showinfo("No brief generated", "Generate an AI brief first.", parent=self)
            return
        self.clipboard_clear()
        self.clipboard_append(str(self.current_brief_path))
        self.set_status("Output path copied to clipboard.")

    def save_brief_copy(self) -> None:
        if not self.current_brief:
            messagebox.showinfo("No brief generated", "Generate an AI brief first.", parent=self)
            return

        target = filedialog.asksaveasfilename(
            parent=self,
            title="Save AI brief copy",
            defaultextension=".md",
            filetypes=[("Markdown", "*.md"), ("All files", "*.*")],
            initialfile=self.current_brief_path.name if self.current_brief_path else "ai-brief.md",
        )
        if not target:
            return

        try:
            Path(target).write_text(self.current_brief, encoding="utf-8", newline="\n")
        except Exception as exc:
            messagebox.showerror("Unable to save copy", str(exc), parent=self)
            return

        self.set_status(f"Brief copy saved to {target}.")

    def _open(self, path: Path) -> None:
        try:
            open_path(path)
        except Exception as exc:
            messagebox.showerror("Unable to open path", str(exc), parent=self)


def run_gui() -> None:
    try:
        import tkinter  # noqa: F401
    except ImportError as exc:
        raise RuntimeError(
            "Tkinter is required for the desktop app. Use the CLI commands instead."
        ) from exc

    app = BlueprintApp()
    app.mainloop()
