from __future__ import annotations

import json
from pathlib import Path
from typing import Any

from . import config, renderer, scanner, specs


class BlueprintService:
    """Filesystem workflow shared by the GUI and CLI."""

    def __init__(self, root: str | Path | None = None) -> None:
        self.root = config.resolve_project_root(root)

    def refresh_project(self) -> dict[str, Any]:
        manifest = scanner.scan_project(self.root)
        scanner.write_text(config.PROJECT_JSON, json.dumps(manifest, indent=2, ensure_ascii=False) + "\n")
        scanner.write_text(config.PROJECT_MD, renderer.render_project_md(manifest))
        return manifest

    def load_manifest(self) -> dict[str, Any]:
        if config.PROJECT_JSON.is_file():
            try:
                decoded = json.loads(scanner.read_text(config.PROJECT_JSON))
            except json.JSONDecodeError:
                decoded = None

            if isinstance(decoded, dict) and all(
                key in decoded for key in ("project", "modules", "conventions")
            ):
                return decoded

        return self.refresh_project()

    def list_specs(self) -> list[dict[str, Any]]:
        return specs.list_specs()

    def create_feature(self, name: str, force: bool = False) -> Path:
        return specs.create_spec(name, force=force)

    def read_feature(self, reference: str | Path) -> tuple[Path, str, dict[str, Any]]:
        path, content = specs.read_spec(reference)
        return path, content, specs.parse_feature(content)

    def save_feature(self, reference: str | Path, content: str) -> Path:
        return specs.write_spec(reference, content)

    def generate_brief(
        self,
        reference: str | Path,
        force: bool = False,
        refresh: bool = False,
    ) -> dict[str, Any]:
        manifest = self.refresh_project() if refresh else self.load_manifest()
        path, content = specs.read_spec(reference)
        feature = specs.parse_feature(content)
        errors = specs.validate_feature(feature)

        if errors and not force:
            raise ValueError("Feature spec is incomplete:\n- " + "\n- ".join(errors))

        rendered = renderer.render_ai_prompt(manifest, feature)
        slug = feature["slug"] or specs.slugify(path.stem)
        output_path = config.OUTPUT_DIR / f"{slug}-ai-prompt.md"
        scanner.write_text(output_path, rendered)

        return {
            "path": output_path,
            "spec_path": path,
            "content": rendered,
            "errors": errors,
            "feature": feature,
        }
