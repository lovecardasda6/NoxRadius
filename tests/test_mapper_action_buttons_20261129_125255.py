"""Regression tests for the Module Mapper action buttons.

Run: python tests/test_mapper_action_buttons_20261129_125255.py
"""

from __future__ import annotations

import shutil
import sys
import tempfile
import unittest
from pathlib import Path
from subprocess import CompletedProcess
from unittest import mock

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT))

from module_map_app.gui import ModuleMapperApp  # noqa: E402
from module_map_app.model import DEFAULT_DATA_PATH  # noqa: E402


class ActionButtonTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.temp = tempfile.TemporaryDirectory()
        cls.map_path = Path(cls.temp.name) / "module_map.json"
        shutil.copyfile(DEFAULT_DATA_PATH, cls.map_path)
        cls.app = ModuleMapperApp(cls.map_path)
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

    def test_action_buttons_exist(self) -> None:
        labels = self._button_labels()
        for label in ("Validate", "Export Report", "Regenerate Map", "Run Tests"):
            self.assertIn(label, labels)

    def test_validate_reports_success(self) -> None:
        with mock.patch("module_map_app.gui.messagebox.showinfo") as info:
            self.app.action_validate()
        info.assert_called_once()
        self.assertIn("Valid map", info.call_args.args[1])
        self.assertIn("Problems: 0", self.app.status_var.get())

    def test_export_report_reuses_report_tab_handler(self) -> None:
        target = Path(self.temp.name) / "action-report.md"
        with mock.patch("module_map_app.gui.filedialog.asksaveasfilename",
                        return_value=str(target)):
            self.app.action_export_report()
        self.assertTrue(target.exists())
        self.assertIn("Module Map", target.read_text(encoding="utf-8"))

    def test_regenerate_preserves_existing_user_data(self) -> None:
        before_nodes = {node["id"] for node in self.app.store.data["nodes"]}
        before_entries = {entry["id"] for entry in self.app.store.data["entries"]}
        before_links = {link["id"] for link in self.app.store.data["links"]}

        with mock.patch("module_map_app.gui.messagebox.askyesno", return_value=True), \
                mock.patch("module_map_app.gui.messagebox.showinfo") as info:
            self.app.action_regenerate()

        info.assert_called_once()
        after_nodes = {node["id"] for node in self.app.store.data["nodes"]}
        after_entries = {entry["id"] for entry in self.app.store.data["entries"]}
        after_links = {link["id"] for link in self.app.store.data["links"]}
        self.assertTrue(before_nodes <= after_nodes)
        self.assertTrue(before_entries <= after_entries)
        self.assertTrue(before_links <= after_links)
        self.assertIn("Map regenerated:", info.call_args.args[1])

    def test_run_tests_reports_passing_suite(self) -> None:
        completed = CompletedProcess(args=[], returncode=0, stdout="OK", stderr="")
        with mock.patch("module_map_app.gui.subprocess.run",
                        return_value=completed) as run, \
                mock.patch("module_map_app.gui.messagebox.showinfo") as info:
            self.app.action_run_tests()
        self.assertGreater(run.call_count, 0)
        self.assertIn("Python tests:", info.call_args.args[1])
        self.assertIn("file(s) passed", self.app.status_var.get())

    def test_run_tests_reports_failure_details(self) -> None:
        completed = CompletedProcess(args=[], returncode=1,
                                     stdout="", stderr="boom")
        with mock.patch("module_map_app.gui.subprocess.run",
                        return_value=completed), \
                mock.patch("module_map_app.gui.messagebox.showerror") as error:
            self.app.action_run_tests()
        error.assert_called_once()
        self.assertIn("FAIL", error.call_args.args[1])
        self.assertIn("boom", error.call_args.args[1])


if __name__ == "__main__":
    unittest.main(verbosity=2)
