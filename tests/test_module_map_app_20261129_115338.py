"""Regression tests for the standalone NoxRadius Module Mapper.

Run: python tests/test_module_map_app_20261129_115338.py
"""

from __future__ import annotations

import json
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT))

from module_map_app.cli import main as cli_main  # noqa: E402
from module_map_app.model import (  # noqa: E402
    APP_NAME,
    Store,
    ValidationError,
    make_seed,
    split_columns,
)


class ModuleMapperTests(unittest.TestCase):
    def setUp(self) -> None:
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.path = Path(self.temp.name) / "module_map.json"
        self.store = Store(self.path)
        self.store.load()

    def test_seed_structure(self) -> None:
        nodes, entries, links = self.store.counts()
        self.assertGreaterEqual(nodes, 20)
        self.assertGreaterEqual(entries, 6)
        self.assertGreaterEqual(links, 4)
        for node_id in ("n-crm", "n-crm-subscribers", "n-crm-subscribers-readupdate",
                        "n-tab-proposed", "n-crm-monitor", "n-monitor-onu"):
            self.assertIsNotNone(self.store.by_id(node_id), node_id)
        self.assertEqual(
            "CRM / Subscribers / Read/Update / New Tab (example: Bla Bla Bla)",
            self.store.path_of(self.store.by_id("n-tab-proposed")),
        )

    def test_persistence_round_trip(self) -> None:
        self.store.add_node("n-crm", kind="Sidebar Menu", name="QA Monitor",
                            path="pages/qa/index.php", description="Test node")
        self.store.save()
        reloaded = Store(self.path)
        reloaded.load()
        self.assertEqual(self.store.counts(), reloaded.counts())
        self.assertIsNotNone(reloaded.by_id("n-crm"))

    def test_entry_crud_and_column_normalisation(self) -> None:
        entry_id = self.store.add_entry(
            "n-crm-monitor", type="Feature", title="Check columns",
            details="Only approved fields.", status="In Progress",
            target_table="subscribers",
            target_columns=" id, first_name , , status ",
            linked_node_id="n-crm-subscribers", author="tester",
        )
        entry = next(item for item in self.store.data["entries"] if item["id"] == entry_id)
        self.assertEqual(["id", "first_name", "status"], entry["target_columns"])
        self.assertEqual(split_columns("a,b, ,c"), ["a", "b", "c"])

        self.store.update_entry(entry_id, status="Done", title="Checked columns")
        updated = next(item for item in self.store.data["entries"] if item["id"] == entry_id)
        self.assertEqual("Done", updated["status"])
        self.assertEqual("Checked columns", updated["title"])

        self.store.delete_entry(entry_id)
        self.assertNotIn(entry_id, [item["id"] for item in self.store.data["entries"]])

    def test_connection_crud(self) -> None:
        link_id = self.store.add_link(
            from_node_id="n-crm-monitor", relation="pulls from",
            to_node_id="n-crm-subscribers", table="subscribers",
            columns=["id", "status"], note="Test link",
        )
        self.assertIn(link_id, [item["id"] for item in self.store.data["links"]])
        self.store.update_link(link_id, relation="depends on")
        updated = next(item for item in self.store.data["links"] if item["id"] == link_id)
        self.assertEqual("depends on", updated["relation"])
        self.store.delete_link(link_id)
        self.assertNotIn(link_id, [item["id"] for item in self.store.data["links"]])

    def test_node_cascade_and_reorder(self) -> None:
        before_nodes, before_entries, before_links = self.store.counts()
        self.assertTrue(self.store.move_node("n-crm-livemaps", -1))
        children = [node["id"] for node in self.store.children("n-crm")]
        self.assertLess(children.index("n-crm-livemaps"), children.index("n-crm-monitor"))

        self.store.add_entry("n-monitor-onu", type="Idea", title="Will be cascaded")
        removed = self.store.delete_node("n-crm-monitor")
        self.assertEqual(3, removed)
        after_nodes, after_entries, after_links = self.store.counts()
        self.assertEqual(before_nodes - 3, after_nodes)
        self.assertEqual(before_entries - 4, after_entries)
        self.assertLess(after_links, before_links)

    def test_validation_rejects_corruption(self) -> None:
        self.store.data["nodes"].append(dict(self.store.data["nodes"][0]))
        with self.assertRaises(ValidationError):
            self.store.validate()

        self.store.data["nodes"] = make_seed()["nodes"]
        self.store.data["nodes"][1]["parent_id"] = self.store.data["nodes"][1]["id"]
        with self.assertRaises(ValidationError):
            self.store.validate()

    def test_report_content(self) -> None:
        report = self.store.report()
        self.assertIn(f"# {APP_NAME}", report)
        self.assertIn("| # | Type | Title | Status |", report)
        self.assertIn("Add a new tab to Subscriber Read/Update", report)
        self.assertIn("subscriber_onu", report)
        self.assertIn("| # | From | Relation | To |", report)
        self.assertIn("planning artifact", report)

    def test_cli_commands_are_headless(self) -> None:
        self.assertEqual(0, cli_main(["validate", "--data", str(self.path)]))
        output = self.temp.name + "/report.md"
        self.assertEqual(0, cli_main(["report", "--data", str(self.path), "--output", output]))
        self.assertTrue(Path(output).exists())
        self.assertEqual(0, cli_main(["init", "--data", str(self.path)]))
        self.assertEqual(1, cli_main(["validate", "--data", str(self.path) + ".missing"]))

    def test_no_database_access_in_source(self) -> None:
        forbidden = ("sqlite3", "pymysql", "mysqli", "mysql.connector", "psycopg2")
        for path in (ROOT / "module_map_app").glob("*.py"):
            source = path.read_text(encoding="utf-8")
            for token in forbidden:
                self.assertNotIn(token, source, f"{path.name} must not import {token}")

        data = json.loads(Path(self.path).read_text(encoding="utf-8"))
        self.assertEqual(1, data["version"])
        self.assertTrue(all("created_at" in entry for entry in data["entries"]))


if __name__ == "__main__":
    unittest.main(verbosity=2)
