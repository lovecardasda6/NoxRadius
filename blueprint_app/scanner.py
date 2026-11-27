from __future__ import annotations

import json
import platform
import re
from datetime import datetime
from pathlib import Path
from typing import Any

from . import config

GUARD_NAMES = [
    "auth_require",
    "auth_require_permission",
    "auth_require_role",
    "auth_require_any_role",
    "tech_require",
    "tech_require_permission",
    "sub_portal_require",
    "sub_portal_check",
    "auth_check",
    "tech_check",
    "auth_can",
    "tech_can",
]

PERMISSION_PATTERN = re.compile(
    r"(?:auth_require_permission|auth_can|tech_require_permission|tech_can)"
    r"\s*\(\s*['\"]([^'\"]+)['\"]"
)

ROLE_CALL_PATTERN = re.compile(
    r"(?:auth_require_role|auth_require_any_role)\s*\(([^)]*)\)"
)

QUOTED_ROLE_PATTERN = re.compile(r"['\"]([^'\"]+)['\"]")

FUNCTION_PATTERN = re.compile(r"\bfunction(?:\s*&\s*|\s+)([A-Za-z_]\w*)")
CLASS_PATTERN = re.compile(
    r"(?<!::)\b(?:class|interface|trait|enum)\s+[A-Za-z_]\w*[^{;]*\{"
)


def slugify(value: str) -> str:
    value = re.sub(r"[^a-z0-9]+", "-", str(value).strip().lower())
    return value.strip("-")


def read_text(path: Path) -> str:
    try:
        return path.read_text(encoding="utf-8", errors="replace")
    except OSError:
        return ""


def write_text(path: Path, content: str) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(content, encoding="utf-8", newline="\n")


def rel(path: Path, root: Path) -> str:
    try:
        return path.resolve().relative_to(root.resolve()).as_posix()
    except ValueError:
        return path.resolve().as_posix()


def collect_files(directory: Path, extension: str) -> list[Path]:
    if not directory.is_dir():
        return []

    suffix = f".{extension.lower()}"
    return sorted(
        path.resolve()
        for path in directory.rglob("*")
        if path.is_file() and path.suffix.lower() == suffix
    )


def php_file_count(root: Path) -> int:
    directories = [
        "pages",
        "ajax",
        "helpers",
        "config",
        "templates",
        "cron",
        "scripts",
        "tests",
    ]

    count = sum(len(collect_files(root / directory, "php")) for directory in directories)
    count += len(list(root.glob("*.php")))
    return count


def strip_sql_comments(sql: str) -> str:
    sql = re.sub(r"/\*.*?\*/", "", sql, flags=re.S)
    sql = re.sub(r"^[ \t]*--.*$", "", sql, flags=re.M)
    sql = re.sub(r"[ \t]+#.*$", "", sql, flags=re.M)
    return sql


def first_match(pattern: str, subject: str, flags: int = 0) -> str | None:
    match = re.search(pattern, subject, flags)
    return match.group(1) if match else None


def extract_guards(source: str) -> list[str]:
    found: list[str] = []
    for name in GUARD_NAMES:
        if re.search(r"\b" + re.escape(name) + r"\s*\(", source):
            found.append(name)
    return found


def extract_permissions(source: str) -> list[str]:
    return sorted(set(PERMISSION_PATTERN.findall(source)))


def extract_roles(source: str) -> list[str]:
    roles: list[str] = []
    for raw in ROLE_CALL_PATTERN.findall(source):
        roles.extend(QUOTED_ROLE_PATTERN.findall(raw))
    return sorted(set(roles))


def php_functions(source: str) -> list[str]:
    """List top-level PHP function declarations found in a source file.

    Comments and literal strings are blanked first so text such as
    ``"function fake()"`` is not mistaken for a declaration. Functions inside
    classes are skipped by tracking brace depth.
    """

    cleaned = re.sub(r"/\*.*?\*/", "", source, flags=re.S)
    cleaned = re.sub(r"(?m)//.*$", "", cleaned)
    cleaned = re.sub(r"(?m)(?<![:\"]) #.*$", "", cleaned)
    cleaned = re.sub(r"'(?:\\.|[^'\\])*'", "''", cleaned)
    cleaned = re.sub(r'"(?:\\.|[^"\\])*"', '""', cleaned)

    class_ranges: list[tuple[int, int]] = []
    for match in CLASS_PATTERN.finditer(cleaned):
        start = match.end() - 1
        depth = 0
        end = None
        for index in range(start, len(cleaned)):
            if cleaned[index] == "{":
                depth += 1
            elif cleaned[index] == "}":
                depth -= 1
                if depth == 0:
                    end = index + 1
                    break
        if end is not None:
            class_ranges.append((match.start(), end))

    functions: list[str] = []
    for match in FUNCTION_PATTERN.finditer(cleaned):
        if any(start <= match.start() < end for start, end in class_ranges):
            continue
        functions.append(match.group(1))

    return sorted(set(functions))


