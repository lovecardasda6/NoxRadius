from __future__ import annotations

import argparse
import sys
from pathlib import Path

from .service import BlueprintService


def build_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(
        prog="python -m blueprint_app",
        description="Blueprint this NoxRadius project and generate AI implementation briefs.",
    )
    subparsers = parser.add_subparsers(dest="command")

    gui = subparsers.add_parser("gui", help="Launch the desktop application")
    gui.set_defaults(command="gui")

    scan = subparsers.add_parser("scan", aliases=["import"], help="Refresh the project blueprint")
    scan.add_argument("--quiet", "-q", action="store_true", help="Only write files")

    new_feature = subparsers.add_parser("new-feature", help="Create a feature spec from the template")
    new_feature.add_argument("name", help="Feature name")
    new_feature.add_argument("--force", "-f", action="store_true", help="Overwrite an existing spec")

    subparsers.add_parser("list-features", help="List available feature specs")

    show = subparsers.add_parser("show-feature", help="Print a feature spec")
    show.add_argument("spec", help="Spec path, filename, or slug")

    save = subparsers.add_parser("save-feature", help="Replace a feature spec with file contents")
    save.add_argument("spec", help="Spec path, filename, or slug")
    save.add_argument("file", help="File containing the new spec contents")

    generate = subparsers.add_parser("generate", help="Generate an AI implementation brief")
    generate.add_argument("spec", help="Spec path, filename, or slug")
    generate.add_argument("--force", "-f", action="store_true", help="Generate even if sections are empty")
    generate.add_argument("--refresh", "-r", action="store_true", help="Rescan the project first")

    return parser


def _fail(message: str) -> int:
    print(f"Error: {message}", file=sys.stderr)
    return 1


def main(argv: list[str] | None = None) -> int:
    parser = build_parser()
    arguments = list(sys.argv[1:] if argv is None else argv)

    if not arguments:
        from .gui import run_gui

        run_gui()
        return 0

    args = parser.parse_args(arguments)
    command = args.command or "gui"

    if command == "gui":
        from .gui import run_gui

        run_gui()
        return 0

    service = BlueprintService()

    try:
        if command in ("scan", "import"):
            manifest = service.refresh_project()
            if not args.quiet:
                counts = manifest["counts"]
                print(f"{manifest['project']['name']} blueprint refreshed.")
                print(f"  Root:       {service.root}")
                print(f"  Pages:      {counts['pages']}")
                print(f"  AJAX:       {counts['ajax']}")
                print(f"  Helpers:    {counts['helpers']}")
                print(f"  Migrations: {counts['migrations']}")
                print(f"  Tables:     {counts['tables']}")
                print(f"  Tests:      {counts['tests']}")
                print(f"  Gaps:       {len(manifest['known_gaps'])}")
                print("Wrote blueprint/project.json and blueprint/project.md")
            return 0

        if command == "new-feature":
            path = service.create_feature(args.name, force=args.force)
            print(f"Created {path.relative_to(service.root).as_posix()}")
            print("Fill in every section, then generate the AI brief.")
            return 0

        if command == "list-features":
            entries = service.list_specs()
            if not entries:
                print("No feature specs found in blueprint/features/.")
                return 0
            for entry in entries:
                marker = "ok" if entry["complete"] else "incomplete"
                print(f"{entry['name']} [{marker}] — {entry['title']}")
            return 0

        if command == "show-feature":
            _, content, _ = service.read_feature(args.spec)
            print(content)
            return 0

        if command == "save-feature":
            source = Path(args.file)
            if not source.is_file():
                return _fail(f"Input file not found: {source}")
            target = service.save_feature(args.spec, source.read_text(encoding="utf-8"))
            print(f"Saved {target.relative_to(service.root).as_posix()}")
            return 0

        if command == "generate":
            result = service.generate_brief(
                args.spec,
                force=args.force,
                refresh=args.refresh,
            )
            relative = result["path"].relative_to(service.root).as_posix()
            print(f"Generated {relative}")
            print(f"  Feature:  {result['feature']['title']}")
            print(f"  Sections: {len(result['feature']['sections'])}")
            if result["errors"]:
                print("  Warning: spec was incomplete; --force was used.")
            print("Paste that file into your AI coding assistant.")
            return 0

        return _fail(f"Unknown command: {command}")
    except Exception as exc:
        return _fail(str(exc))
