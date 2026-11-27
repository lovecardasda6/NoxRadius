from __future__ import annotations

from pathlib import Path

PROJECT_ROOT = Path(__file__).resolve().parents[1]
BLUEPRINT_DIR = PROJECT_ROOT / "blueprint"
FEATURES_DIR = BLUEPRINT_DIR / "features"
OUTPUT_DIR = BLUEPRINT_DIR / "output"
TEMPLATE_FILE = BLUEPRINT_DIR / "feature-template.md"
PROJECT_JSON = BLUEPRINT_DIR / "project.json"
PROJECT_MD = BLUEPRINT_DIR / "project.md"
KIT_CONFIG = BLUEPRINT_DIR / "kit.json"


def resolve_project_root(root: str | Path | None = None) -> Path:
    """Return the only supported project root: the NoxRadius repository.

    The application deliberately does not accept an arbitrary folder. Passing a
    different path is rejected so the scanner can never be pointed outside the
    project by a GUI mistake or CLI argument.
    """

    expected = PROJECT_ROOT.resolve()
    candidate = expected if root is None else Path(root).resolve()

    if candidate != expected:
        raise ValueError(
            "Blueprint Studio only supports this project root. "
            f"Expected {expected}, received {candidate}."
        )

    return expected
