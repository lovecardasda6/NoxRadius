from __future__ import annotations

from dataclasses import dataclass
from pathlib import Path
from typing import Any

from . import config


@dataclass(frozen=True)
class CardTable:
    """One card that displays its data as a table."""

    key: str
    title: str
    subtitle: str
    columns: tuple[str, ...]
    rows: list[tuple[str, ...]]


def number_rows(rows: list[tuple[str, ...]]) -> list[tuple[str, ...]]:
    """Add the sequential first column used by every table in the app."""

    return [(str(index), *row) for index, row in enumerate(rows, start=1)]


def shorten(value: Any, limit: int = 90) -> str:
    text = str(value if value is not None else "")
    return text if len(text) <= limit else text[: limit - 1] + "…"


def _display_path(path: Path | None) -> str:
    if path is None:
        return "—"
    try:
        return path.relative_to(config.PROJECT_ROOT).as_posix()
    except ValueError:
        return path.as_posix()


def build_cards(
    manifest: dict[str, Any],
    spec_entries: list[dict[str, Any]],
    brief_path: Path | None = None,
) -> list[CardTable]:
    """Build the dashboard cards from the current manifest and spec list."""

    counts = manifest.get("counts", {})
    overview_rows = [
        (key.replace("_", " ").title(), str(value))
        for key, value in counts.items()
    ]
    overview_rows.append(("Known gaps", str(len(manifest.get("known_gaps", [])))))

    module_rows = [
        (
            name,
            str(len(module.get("pages", []))),
            str(len(module.get("ajax", []))),
            shorten(", ".join(module.get("permissions", []))),
            str(module.get("status", "active")),
        )
        for name, module in manifest.get("modules", {}).items()
    ]

    gap_rows = [
        (
            str(gap.get("id", "")),
            str(len(gap.get("items", []))),
            shorten(gap.get("summary", "")),
        )
        for gap in manifest.get("known_gaps", [])
    ] or [("none", "0", "No known gaps detected")]

    spec_rows = [
        (
            str(entry.get("name", "")),
            "complete" if entry.get("complete") else "incomplete",
            shorten(entry.get("title", "")),
        )
        for entry in spec_entries
    ] or [("none", "empty", "No feature specs found")]

    brief_rows = [
        ("Status", "generated" if brief_path is not None else "not generated"),
        ("Output", shorten(_display_path(brief_path))),
    ]

    return [
        CardTable(
            "overview",
            "Project snapshot",
            "Counts from the latest project scan.",
            ("#", "Metric", "Value"),
            number_rows(overview_rows),
        ),
        CardTable(
            "modules",
            "Module map",
            "Pages, AJAX endpoints, permissions, and status by module.",
            ("#", "Module", "Pages", "AJAX", "Permissions", "Status"),
            number_rows(module_rows),
        ),
        CardTable(
            "gaps",
            "Known gaps",
            "Items the scanner flagged for follow-up.",
            ("#", "Gap", "Items", "Summary"),
            number_rows(gap_rows),
        ),
        CardTable(
            "specs",
            "Feature specs",
            "Spec files and their required-section status.",
            ("#", "Spec", "Status", "Title"),
            number_rows(spec_rows),
        ),
        CardTable(
            "brief",
            "AI brief",
            "Most recently generated implementation brief.",
            ("#", "Item", "Value"),
            number_rows(brief_rows),
        ),
    ]


class CardTableNavigator:
    """Arrow-key/pagination state for the card table dashboard."""

    def __init__(self, cards: list[CardTable]) -> None:
        if not cards:
            raise ValueError("At least one card is required.")
        self.cards = cards
        self.index = 0

    @property
    def count(self) -> int:
        return len(self.cards)

    def current(self) -> CardTable:
        return self.cards[self.index]

    def next(self) -> CardTable:
        self.index = (self.index + 1) % self.count
        return self.current()

    def previous(self) -> CardTable:
        self.index = (self.index - 1) % self.count
        return self.current()

    def goto(self, index: int) -> CardTable:
        self.index = max(0, min(index, self.count - 1))
        return self.current()

    def position(self) -> str:
        return f"{self.index + 1} / {self.count}"