def page_uses_bootstrap(file: Path, source: str, depth: int = 0) -> bool:
    if "bootstrap.php" in source:
        return True

    if depth >= 3:
        return False

    pattern = (
        r"(?:require_once|require|include_once|include)\s+__DIR__"
        r"\s*\.\s*(['\"])(.+?)\1"
    )

    for match in re.finditer(pattern, source):
        include = match.group(2).lstrip("/\\")
        path = file.parent / include
        if path.is_file() and page_uses_bootstrap(path, read_text(path), depth + 1):
            return True

    return False


def conventions() -> list[dict[str, str]]:
    return [
        {
            "id": "migrations",
            "rule": (
                "Schema changes are append-only. Never edit, rename, delete or rewrite "
                "an existing file in `database/migrations/`. Create ONE new migration "
                "named `YYYYMMDDHHMMSS_action_description.sql`."
            ),
        },
        {
            "id": "destructive-db",
            "rule": (
                "Never run destructive database commands (DROP, TRUNCATE, reset, force "
                "sync, mass DELETE) without explicit user approval. Prefer additive "
                "migrations."
            ),
        },
        {
            "id": "bootstrap",
            "rule": (
                "Every web entry point requires `bootstrap.php` once. Do not add "
                "`session_start()` or repeat the core `config/` and `helpers/` requires "
                "in pages."
            ),
        },
        {
            "id": "auth",
            "rule": (
                "Every page and every AJAX endpoint must enforce authentication and the "
                "narrowest permission that fits (`auth_require_permission()` / "
                "`tech_require_permission()`). Admin has wildcard access."
            ),
        },
        {
            "id": "csrf",
            "rule": (
                "Every mutating request (POST/PUT/PATCH/DELETE) must call `csrf_require()` "
                "before touching data. GET requests that only read data may skip CSRF."
            ),
        },
        {
            "id": "input",
            "rule": (
                "Trim every incoming string with `trim_inputs()` or `trim()` before "
                "validation/storage. Validate server-side; never trust client data. "
                "Escape output with `htmlspecialchars()`."
            ),
        },
        {
            "id": "json",
            "rule": (
                "AJAX endpoints return JSON via `json_response(bool $success, string "
                "$message, array $data = [], int $status = 200)`. Never echo raw HTML "
                "from an AJAX endpoint."
            ),
        },
        {
            "id": "audit",
            "rule": (
                "Mutations of business records must write an audit entry with "
                "`audit_log()` and persist `created_by` / `updated_by` using "
                "`audit_add_columns()` / `audit_update_columns()`."
            ),
        },
        {
            "id": "soft-delete",
            "rule": (
                "Business records are soft-deleted with `soft_delete()` (`deleted_at`, "
                "`deleted_by`, `deleted_remarks`). Never hard-delete a business record. "
                "Exclude `deleted_at IS NULL` in default queries."
            ),
        },
        {
            "id": "datatables",
            "rule": (
                "Every DataTable shows a sequential `#` column as its first column, "
                "numbered from 1 within the currently displayed dataset."
            ),
        },
        {
            "id": "db-portability",
            "rule": (
                "Use `db_helper.php` functions (`db_query`, `db_fetch_all`, "
                "`db_fetch_one`, `db_insert`, `db_update`, `db_delete`, `db_count`). Do "
                "not use raw PDO/mysqli in pages or AJAX. Keep SQL compatible with the "
                "MySQL/SQLite translation layer."
            ),
        },
        {
            "id": "tests",
            "rule": (
                "Every implementation must add a PHP test script "
                "`tests/test_<feature>_<YYYYMMDD_HHMMSS>.php` and run it. Cover happy "
                "path, validation, authorization and data integrity. Exit code 0 on "
                "success."
            ),
        },
        {
            "id": "docs-hold",
            "rule": (
                "Documentation creation is suspended. Do NOT create files under `docs/` "
                "unless the user explicitly re-enables documentation. Code, migrations "
                "and PHP tests are still required."
            ),
        },
        {
            "id": "naming",
            "rule": (
                "Files and database columns use snake_case; JavaScript uses camelCase; "
                "CSS classes/IDs use kebab-case. Match existing module naming."
            ),
        },
        {
            "id": "ui",
            "rule": (
                "Use Bootstrap 5 components and the existing page/modal/DataTable "
                "patterns. Primary actions use `btn-primary`; destructive actions use "
                "`btn-danger`; include `csrf_field()` in modal forms."
            ),
        },
    ]


