from __future__ import annotations

import re
from datetime import date
from pathlib import Path
from typing import Any

from . import config
from .scanner import read_text, slugify, write_text

REQUIRED_SECTIONS = [
    "summary",
    "problem",
    "scope",
    "modules",
    "roles-and-permissions",
    "ui",
    "data-model",
    "endpoints",
    "business-rules",
    "acceptance-criteria",
    "tests",
]

SECTION_LABELS = {
    "summary": "Summary",
    "problem": "Problem",
    "scope": "Scope",
    "modules": "Modules",
    "roles-and-permissions": "Roles and permissions",
    "files": "Files",
    "ui": "UI",
    "data-model": "Data model",
    "endpoints": "Endpoints",
    "business-rules": "Business rules",
    "acceptance-criteria": "Acceptance criteria",
    "tests": "Tests",
    "open-questions": "Open questions",
}

LIST_ITEM_PATTERN = re.compile(r"^\s*[-*]\s+(.+)$", flags=re.M)
CHECKBOX_PATTERN = re.compile(r"^\[[ xX]\]\s*")


def section_label(key: str) -> str:
    return SECTION_LABELS.get(key, key.replace("-", " ").title())


def parse_feature(markdown: str) -> dict[str, Any]:
    title = ""
    sections: dict[str, str] = {}
    current: str | None = None
    buffer: list[str] = []

    for line in markdown.splitlines():
        heading = re.match(r"^#\s+(.+)$", line)
        if heading:
            title = heading.group(1).strip()
            continue

        section = re.match(r"^##\s+(.+)$", line)
        if section:
            if current is not None:
                sections[current] = "\n".join(buffer).strip()
            current = slugify(section.group(1))
            buffer = []
            continue

        if current is not None:
            buffer.append(line)

    if current is not None:
        sections[current] = "\n".join(buffer).strip()

    return {
        "title": title,
        "slug": slugify(title),
        "sections": sections,
        "raw": markdown.strip(),
    }


def validate_feature(feature: dict[str, Any]) -> list[str]:
    errors: list[str] = []

    if not str(feature.get("title", "")).strip():
        errors.append('Missing the top-level "# Feature title" heading.')

    sections = feature.get("sections", {})
    for key in REQUIRED_SECTIONS:
        if not str(sections.get(key, "")).strip():
            errors.append(f"Missing section: ## {section_label(key)}")

    return errors


def list_items(text: str) -> list[str]:
    items: list[str] = []
    for raw in LIST_ITEM_PATTERN.findall(text or ""):
        item = CHECKBOX_PATTERN.sub("", raw.strip()).strip()
        if item:
            items.append(item)
    return items


def feature_path(reference: str | Path) -> Path:
    value = str(reference).strip()
    if not value:
        raise ValueError("A feature name is required.")

    name = Path(value).name
    if name.lower().endswith(".md"):
        name = name[:-3]

    slug = slugify(name)
    if not slug:
        raise ValueError("The feature name must contain at least one letter or number.")

    return config.FEATURES_DIR / f"{slug}.md"


def resolve_spec_path(reference: str | Path) -> Path:
    """Resolve an existing spec while keeping it inside blueprint/features/."""

    raw = Path(str(reference).strip())
    candidates: list[Path] = []

    if raw.is_absolute():
        candidates.append(raw)
    else:
        candidates.extend(
            [
                Path.cwd() / raw,
                config.PROJECT_ROOT / raw,
                config.FEATURES_DIR / raw,
                config.FEATURES_DIR / f"{raw}.md",
                feature_path(raw),
            ]
        )

    resolved: Path | None = None
    for candidate in candidates:
        if candidate.is_file():
            resolved = candidate.resolve()
            break

    if resolved is None and "/" not in str(reference) and "\\" not in str(reference):
        wanted = slugify(Path(str(reference)).stem)
        for entry in list_specs():
            if entry["slug"] == wanted or slugify(entry["title"]) == wanted:
                resolved = entry["path"].resolve()
                break

    if resolved is None:
        raise FileNotFoundError(f"Feature spec not found: {reference}")

    try:
        resolved.relative_to(config.FEATURES_DIR.resolve())
    except ValueError as exc:
        raise ValueError(
            "Feature specs must live inside blueprint/features/. "
            f"Refusing to use {resolved}."
        ) from exc

    return resolved


def create_spec(name: str, force: bool = False) -> Path:
    clean_name = str(name).strip()
    target = feature_path(clean_name)

    if target.exists() and not force:
        raise FileExistsError(
            f"Feature spec already exists: {target.relative_to(config.PROJECT_ROOT).as_posix()}"
        )

    if not config.TEMPLATE_FILE.is_file():
        raise FileNotFoundError("Missing template: blueprint/feature-template.md")

    content = read_text(config.TEMPLATE_FILE)
    content = (
        content.replace("{{FEATURE_NAME}}", clean_name)
        .replace("{{SLUG}}", target.stem)
        .replace("{{DATE}}", date.today().isoformat())
    )

    write_text(target, content)
    return target


def write_spec(reference: str | Path, content: str) -> Path:
    if Path(str(reference)).is_file() or resolve_existing_or_none(reference):
        target = resolve_spec_path(reference)
    else:
        target = feature_path(reference)

    write_text(target, content.rstrip("\n") + "\n")
    return target


def resolve_existing_or_none(reference: str | Path) -> Path | None:
    try:
        return resolve_spec_path(reference)
    except (FileNotFoundError, ValueError):
        return None


def read_spec(reference: str | Path) -> tuple[Path, str]:
    path = resolve_spec_path(reference)
    return path, read_text(path)


def list_specs() -> list[dict[str, Any]]:
    if not config.FEATURES_DIR.is_dir():
        return []

    entries: list[dict[str, Any]] = []
    for path in sorted(config.FEATURES_DIR.glob("*.md"), key=lambda item: item.name.lower()):
        content = read_text(path)
        feature = parse_feature(content)
        stat = path.stat()
        entries.append(
            {
                "name": path.name,
                "slug": path.stem,
                "title": feature["title"] or path.stem,
                "path": path,
                "size": stat.st_size,
                "modified": stat.st_mtime,
                "complete": not validate_feature(feature),
            }
        )
    return entries
