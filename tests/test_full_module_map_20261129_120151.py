"""Regression tests for the complete NoxRadius module map.

Run: python tests/test_full_module_map_20261129_120151.py
"""

from __future__ import annotations

import shutil
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT))
sys.path.insert(0, str(ROOT / "scripts"))

from module_map_app.model import DEFAULT_DATA_PATH, Store  # noqa: E402
from build_full_module_map import build  # noqa: E402


class FullModuleMapTests(unittest.TestCase):
    def test_full_map_is_valid_and_comprehensive(self) -> None:
        # Use a freshly generated copy so later user edits to the live map do
        # not change what this baseline-completeness test asserts.
        with tempfile.TemporaryDirectory() as temp:
            target = Path(temp) / "generated_map.json"
            build(target)
            store = Store(target)
            store.load()
            nodes, entries, links = store.counts()
            self.assertGreaterEqual(nodes, 350, "Expected the whole repository to be mapped")
            self.assertGreaterEqual(entries, 8)
            self.assertGreaterEqual(links, 28)

            for node_id in (
                "area-main", "area-masterfile", "n-crm", "area-finance",
                "area-networks", "area-inventory", "area-ticket", "area-system",
                "area-tech-portal", "area-sub-portal", "area-entry", "area-backend",
                "area-support", "area-cron", "area-database",
            ):
                self.assertIsNotNone(store.by_id(node_id), f"Missing area {node_id}")

            for node_id in (
                "n-crm-subscribers", "nav-olt-management",
                "nav-finance-transactions", "nav-cron-jobs", "nav-audit",
                "endpoint-networks-olt-save", "endpoint-subscribers-save-profile",
                "helper-auth", "config-database", "cron-scheduler",
                "tbl-subscribers", "tbl-olt-devices", "tbl-tickets",
                "tbl-transactions",
            ):
                self.assertIsNotNone(store.by_id(node_id), f"Missing node {node_id}")

            table_nodes = [node for node in store.data["nodes"]
                           if node.get("path") == "database/migrations/"
                           and node.get("kind") == "Other"]
            self.assertEqual(73, len(table_nodes))

            domains = [node for node in store.data["nodes"]
                       if node.get("parent_id") == "area-database"
                       and node.get("kind") == "Section"]
            self.assertEqual(8, len(domains))

            report = store.report()
            self.assertIn("Backend (AJAX Endpoints)", report)
            self.assertIn("Database Tables", report)
            self.assertIn("| # | From | Relation | To |", report)

    def test_generator_is_idempotent(self) -> None:
        with tempfile.TemporaryDirectory() as temp:
            target = Path(temp) / "module_map.json"
            shutil.copyfile(DEFAULT_DATA_PATH, target)
            build(target)
            first = Store(target)
            first.load()
            counts = first.counts()
            build(target)
            second = Store(target)
            second.load()
            self.assertEqual(counts, second.counts())
            ids = [node["id"] for node in second.data["nodes"]]
            self.assertEqual(len(ids), len(set(ids)))
            link_ids = [link["id"] for link in second.data["links"]]
            self.assertEqual(len(link_ids), len(set(link_ids)))


if __name__ == "__main__":
    unittest.main(verbosity=2)