def project_name(root: Path) -> str:
    if config.KIT_CONFIG.is_file():
        try:
            decoded = json.loads(read_text(config.KIT_CONFIG))
        except json.JSONDecodeError:
            decoded = {}

        if isinstance(decoded, dict):
            name = str(decoded.get("project_name", "")).strip()
            if name:
                return name

    return root.name


def scan_project(root: str | Path | None = None) -> dict[str, Any]:
    project_root = config.resolve_project_root(root)

    pages: list[dict[str, Any]] = []
    for file in collect_files(project_root / "pages", "php"):
        source = read_text(file)
        relative = rel(file, project_root)
        after_pages = relative.split("/", 1)[1] if "/" in relative else ""
        module = after_pages.split("/", 1)[0] or "root"

        pages.append(
            {
                "path": relative,
                "module": module,
                "partial": file.name.startswith("_"),
                "placeholder": "templates/placeholder.php" in source,
                "bootstrap": page_uses_bootstrap(file, source),
                "guards": extract_guards(source),
                "permissions": extract_permissions(source),
                "roles": extract_roles(source),
                "active_page": first_match(r"\$activePage\s*=\s*'([^']+)'", source),
                "title": first_match(r"\$pageTitle\s*=\s*'([^']+)'", source),
                "lines": source.count("\n") + 1,
            }
        )

    ajax: list[dict[str, Any]] = []
    for file in collect_files(project_root / "ajax", "php"):
        source = read_text(file)
        relative = rel(file, project_root)
        after_ajax = relative.split("/", 1)[1] if "/" in relative else ""
        module = after_ajax.split("/", 1)[0] or "root"

        ajax.append(
            {
                "path": relative,
                "module": module,
                "bootstrap": "bootstrap.php" in source,
                "guards": extract_guards(source),
                "permissions": extract_permissions(source),
                "roles": extract_roles(source),
                "csrf": bool(re.search(r"\bcsrf_(?:require|validate)\s*\(", source)),
                "post": "$_POST" in source,
                "get": "$_GET" in source,
                "lines": source.count("\n") + 1,
            }
        )

    helpers: list[dict[str, Any]] = []
    for file in collect_files(project_root / "helpers", "php"):
        source = read_text(file)
        helpers.append(
            {
                "path": rel(file, project_root),
                "functions": php_functions(source),
                "lines": source.count("\n") + 1,
            }
        )

    migration_files = collect_files(project_root / "database" / "migrations", "sql")
    tables: list[str] = []
    for file in migration_files:
        sql = strip_sql_comments(read_text(file))
        tables.extend(
            re.findall(
                r"CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+`?([A-Za-z0-9_]+)`?",
                sql,
                flags=re.I,
            )
        )
        tables.extend(re.findall(r"ALTER\s+TABLE\s+`?([A-Za-z0-9_]+)`?", sql, flags=re.I))
    tables = sorted(set(tables))

    test_files = collect_files(project_root / "tests", "php")
    test_names = [file.name for file in test_files]

    js_files = [
        {"path": rel(file, project_root), "bytes": file.stat().st_size}
        for file in collect_files(project_root / "assets" / "js", "js")
    ]
    js_files.sort(key=lambda item: item["bytes"], reverse=True)

    css_files = [
        {"path": rel(file, project_root), "bytes": file.stat().st_size}
        for file in collect_files(project_root / "assets" / "css", "css")
    ]
    css_files.sort(key=lambda item: item["bytes"], reverse=True)

    modules: dict[str, dict[str, Any]] = {}
    for page in pages:
        name = page["module"]
        module = modules.setdefault(
            name,
            {
                "pages": [],
                "ajax": [],
                "permissions": [],
                "placeholder": False,
                "placeholder_pages": 0,
            },
        )
        module["pages"].append(page["path"])
        if page["placeholder"]:
            module["placeholder"] = True
            module["placeholder_pages"] += 1
        module["permissions"].extend(page["permissions"])

    for endpoint in ajax:
        name = endpoint["module"]
        module = modules.setdefault(
            name,
            {
                "pages": [],
                "ajax": [],
                "permissions": [],
                "placeholder": False,
                "placeholder_pages": 0,
            },
        )
        module["ajax"].append(endpoint["path"])
        module["permissions"].extend(endpoint["permissions"])

    for name, module in modules.items():
        module["permissions"] = sorted(set(module["permissions"]))
        module["pages"].sort()
        module["ajax"].sort()

        page_count = len(module["pages"])
        if page_count > 0 and module["placeholder_pages"] == page_count:
            module["status"] = "placeholder"
        elif module["placeholder_pages"] > 0:
            module["status"] = "mixed"
        else:
            module["status"] = "active"
        modules[name] = module

    gaps: list[dict[str, Any]] = []

    placeholders = [page["path"] for page in pages if page["placeholder"]]
    if placeholders:
        gaps.append(
            {
                "id": "placeholder-pages",
                "summary": f"{len(placeholders)} module pages are still placeholder templates.",
                "items": placeholders,
            }
        )

    database_source = read_text(project_root / "config" / "database.php")
    if re.search(r"class\s+MySQLToSQLitePDO\s+extends\s+PDO\s*\{\s*\}", database_source, flags=re.S):
        gaps.append(
            {
                "id": "sqlite-translation-empty",
                "summary": (
                    "MySQLToSQLitePDO is an empty class, so the documented SQLite "
                    "translation layer is not implemented."
                ),
                "items": ["config/database.php"],
            }
        )

    setup_file = project_root / "setup.php"
    if setup_file.is_file() and setup_file.stat().st_size == 0:
        gaps.append(
            {
                "id": "setup-empty",
                "summary": "setup.php exists but is empty.",
                "items": ["setup.php"],
            }
        )

    unguarded = [endpoint["path"] for endpoint in ajax if not endpoint["guards"]]
    if unguarded:
        gaps.append(
            {
                "id": "ajax-without-auth",
                "summary": f"{len(unguarded)} AJAX endpoints have no recognizable authentication guard.",
                "items": unguarded,
            }
        )

    without_csrf = [
        endpoint["path"] for endpoint in ajax if endpoint["post"] and not endpoint["csrf"]
    ]
    if without_csrf:
        gaps.append(
            {
                "id": "ajax-post-without-csrf",
                "summary": f"{len(without_csrf)} AJAX endpoints read $_POST without a recognizable CSRF guard.",
                "items": without_csrf,
            }
        )

    without_bootstrap = [
        page["path"]
        for page in pages
        if not page["partial"] and not page["placeholder"] and not page["bootstrap"]
    ]
    if without_bootstrap:
        gaps.append(
            {
                "id": "pages-without-bootstrap",
                "summary": f"{len(without_bootstrap)} full pages do not require bootstrap.php.",
                "items": without_bootstrap,
            }
        )

    ajax_without_bootstrap = [endpoint["path"] for endpoint in ajax if not endpoint["bootstrap"]]
    if ajax_without_bootstrap:
        gaps.append(
            {
                "id": "ajax-without-bootstrap",
                "summary": f"{len(ajax_without_bootstrap)} AJAX endpoints do not require bootstrap.php.",
                "items": ajax_without_bootstrap,
            }
        )

    generated_at = datetime.now().astimezone().replace(microsecond=0).isoformat()

    return {
        "schema": 1,
        "generated_at": generated_at,
        "project": {
            "name": project_name(project_root),
            "root": project_root.name,
            "scanner": f"Python {platform.python_version()}",
            "php_version": "8.1+ (project target)",
            "stack": [
                "PHP 8.1 (procedural, no framework)",
                "PDO with MySQL (primary) and SQLite (factory/translation layer)",
                "Bootstrap 5.3 + Bootstrap Icons",
                "jQuery 3.7 + DataTables 1.13",
                "Chart.js 4.4",
                "Dompdf 3.1",
                "Apache on Laragon (Windows)",
            ],
            "entry_points": [
                "index.php",
                "login.php",
                "dashboard.php",
                "logout.php",
                "migration.php",
                "seeder.php",
            ],
        },
        "counts": {
            "php_files": php_file_count(project_root),
            "pages": len(pages),
            "ajax": len(ajax),
            "helpers": len(helpers),
            "migrations": len(migration_files),
            "tables": len(tables),
            "tests": len(test_files),
            "js_files": len(js_files),
            "css_files": len(css_files),
        },
        "modules": modules,
        "pages": pages,
        "ajax": ajax,
        "helpers": helpers,
        "migrations": {
            "count": len(migration_files),
            "latest": migration_files[-1].name if migration_files else None,
            "recent": [file.name for file in migration_files[-10:]],
            "tables": tables,
        },
        "tests": {
            "count": len(test_files),
            "latest": test_names[-1] if test_names else None,
            "recent": test_names[-15:],
        },
        "assets": {"js": js_files, "css": css_files},
        "conventions": conventions(),
        "known_gaps": gaps,
    }
