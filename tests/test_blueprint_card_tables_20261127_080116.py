from __future__ import annotations

import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))

from blueprint_app.cards import CardTable, CardTableNavigator, build_cards, number_rows  # noqa: E402


MANIFEST = {
    "counts": {"pages": 2, "ajax": 3, "php_files": 10},
    "modules": {
        "subscribers": {
            "pages": ["pages/subscribers/index.php"],
            "ajax": ["ajax/subscribers/save.php"],
            "permissions": ["subscribers.view"],
            "status": "active",
        }
    },
    "known_gaps": [
        {"id": "setup-empty", "summary": "setup.php is empty.", "items": ["setup.php"]}
    ],
}

SPEC_ENTRIES = [
    {"name": "example.md", "title": "Example", "complete": True},
    {"name": "draft.md", "title": "Draft", "complete": False},
]


class NumberRowsTests(unittest.TestCase):
    def test_rows_are_numbered_from_one(self) -> None:
        rows = number_rows([("A", "1"), ("B", "2")])
        self.assertEqual(rows, [("1", "A", "1"), ("2", "B", "2")])


class NavigatorTests(unittest.TestCase):
    def setUp(self) -> None:
        self.cards = [
            CardTable("one", "One", "first", ("#", "Value"), [("1", "A")]),
            CardTable("two", "Two", "second", ("#", "Value"), [("1", "B")]),
            CardTable("three", "Three", "third", ("#", "Value"), [("1", "C")]),
        ]
        self.navigator = CardTableNavigator(self.cards)

    def test_next_and_previous_wrap(self) -> None:
        self.assertEqual(self.navigator.current().key, "one")
        self.assertEqual(self.navigator.next().key, "two")
        self.assertEqual(self.navigator.next().key, "three")
        self.assertEqual(self.navigator.next().key, "one")
        self.assertEqual(self.navigator.previous().key, "three")

    def test_goto_clamps_to_available_cards(self) -> None:
        self.assertEqual(self.navigator.goto(99).key, "three")
        self.assertEqual(self.navigator.goto(-10).key, "one")
        self.assertEqual(self.navigator.position(), "1 / 3")

    def test_empty_cards_are_rejected(self) -> None:
        with self.assertRaises(ValueError):
            CardTableNavigator([])


class BuildCardsTests(unittest.TestCase):
    def test_all_cards_have_numbered_tables(self) -> None:
        cards = build_cards(MANIFEST, SPEC_ENTRIES)

        self.assertEqual(
            [card.key for card in cards],
            ["overview", "modules", "gaps", "specs", "brief"],
        )
        for card in cards:
            self.assertEqual(card.columns[0], "#")
            self.assertTrue(card.rows)
            self.assertEqual([row[0] for row in card.rows], [str(i) for i in range(1, len(card.rows) + 1)])

    def test_card_rows_include_expected_data(self) -> None:
        cards = build_cards(MANIFEST, SPEC_ENTRIES, ROOT / "blueprint" / "output" / "demo.md")

        module_card = next(card for card in cards if card.key == "modules")
        self.assertIn("subscribers", [row[1] for row in module_card.rows])

        spec_card = next(card for card in cards if card.key == "specs")
        statuses = [row[2] for row in spec_card.rows]
        self.assertIn("complete", statuses)
        self.assertIn("incomplete", statuses)

        brief_card = next(card for card in cards if card.key == "brief")
        self.assertIn("generated", [row[2] for row in brief_card.rows])

    def test_empty_data_still_produces_rows(self) -> None:
        cards = build_cards({"counts": {}, "modules": {}, "known_gaps": []}, [])
        gap_card = next(card for card in cards if card.key == "gaps")
        spec_card = next(card for card in cards if card.key == "specs")

        self.assertEqual(gap_card.rows[0][1], "none")
        self.assertEqual(spec_card.rows[0][1], "none")


if __name__ == "__main__":
    unittest.main(verbosity=2)
