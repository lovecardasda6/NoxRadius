"""Regression tests for preserving Module Mapper tree expansion state.

Run: python tests/test_tree_expansion_20261129_123838.py
"""

from __future__ import annotations

import shutil
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT))

from module_map_app.gui import ModuleMapperApp  # noqa: E402
from module_map_app.model import DEFAULT_DATA_PATH  # noqa: E402


class TreeExpansionTests(unittest.TestCase):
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

    def test_opened_branch_stays_open_after_refresh(self) -> None:
        self.app.tree.focus("n-crm")
        self.app.tree.item("n-crm", open=True)
        self.app._on_tree_open()
        self.app.refresh_all()
        self.assertTrue(self.app.tree.item("n-crm", "open"))

    def test_closed_branch_stays_closed_after_refresh(self) -> None:
        self.app.tree.focus("area-main")
        self.app.tree.item("area-main", open=False)
        self.app._on_tree_close()
        self.app.refresh_all()
        self.assertFalse(self.app.tree.item("area-main", "open"))

    def test_new_child_reveals_its_ancestors(self) -> None:
        self.app.tree.focus("n-crm")
        self.app.tree.item("n-crm", open=True)
        self.app._on_tree_open()
        parent_id = self.app.store.children("n-crm")[0]["id"]
        self.app.tree.focus(parent_id)
        self.app.tree.item(parent_id, open=True)
        self.app._on_tree_open()
        node_id = self.app.store.add_node(
            parent_id,
            name="QA Expansion Child",
            kind="Page",
            path="",
            description="Temporary test node.",
        )
        self.app.refresh_all(node_id)
        self.assertTrue(self.app.tree.exists(node_id))
        self.assertTrue(self.app.tree.item("n-crm", "open"))
        self.assertTrue(self.app.tree.item(parent_id, "open"))
        self.assertEqual(self.app.tree.focus(), node_id)

    def test_search_does_not_overwrite_saved_expansion_state(self) -> None:
        self.app.tree.focus("n-crm")
        self.app.tree.item("n-crm", open=True)
        self.app._on_tree_open()
        self.app.tree.focus("area-main")
        self.app.tree.item("area-main", open=False)
        self.app._on_tree_close()

        self.app.search_var.set("olt")
        self.app.refresh_tree()
        self.app.search_var.set("")
        self.app.refresh_tree()

        self.assertTrue(self.app.tree.item("n-crm", "open"))
        self.assertFalse(self.app.tree.item("area-main", "open"))


if __name__ == "__main__":
    unittest.main(verbosity=2)
