"""Regression tests for the sidebar-derived module tree order.

Run: python tests/test_menu_order_20261129_122025.py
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

from module_map_app.model import Store  # noqa: E402
from build_full_module_map import build  # noqa: E402

EXPECTED_ROOTS = [
    "nav-dashboard",
    "area-main",
    "area-masterfile",
    "n-crm",
    "area-finance",
    "area-networks",
    "area-inventory",
    "area-ticket",
    "area-system",
    "area-tech-portal",
    "area-sub-portal",
    "area-entry",
    "area-backend",
    "area-support",
    "area-cron",
    "area-database",
]

EXPECTED_CRM = [
    "n-crm-subscribers",
    "n-crm-livemaps",
    "n-crm-monitor",
]

EXPECTED_AREA_MENUS = {
    "area-main": ["nav-internal"],
    "area-masterfile": ["nav-supplier", "nav-items-services"],
    "area-finance": [
        "nav-finance-transactions",
        "nav-finance-payments",
        "nav-retention-pipeline",
    ],
    "area-networks": [
        "nav-nas",
        "nav-olt-management",
        "nav-zones",
        "nav-nodes",
        "nav-topology-tree",
        "nav-live-map",
        "nav-health-monitoring",
    ],
    "area-inventory": ["nav-inventory"],
    "area-ticket": [
        "nav-ticket-new",
        "nav-ticket-list",
        "nav-ticket-escalated",
        "nav-ticket-qos",
        "nav-team-list",
    ],
    "area-system": [
        "nav-company-info",
        "nav-sms-gateway",
        "nav-email-gateway",
        "nav-cron-jobs",
        "nav-database-backup",
        "nav-branches",
        "nav-departments",
        "nav-employees",
        "nav-users",
        "nav-roles",
        "nav-reports",
        "nav-audit",
    ],
}


class MenuOrderTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        # Test the canonical generated order, not a live map that the user may
        # have edited through the GUI.
        cls.temp = tempfile.TemporaryDirectory()
        cls.map_path = Path(cls.temp.name) / "module_map.json"
        build(cls.map_path)
        cls.store = Store(cls.map_path)
        cls.store.load()

    @classmethod
    def tearDownClass(cls) -> None:
        cls.temp.cleanup()

    def child_ids(self, parent_id: str | None) -> list[str]:
        return [node["id"] for node in self.store.children(parent_id)]

    def test_root_order_matches_project_menu(self) -> None:
        self.assertEqual(EXPECTED_ROOTS, self.child_ids(None))

    def test_crm_order_matches_project_menu(self) -> None:
        self.assertEqual(EXPECTED_CRM, self.child_ids("n-crm")[:3])
        self.assertNotIn("n-crm-los", self.child_ids("n-crm"))

    def test_hidden_main_menus_are_absent(self) -> None:
        children = self.child_ids("area-main")
        for hidden_id in ("nav-monitoring", "nav-high-readings", "nav-unauthorized-onu"):
            self.assertNotIn(hidden_id, children)

    def test_sidebar_menus_come_before_auxiliary_pages(self) -> None:
        for parent_id, expected in EXPECTED_AREA_MENUS.items():
            children = self.store.children(parent_id)
            actual = [node["id"] for node in children[:len(expected)]]
            self.assertEqual(expected, actual, f"Wrong menu order in {parent_id}")
            self.assertTrue(all(node["kind"] == "Sidebar Menu"
                                for node in children[:len(expected)]))
            self.assertTrue(all(node["kind"] != "Sidebar Menu"
                                for node in children[len(expected):]))

    def test_report_follows_project_order(self) -> None:
        tree = self.store.report().split("## Features and change logs", 1)[0]
        labels = [
            "Dashboard", "Main", "Masterfile", "CRM", "Finance", "Networks",
            "Inventory", "Ticket", "System",
        ]
        positions = [tree.index(f"{index}. **{label}**")
                     for index, label in enumerate(labels, start=1)]
        self.assertEqual(positions, sorted(positions))

    def test_order_is_idempotent(self) -> None:
        with tempfile.TemporaryDirectory() as temp:
            target = Path(temp) / "module_map.json"
            shutil.copyfile(self.map_path, target)
            build(target)
            first = Store(target)
            first.load()
            first_roots = [node["id"] for node in first.children(None)]
            first_crm = [node["id"] for node in first.children("n-crm")]
            build(target)
            second = Store(target)
            second.load()
            self.assertEqual(first_roots, [node["id"] for node in second.children(None)])
            self.assertEqual(first_crm, [node["id"] for node in second.children("n-crm")])


if __name__ == "__main__":
    unittest.main(verbosity=2)
