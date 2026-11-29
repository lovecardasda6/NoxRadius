"""Regression tests for the Module Mapper implementation handoff workflow.

Run: python tests/test_implementation_workflow_20261129_130357.py
"""

from __future__ import annotations

import subprocess
import sys
import tempfile
import unittest
from pathlib import Path
from unittest import mock

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT))

from module_map_app.gui import ModuleMapperApp  # noqa: E402
from module_map_app.implementation import (  # noqa: E402
    build_prompt,
    record_implementation,
    save_prompt,
)
from module_map_app.model import Store  # noqa: E402


class ImplementationWorkflowTests(unittest.TestCase):
    def setUp(self) -> None:
        self.temp = tempfile.TemporaryDirectory()
        self.path = Path(self.temp.name) / "module_map.json"
        self.store = Store(self.path)
        self.store.load()

    def tearDown(self) -> None:
        self.temp.cleanup()

    def _add_feature(self, title: str = "QA Subscriber Monitoring"):
        node_id = self.store.add_node(
            "n-crm",
            name="QA Monitoring Page",
            kind="Page",
            path="pages/subscribers/monitoring/index.php",
            description="Temporary test node.",
        )
        entry_id = self.store.add_entry(
            node_id,
            type="Feature",
            title=title,
            details="List ONUs polled from the VSOL OLT.",
            status="Planned",
            target_table="onu_link_status",
            target_columns=["state", "onu_rx", "olt_rx"],
        )
        return node_id, entry_id

    def test_prompt_includes_full_workflow_and_context(self) -> None:
        node_id, entry_id = self._add_feature()
        prompt = build_prompt(self.store, node_id=node_id, entry_id=entry_id)
        for needle in (
            "AI Implementation Command",
            "MCP server",
            "QA Subscriber Monitoring",
            "onu_link_status",
            "BRAINSTORMING",
            "BLUEPRINT AND ACTION STEPS",
            "Q&A — ENGLISH AND TAGALOG",
            "APPROVAL GATE",
            "Tagalog",
            "implement-complete",
            "database/migrations",
        ):
            self.assertIn(needle, prompt)

    def test_save_prompt_uses_append_only_timestamped_files(self) -> None:
        node_id, entry_id = self._add_feature()
        prompt = build_prompt(self.store, node_id=node_id, entry_id=entry_id)
        directory = Path(self.temp.name) / "ai_prompts"
        first = save_prompt(prompt, self.store.by_id(node_id),
                            self.store.data["entries"][-1], directory)
        second = save_prompt(prompt, self.store.by_id(node_id),
                             self.store.data["entries"][-1], directory)
        self.assertTrue(first.exists())
        self.assertTrue(second.exists())
        self.assertNotEqual(first, second)
        self.assertEqual(".md", first.suffix)
        self.assertIn("qa-subscriber-monitoring", first.name)

    def test_record_implementation_updates_entry_and_adds_change_log(self) -> None:
        node_id, entry_id = self._add_feature()
        change_id = record_implementation(
            self.store,
            entry_id=entry_id,
            summary="Implemented the monitoring page.",
            files="pages/subscribers/monitoring/index.php",
            migration="none",
            tests="PHP and Python tests passed.",
            docs="Timestamped docs created.",
        )

        entry = next(item for item in self.store.data["entries"]
                     if item["id"] == entry_id)
        self.assertEqual("Done", entry["status"])
        self.assertIn("Original requirement", entry["details"])
        self.assertIn("List ONUs polled", entry["details"])
        self.assertIn("Implementation summary: Implemented the monitoring page.",
                      entry["details"])

        change = next(item for item in self.store.data["entries"]
                      if item["id"] == change_id)
        self.assertEqual("Change Log", change["type"])
        self.assertEqual("Done", change["status"])
        self.assertEqual("AI Agent", change["author"])
        self.assertEqual(node_id, change["node_id"])
        self.assertIn("Timestamped docs created.", change["details"])

    def test_cli_implement_and_complete_are_headless(self) -> None:
        node_id, entry_id = self._add_feature()
        self.store.save()

        generate = subprocess.run(
            [sys.executable, "-m", "module_map_app", "implement",
             "--data", str(self.path), "--entry", entry_id],
            cwd=str(ROOT), capture_output=True, text=True,
            encoding="utf-8", errors="replace",
        )
        self.assertEqual(0, generate.returncode, generate.stderr)
        self.assertIn("AI Implementation Command", generate.stdout)
        self.assertIn("QA Subscriber Monitoring", generate.stdout)

        complete = subprocess.run(
            [sys.executable, "-m", "module_map_app", "implement-complete",
             "--data", str(self.path), "--entry", entry_id,
             "--summary", "CLI implementation test",
             "--files", "pages/subscribers/monitoring/index.php",
             "--migration", "none",
             "--tests", "python tests/test_implementation_workflow_20261129_130357.py",
             "--docs", "docs/changes/example.md"],
            cwd=str(ROOT), capture_output=True, text=True,
            encoding="utf-8", errors="replace",
        )
        self.assertEqual(0, complete.returncode, complete.stderr)
        self.assertIn("Implementation recorded as change log", complete.stdout)

        reloaded = Store(self.path)
        reloaded.load()
        entry = next(item for item in reloaded.data["entries"]
                     if item["id"] == entry_id)
        self.assertEqual("Done", entry["status"])
        change_logs = [item for item in reloaded.data["entries"]
                       if item["node_id"] == node_id
                       and item["type"] == "Change Log"]
        self.assertTrue(change_logs)


class ImplementationGuiTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.temp = tempfile.TemporaryDirectory()
        cls.path = Path(cls.temp.name) / "module_map.json"
        store = Store(cls.path)
        store.load()
        cls.node_id = store.add_node(
            "n-crm", name="GUI Monitoring Page", kind="Page",
            path="pages/subscribers/monitoring/index.php")
        cls.entry_id = store.add_entry(
            cls.node_id, type="Feature", title="GUI Monitoring Feature",
            details="Temporary GUI test feature.", status="Planned")
        store.save()
        cls.app = ModuleMapperApp(cls.path)
        cls.app.withdraw()
        cls.app.update()

    @classmethod
    def tearDownClass(cls) -> None:
        cls.app.destroy()
        cls.temp.cleanup()

    def _button_labels(self) -> set[str]:
        labels: set[str] = set()

        def walk(widget) -> None:
            for child in widget.winfo_children():
                if child.winfo_class() == "TButton":
                    labels.add(str(child.cget("text")))
                walk(child)

        walk(self.app)
        return labels

    def test_implement_buttons_exist(self) -> None:
        labels = self._button_labels()
        self.assertIn("Implement", labels)
        self.assertIn("Record Result", labels)

    def test_implement_action_generates_prompt(self) -> None:
        with mock.patch("module_map_app.gui.ImplementationDialog") as dialog, \
                mock.patch("module_map_app.gui.messagebox.showinfo"):
            self.app.action_implement(node_id=self.node_id,
                                      entry_id=self.entry_id)
        dialog.assert_called_once()
        prompt = dialog.call_args.args[1]
        self.assertIn("GUI Monitoring Feature", prompt)
        self.assertIn("APPROVAL GATE", prompt)
        self.assertIn("Tagalog", prompt)

    def test_detection_offers_implementation_command(self) -> None:
        with mock.patch("module_map_app.gui.messagebox.askyesno",
                        return_value=True) as ask, \
                mock.patch.object(self.app, "action_implement") as implement:
            self.app._offer_implementation(self.node_id, self.entry_id)
        ask.assert_called_once()
        implement.assert_called_once_with(
            node_id=self.node_id, entry_id=self.entry_id,
            mark_in_progress=True)


if __name__ == "__main__":
    unittest.main(verbosity=2)
