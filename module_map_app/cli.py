"""Command-line helpers for the NoxRadius Module Mapper.

Running without arguments launches the Tkinter desktop window.  The other
commands are useful for validation and for generating a Markdown snapshot in
CI or in a terminal.
"""

from __future__ import annotations

import argparse
import sys

from . import __version__
from .implementation import build_prompt, record_implementation
from .model import DEFAULT_DATA_PATH, Store, ValidationError


def build_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(
        prog="module_map_app",
        description=f"{__version__} — map NoxRadius modules, features and change logs.",
    )
    parser.add_argument("command", nargs="?", default="gui",
                        choices=("gui", "init", "validate", "report", "seed-info",
                                 "implement", "implement-complete"))
    parser.add_argument("--data", default=str(DEFAULT_DATA_PATH),
                        help=f"Path to the JSON map (default: {DEFAULT_DATA_PATH})")
    parser.add_argument("--output",
                        help="Write the report or AI implementation command to this file")
    parser.add_argument("--node", help="Module ID for implement commands")
    parser.add_argument("--entry", help="Feature/entry ID for implement commands")
    parser.add_argument("--title", help="Change log title for implement-complete")
    parser.add_argument("--summary", help="Implementation summary for implement-complete")
    parser.add_argument("--files", help="Comma-separated files changed")
    parser.add_argument("--migration", help="Migration or schema change note")
    parser.add_argument("--tests", help="Tests performed")
    parser.add_argument("--docs", help="Timestamped docs created")
    parser.add_argument("--status", default="Done",
                        help="Final entry status for implement-complete")
    return parser


def main(argv: list[str] | None = None) -> int:
    args = build_parser().parse_args(argv)
    store = Store(args.data)

    if args.command == "gui":
        try:
            from .gui import run_gui
        except ImportError as exc:
            print(f"Tkinter is required for the GUI: {exc}", file=sys.stderr)
            return 2
        run_gui(args.data)
        return 0

    try:
        if args.command == "init":
            if store.exists():
                print(f"Map already exists: {store.path}")
            else:
                store.load()
                print(f"Created starter map: {store.path}")
            store.load()
        else:
            if not store.exists():
                print(f"Map not found: {store.path}", file=sys.stderr)
                return 1
            store.load()

        if args.command == "implement":
            if not args.node and not args.entry:
                print("Error: provide --node or --entry for implement.",
                      file=sys.stderr)
                return 1
            prompt = build_prompt(store, node_id=args.node, entry_id=args.entry)
            if args.output:
                with open(args.output, "w", encoding="utf-8") as handle:
                    handle.write(prompt)
                print(f"AI implementation command written to {args.output}")
            else:
                print(prompt)
            return 0

        if args.command == "implement-complete":
            if not args.node and not args.entry:
                print("Error: provide --node or --entry for implement-complete.",
                      file=sys.stderr)
                return 1
            change_id = record_implementation(
                store,
                node_id=args.node,
                entry_id=args.entry,
                title=args.title or "",
                summary=args.summary or "",
                files=args.files or "",
                migration=args.migration or "none",
                tests=args.tests or "",
                docs=args.docs or "",
                status=args.status,
            )
            store.save()
            print(f"Implementation recorded as change log: {change_id}")
            return 0

        if args.command == "validate":
            problems = store.validate()
            nodes, entries, links = store.counts()
            print(f"Valid map: {nodes} modules, {entries} entries, {links} connections")
            print(f"Problems: {len(problems)}")
            return 0

        if args.command == "report":
            report = store.report()
            if args.output:
                with open(args.output, "w", encoding="utf-8") as handle:
                    handle.write(report)
                print(f"Report written to {args.output}")
            else:
                print(report)
            return 0

        if args.command == "seed-info":
            from .model import make_seed
            seed = make_seed()
            print(f"Seed modules: {len(seed['nodes'])}")
            print(f"Seed entries: {len(seed['entries'])}")
            print(f"Seed connections: {len(seed['links'])}")
            for node in seed["nodes"]:
                if node["parent_id"] is None:
                    print(f"- {node['name']} ({node['kind']})")
            return 0

    except (OSError, ValueError, ValidationError) as exc:
        print(f"Error: {exc}", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
