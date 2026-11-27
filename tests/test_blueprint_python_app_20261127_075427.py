from __future__ import annotations

import sys
import tempfile
import unittest
from datetime import datetime
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))

from blueprint_app import config, renderer, scanner, service, specs  # noqa: E402


SAMPLE_SPEC = """# Python Blueprint App Test

## Summary

Verify that the Python blueprint app can parse a complete feature specification.

## Problem

The blueprint workflow needs an automated regression test.

## Scope

In scope:
- Parser and renderer coverage

Out of scope:
- Product feature implementation

## Modules

- subscribers

## Roles and permissions

| Role | Permission | Access |
| --- | --- | --- |
| admin | `*` | full |
| staff | `subscribers.manage` | manage |

## UI

- Entry point: `pages/subscribers/index.php`
- The first DataTable column is a sequential `#`.

## Data model

Existing tables used:
- `subscribers` — source subscriber records

No new columns are needed.

## Endpoints

| Method | Path | Purpose | Permission | CSRF |
| --- | --- | --- | --- | --- |
| POST | `ajax/subscribers/save.php` | Save a subscriber | `subscribers.manage` | yes |

## Business rules

- Trim all incoming strings.
- Return JSON with a success boolean.

## Acceptance criteria

- [ ] The spec parses without errors.
- [ ] The brief contains the spec title.

## Tests

- `tests/test_python_blueprint_app_20261127_075427.py`
  - Parser case
  - Renderer case
"""


class ConfigSafetyTests(unittest.TestCase):
    def test_default_root_is_this_project(self) -> None:
        self.assertEqual(config.resolve_project_root(), ROOT.resolve())

    def test_external_root_is_rejected(self) -> None:
        with tempfile.TemporaryDirectory() as temporary:
            with self.assertRaises(ValueError):
                config.resolve_project_root(temporary)


class SpecParserTests(unittest.TestCase):
    def test_complete_spec_validates(self) -> None:
        feature = specs.parse_feature(SAMPLE_SPEC)
        self.assertEqual(feature["title"], "Python Blueprint App Test")
        self.assertEqual(feature["slug"], "python-blueprint-app-test")
        self.assertEqual(specs.validate_feature(feature), [])

    def test_missing_sections_are_reported(self) -> None:
        feature = specs.parse_feature("# Incomplete\n\n## Summary\nShort summary.\n")
        errors = specs.validate_feature(feature)
        self.assertTrue(any("Missing section" in error for error in errors))
        self.assertGreaterEqual(len(errors), len(specs.REQUIRED_SECTIONS) - 1)

    def test_list_items_strips_checkbox_prefix(self) -> None:
        items = specs.list_items("- [ ] First item\n* [x] Second item\n- plain")
        self.assertEqual(items, ["First item", "Second item", "plain"])

    def test_title_slug_resolves_to_example_file(self) -> None:
        path = specs.resolve_spec_path("subscriber-bulk-sms")
        self.assertEqual(path.name, "example-subscriber-bulk-sms.md")


class ScannerTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.manifest = scanner.scan_project()

    def test_manifest_structure(self) -> None:
        self.assertEqual(self.manifest["project"]["root"], ROOT.name)
        self.assertGreater(self.manifest["counts"]["php_files"], 0)
        self.assertEqual(len(self.manifest["pages"]), self.manifest["counts"]["pages"])
        self.assertEqual(len(self.manifest["ajax"]), self.manifest["counts"]["ajax"])
        self.assertTrue(self.manifest["modules"])
        self.assertTrue(self.manifest["helpers"])

    def test_paths_are_relative_with_forward_slashes(self) -> None:
        for page in self.manifest["pages"]:
            self.assertTrue(page["path"].startswith("pages/"))
            self.assertNotIn("\\", page["path"])
        for endpoint in self.manifest["ajax"]:
            self.assertTrue(endpoint["path"].startswith("ajax/"))
            self.assertNotIn("\\", endpoint["path"])

    def test_conventions_include_docs_hold(self) -> None:
        ids = {item["id"] for item in self.manifest["conventions"]}
        self.assertIn("docs-hold", ids)
        self.assertIn("migrations", ids)
        self.assertIn("datatables", ids)

    def test_scan_detects_core_guard_patterns(self) -> None:
        source = "<?php\nauth_require();\nauth_require_permission('tickets.view');\n"
        self.assertIn("auth_require", scanner.extract_guards(source))
        self.assertEqual(scanner.extract_permissions(source), ["tickets.view"])

    def test_sql_comment_stripping_ignores_commented_tables(self) -> None:
        sql = "-- CREATE TABLE ignored_table\nCREATE TABLE real_table (id INT);"
        cleaned = scanner.strip_sql_comments(sql)
        self.assertNotIn("ignored_table", cleaned)
        self.assertIn("real_table", cleaned)

    def test_php_function_extractor_skips_class_methods(self) -> None:
        source = (
            "<?php\n"
            "function alpha() {}\n"
            "class Example { public function beta() {} }\n"
            "if (!function_exists('gamma')) { function gamma() {} }\n"
        )
        self.assertEqual(scanner.php_functions(source), ["alpha", "gamma"])


class RendererTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.manifest = scanner.scan_project()
        cls.feature = specs.parse_feature(SAMPLE_SPEC)

    def test_project_markdown_contains_expected_sections(self) -> None:
        rendered = renderer.render_project_md(self.manifest)
        self.assertIn("Project Blueprint", rendered)
        self.assertIn("## 3. Modules", rendered)
        self.assertIn("## 7. Known gaps", rendered)
        self.assertIn("blueprint_app", rendered)

    def test_ai_prompt_contains_spec_and_protocol(self) -> None:
        rendered = renderer.render_ai_prompt(self.manifest, self.feature)
        self.assertIn("# AI Implementation Brief — Python Blueprint App Test", rendered)
        self.assertIn("## 2. Non-negotiable rules", rendered)
        self.assertIn("## 5. Implementation protocol", rendered)
        self.assertIn("## 7. Definition of done", rendered)
        self.assertIn("`subscribers`", rendered)


class ServiceTests(unittest.TestCase):
    def setUp(self) -> None:
        self.service = service.BlueprintService()

    def test_load_manifest_returns_valid_structure(self) -> None:
        manifest = self.service.load_manifest()
        self.assertIn("project", manifest)
        self.assertIn("modules", manifest)
        self.assertIn("conventions", manifest)

    def test_spec_path_cannot_escape_features_directory(self) -> None:
        with tempfile.TemporaryDirectory() as temporary:
            outside = Path(temporary) / "outside.md"
            outside.write_text(SAMPLE_SPEC, encoding="utf-8")
            with self.assertRaises(ValueError):
                specs.resolve_spec_path(outside)

    def test_generate_brief_writes_output(self) -> None:
        stamp = datetime.now().strftime("%Y%m%d_%H%M%S_%f")
        spec_path = config.FEATURES_DIR / f"_python_app_test_{stamp}.md"
        output_path: Path | None = None

        try:
            spec_path.write_text(SAMPLE_SPEC, encoding="utf-8", newline="\n")
            result = self.service.generate_brief(spec_path.name)
            output_path = result["path"]

            self.assertTrue(output_path.is_file())
            self.assertIn("# AI Implementation Brief", output_path.read_text(encoding="utf-8"))
            self.assertEqual(result["errors"], [])
        finally:
            if output_path is not None and output_path.exists():
                output_path.unlink()
            if spec_path.exists():
                spec_path.unlink()


if __name__ == "__main__":
    unittest.main(verbosity=2)
