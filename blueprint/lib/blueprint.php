<?php

declare(strict_types=1);

/**
 * NoxRadius blueprint kit.
 *
 * Scans the repository, renders a human-readable project blueprint and turns a
 * feature specification into an AI implementation brief. No external
 * dependencies and no database access are required.
 */

if (!defined('BP_ROOT')) {
    define('BP_ROOT', dirname(__DIR__, 2));
}

function bp_blueprint_dir(): string
{
    return BP_ROOT . '/blueprint';
}

function bp_slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-');
}

function bp_rel(string $path, string $root): string
{
    $path = str_replace('\\', '/', $path);
    $root = rtrim(str_replace('\\', '/', $root), '/');

    if (str_starts_with($path, $root . '/')) {
        return substr($path, strlen($root) + 1);
    }

    return $path;
}

function bp_read(string $path): string
{
    $contents = file_get_contents($path);
    return $contents === false ? '' : $contents;
}

function bp_project_name(string $root): string
{
    $configFile = $root . '/blueprint/kit.json';

    if (is_file($configFile)) {
        $decoded = json_decode(bp_read($configFile), true);
        if (is_array($decoded) && trim((string) ($decoded['project_name'] ?? '')) !== '') {
            return trim((string) $decoded['project_name']);
        }
    }

    return basename($root);
}

function bp_write(string $path, string $contents): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    file_put_contents($path, $contents);
}

function bp_json(array $data): string
{
    return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
}

/**
 * Remove SQL comments so table names inside comments are not treated as real
 * tables (for example "ALTER TABLE ADD COLUMN" in a header comment).
 */
function bp_strip_sql_comments(string $sql): string
{
    $sql = preg_replace('#/\*.*?\*/#s', '', $sql) ?? $sql;
    $sql = preg_replace('/^[ \t]*--.*$/m', '', $sql) ?? $sql;
    $sql = preg_replace('/[ \t]+#.*$/m', '', $sql) ?? $sql;

    return $sql;
}

function bp_collect_files(string $dir, string $extension): array
{
    if (!is_dir($dir)) {
        return [];
    }

    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        if (strtolower($file->getExtension()) !== strtolower($extension)) {
            continue;
        }
        $files[] = str_replace('\\', '/', $file->getPathname());
    }

    sort($files);

    return $files;
}

function bp_php_file_count(string $root): int
{
    $dirs = ['pages', 'ajax', 'helpers', 'config', 'templates', 'cron', 'scripts', 'tests'];
    $count = 0;

    foreach ($dirs as $dir) {
        $count += count(bp_collect_files($root . '/' . $dir, 'php'));
    }

    foreach (glob($root . '/*.php') ?: [] as $file) {
        $count++;
    }

    return $count;
}

function bp_first_match(string $pattern, string $subject): ?string
{
    return preg_match($pattern, $subject, $matches) === 1 ? $matches[1] : null;
}

function bp_extract_guards(string $source): array
{
    $names = [
        'auth_require',
        'auth_require_permission',
        'auth_require_role',
        'auth_require_any_role',
        'tech_require',
        'tech_require_permission',
        'sub_portal_require',
        'sub_portal_check',
        'auth_check',
        'tech_check',
        'auth_can',
        'tech_can',
    ];

    $found = [];
    foreach ($names as $name) {
        if (preg_match('/\b' . preg_quote($name, '/') . '\s*\(/', $source) === 1) {
            $found[] = $name;
        }
    }

    return $found;
}

function bp_extract_permissions(string $source): array
{
    preg_match_all(
        '/(?:auth_require_permission|auth_can|tech_require_permission|tech_can)\s*\(\s*\'([^\']+)\'/',
        $source,
        $matches
    );

    $permissions = array_values(array_unique($matches[1] ?? []));
    sort($permissions);

    return $permissions;
}

function bp_extract_roles(string $source): array
{
    preg_match_all(
        '/(?:auth_require_role|auth_require_any_role)\s*\(\s*([^)]+)\)/',
        $source,
        $matches
    );

    $roles = [];
    foreach ($matches[1] ?? [] as $raw) {
        preg_match_all('/\'([^\']+)\'/', $raw, $quoted);
        foreach ($quoted[1] ?? [] as $role) {
            $roles[] = $role;
        }
    }

    $roles = array_values(array_unique($roles));
    sort($roles);

    return $roles;
}

/**
 * List top-level functions declared in a PHP file.
 *
 * Class, interface, trait and enum methods are skipped, while functions
 * declared inside conditionals (the project's `if (!function_exists())`
 * pattern) are still included. Uses the tokenizer, so it is not fooled by
 * strings or comments.
 */
function bp_php_functions(string $source): array
{
    $tokens = token_get_all($source);
    $functions = [];
    $classDepth = null;
    $depth = 0;
    $previousSignificant = null;
    $count = count($tokens);

    for ($i = 0; $i < $count; $i++) {
        $token = $tokens[$i];

        if (is_array($token)) {
            $id = $token[0];

            // Complex string interpolation opens a brace that is closed by a
            // plain '}' token. Track it so class depth stays balanced.
            if ($id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) {
                $depth++;
            }

            if ($id === T_CLASS || $id === T_INTERFACE || $id === T_TRAIT
                || (defined('T_ENUM') && $id === T_ENUM)) {
                $isClassConstant = $id === T_CLASS && $previousSignificant === T_DOUBLE_COLON;

                if (!$isClassConstant) {
                    $paren = 0;
                    for ($j = $i + 1; $j < $count; $j++) {
                        if ($tokens[$j] === '(') {
                            $paren++;
                        } elseif ($tokens[$j] === ')') {
                            $paren--;
                        } elseif ($tokens[$j] === '{' && $paren === 0) {
                            $classDepth = $depth + 1;
                            break;
                        } elseif ($tokens[$j] === ';' && $paren === 0) {
                            break;
                        }
                    }
                }
            }

            if ($id === T_FUNCTION && $classDepth === null) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                        $functions[] = $tokens[$j][1];
                        break;
                    }
                    if ($tokens[$j] === '(') {
                        break;
                    }
                }
            }

            if (!in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                $previousSignificant = $id;
            }
        } else {
            if ($token === '{') {
                $depth++;
            } elseif ($token === '}') {
                if ($classDepth !== null && $depth === $classDepth) {
                    $classDepth = null;
                }
                $depth--;
            }

            if (trim($token) !== '') {
                $previousSignificant = $token;
            }
        }
    }

    $functions = array_values(array_unique($functions));
    sort($functions);

    return $functions;
}

/**
 * Whether a page requires bootstrap.php directly or through a local partial
 * such as pages/technician/_ticket_setup.php.
 */
function bp_page_uses_bootstrap(string $file, string $source, int $depth = 0): bool
{
    if (str_contains($source, 'bootstrap.php')) {
        return true;
    }

    if ($depth >= 3) {
        return false;
    }

    preg_match_all(
        '/(?:require_once|require|include_once|include)\s+__DIR__\s*\.\s*\'([^\']+)\'/',
        $source,
        $matches
    );

    foreach ($matches[1] ?? [] as $include) {
        $path = dirname($file) . '/' . ltrim($include, '/');

        if (is_file($path)) {
            if (bp_page_uses_bootstrap($path, bp_read($path), $depth + 1)) {
                return true;
            }
        }
    }

    return false;
}

function bp_conventions(): array
{
    return [
        [
            'id' => 'migrations',
            'rule' => 'Schema changes are append-only. Never edit, rename, delete or rewrite an existing file in `database/migrations/`. Create ONE new migration named `YYYYMMDDHHMMSS_action_description.sql`.',
        ],
        [
            'id' => 'destructive-db',
            'rule' => 'Never run destructive database commands (DROP, TRUNCATE, reset, force sync, mass DELETE) without explicit user approval. Prefer additive migrations.',
        ],
        [
            'id' => 'bootstrap',
            'rule' => 'Every web entry point requires `bootstrap.php` once. Do not add `session_start()` or repeat the core `config/` and `helpers/` requires in pages.',
        ],
        [
            'id' => 'auth',
            'rule' => 'Every page and every AJAX endpoint must enforce authentication and the narrowest permission that fits (`auth_require_permission()` / `tech_require_permission()`). Admin has wildcard access.',
        ],
        [
            'id' => 'csrf',
            'rule' => 'Every mutating request (POST/PUT/PATCH/DELETE) must call `csrf_require()` before touching data. GET requests that only read data may skip CSRF.',
        ],
        [
            'id' => 'input',
            'rule' => 'Trim every incoming string with `trim_inputs()` or `trim()` before validation/storage. Validate server-side; never trust client data. Escape output with `htmlspecialchars()`.',
        ],
        [
            'id' => 'json',
            'rule' => 'AJAX endpoints return JSON via `json_response(bool $success, string $message, array $data = [], int $status = 200)`. Never echo raw HTML from an AJAX endpoint.',
        ],
        [
            'id' => 'audit',
            'rule' => 'Mutations of business records must write an audit entry with `audit_log()` and persist `created_by` / `updated_by` using `audit_add_columns()` / `audit_update_columns()`.',
        ],
        [
            'id' => 'soft-delete',
            'rule' => 'Business records are soft-deleted with `soft_delete()` (`deleted_at`, `deleted_by`, `deleted_remarks`). Never hard-delete a business record. Exclude `deleted_at IS NULL` in default queries.',
        ],
        [
            'id' => 'datatables',
            'rule' => 'Every DataTable shows a sequential `#` column as its first column, numbered from 1 within the currently displayed dataset.',
        ],
        [
            'id' => 'db-portability',
            'rule' => 'Use `db_helper.php` functions (`db_query`, `db_fetch_all`, `db_fetch_one`, `db_insert`, `db_update`, `db_delete`, `db_count`). Do not use raw PDO/mysqli in pages or AJAX. Keep SQL compatible with the MySQL/SQLite translation layer.',
        ],
        [
            'id' => 'tests',
            'rule' => 'Every implementation must add a PHP test script `tests/test_<feature>_<YYYYMMDD_HHMMSS>.php` and run it. Cover happy path, validation, authorization and data integrity. Exit code 0 on success.',
        ],
        [
            'id' => 'docs-hold',
            'rule' => 'Documentation creation is suspended. Do NOT create files under `docs/` unless the user explicitly re-enables documentation. Code, migrations and PHP tests are still required.',
        ],
        [
            'id' => 'naming',
            'rule' => 'Files and database columns use snake_case; JavaScript uses camelCase; CSS classes/IDs use kebab-case. Match existing module naming.',
        ],
        [
            'id' => 'ui',
            'rule' => 'Use Bootstrap 5 components and the existing page/modal/DataTable patterns. Primary actions use `btn-primary`; destructive actions use `btn-danger`; include `csrf_field()` in modal forms.',
        ],
    ];
}

function bp_scan(string $root): array
{
    $root = rtrim(str_replace('\\', '/', realpath($root) ?: $root), '/');

    $pages = [];
    foreach (bp_collect_files($root . '/pages', 'php') as $file) {
        $source = bp_read($file);
        $relative = bp_rel($file, $root);
        $afterPages = substr($relative, strlen('pages/'));
        $module = explode('/', $afterPages)[0] ?: 'root';

        $pages[] = [
            'path' => $relative,
            'module' => $module,
            'partial' => str_starts_with(basename($file), '_'),
            'placeholder' => str_contains($source, 'templates/placeholder.php'),
            'bootstrap' => bp_page_uses_bootstrap($file, $source),
            'guards' => bp_extract_guards($source),
            'permissions' => bp_extract_permissions($source),
            'roles' => bp_extract_roles($source),
            'active_page' => bp_first_match('/\$activePage\s*=\s*\'([^\']+)\'/', $source),
            'title' => bp_first_match('/\$pageTitle\s*=\s*\'([^\']+)\'/', $source),
            'lines' => substr_count($source, "\n") + 1,
        ];
    }

    $ajax = [];
    foreach (bp_collect_files($root . '/ajax', 'php') as $file) {
        $source = bp_read($file);
        $relative = bp_rel($file, $root);
        $afterAjax = substr($relative, strlen('ajax/'));
        $module = explode('/', $afterAjax)[0] ?: 'root';

        $ajax[] = [
            'path' => $relative,
            'module' => $module,
            'bootstrap' => str_contains($source, 'bootstrap.php'),
            'guards' => bp_extract_guards($source),
            'permissions' => bp_extract_permissions($source),
            'roles' => bp_extract_roles($source),
            'csrf' => preg_match('/\bcsrf_(?:require|validate)\s*\(/', $source) === 1,
            'post' => str_contains($source, '$_POST'),
            'get' => str_contains($source, '$_GET'),
            'lines' => substr_count($source, "\n") + 1,
        ];
    }

    $helpers = [];
    foreach (bp_collect_files($root . '/helpers', 'php') as $file) {
        $source = bp_read($file);
        $functions = bp_php_functions($source);

        $helpers[] = [
            'path' => bp_rel($file, $root),
            'functions' => $functions,
            'lines' => substr_count($source, "\n") + 1,
        ];
    }

    $migrationFiles = bp_collect_files($root . '/database/migrations', 'sql');
    $tables = [];
    foreach ($migrationFiles as $file) {
        $sql = bp_strip_sql_comments(bp_read($file));

        preg_match_all('/CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+`?([A-Za-z0-9_]+)`?/i', $sql, $created);
        foreach ($created[1] ?? [] as $table) {
            $tables[] = $table;
        }

        preg_match_all('/ALTER\s+TABLE\s+`?([A-Za-z0-9_]+)`?/i', $sql, $altered);
        foreach ($altered[1] ?? [] as $table) {
            $tables[] = $table;
        }
    }

    $tables = array_values(array_unique($tables));
    sort($tables);

    $testFiles = bp_collect_files($root . '/tests', 'php');
    $testNames = array_map('basename', $testFiles);

    $jsFiles = [];
    foreach (bp_collect_files($root . '/assets/js', 'js') as $file) {
        $jsFiles[] = [
            'path' => bp_rel($file, $root),
            'bytes' => (int) filesize($file),
        ];
    }
    usort($jsFiles, static fn(array $a, array $b): int => $b['bytes'] <=> $a['bytes']);

    $cssFiles = [];
    foreach (bp_collect_files($root . '/assets/css', 'css') as $file) {
        $cssFiles[] = [
            'path' => bp_rel($file, $root),
            'bytes' => (int) filesize($file),
        ];
    }
    usort($cssFiles, static fn(array $a, array $b): int => $b['bytes'] <=> $a['bytes']);

    $modules = [];
    foreach ($pages as $page) {
        $name = $page['module'];
        if (!isset($modules[$name])) {
            $modules[$name] = ['pages' => [], 'ajax' => [], 'permissions' => [], 'placeholder' => false, 'placeholder_pages' => 0];
        }
        $modules[$name]['pages'][] = $page['path'];
        if ($page['placeholder']) {
            $modules[$name]['placeholder'] = true;
            $modules[$name]['placeholder_pages']++;
        }
        $modules[$name]['permissions'] = array_merge($modules[$name]['permissions'], $page['permissions']);
    }

    foreach ($ajax as $endpoint) {
        $name = $endpoint['module'];
        if (!isset($modules[$name])) {
            $modules[$name] = ['pages' => [], 'ajax' => [], 'permissions' => [], 'placeholder' => false, 'placeholder_pages' => 0];
        }
        $modules[$name]['ajax'][] = $endpoint['path'];
        $modules[$name]['permissions'] = array_merge($modules[$name]['permissions'], $endpoint['permissions']);
    }

    foreach ($modules as &$module) {
        $module['permissions'] = array_values(array_unique($module['permissions']));
        sort($module['permissions']);
        sort($module['pages']);
        sort($module['ajax']);

        $pageCount = count($module['pages']);
        if ($pageCount > 0 && $module['placeholder_pages'] === $pageCount) {
            $module['status'] = 'placeholder';
        } elseif ($module['placeholder_pages'] > 0) {
            $module['status'] = 'mixed';
        } else {
            $module['status'] = 'active';
        }
    }
    unset($module);
    ksort($modules);

    $gaps = [];

    $placeholders = array_values(array_map(
        static fn(array $page): string => $page['path'],
        array_filter($pages, static fn(array $page): bool => $page['placeholder'])
    ));
    if ($placeholders !== []) {
        $gaps[] = [
            'id' => 'placeholder-pages',
            'summary' => count($placeholders) . ' module pages are still placeholder templates.',
            'items' => $placeholders,
        ];
    }

    $databaseSource = bp_read($root . '/config/database.php');
    if (preg_match('/class\s+MySQLToSQLitePDO\s+extends\s+PDO\s*\{\s*\}/s', $databaseSource) === 1) {
        $gaps[] = [
            'id' => 'sqlite-translation-empty',
            'summary' => 'MySQLToSQLitePDO is an empty class, so the documented SQLite translation layer is not implemented.',
            'items' => ['config/database.php'],
        ];
    }

    if (is_file($root . '/setup.php') && (int) filesize($root . '/setup.php') === 0) {
        $gaps[] = [
            'id' => 'setup-empty',
            'summary' => 'setup.php exists but is empty.',
            'items' => ['setup.php'],
        ];
    }

    $unguarded = [];
    foreach ($ajax as $endpoint) {
        if ($endpoint['guards'] === []) {
            $unguarded[] = $endpoint['path'];
        }
    }
    if ($unguarded !== []) {
        $gaps[] = [
            'id' => 'ajax-without-auth',
            'summary' => count($unguarded) . ' AJAX endpoints have no recognizable authentication guard.',
            'items' => $unguarded,
        ];
    }

    $withoutCsrf = [];
    foreach ($ajax as $endpoint) {
        if ($endpoint['post'] && !$endpoint['csrf']) {
            $withoutCsrf[] = $endpoint['path'];
        }
    }
    if ($withoutCsrf !== []) {
        $gaps[] = [
            'id' => 'ajax-post-without-csrf',
            'summary' => count($withoutCsrf) . ' AJAX endpoints read $_POST without a recognizable CSRF guard.',
            'items' => $withoutCsrf,
        ];
    }

    $withoutBootstrap = [];
    foreach ($pages as $page) {
        if (!$page['partial'] && !$page['placeholder'] && !$page['bootstrap']) {
            $withoutBootstrap[] = $page['path'];
        }
    }
    if ($withoutBootstrap !== []) {
        $gaps[] = [
            'id' => 'pages-without-bootstrap',
            'summary' => count($withoutBootstrap) . ' full pages do not require bootstrap.php.',
            'items' => $withoutBootstrap,
        ];
    }

    $ajaxWithoutBootstrap = [];
    foreach ($ajax as $endpoint) {
        if (!$endpoint['bootstrap']) {
            $ajaxWithoutBootstrap[] = $endpoint['path'];
        }
    }
    if ($ajaxWithoutBootstrap !== []) {
        $gaps[] = [
            'id' => 'ajax-without-bootstrap',
            'summary' => count($ajaxWithoutBootstrap) . ' AJAX endpoints do not require bootstrap.php.',
            'items' => $ajaxWithoutBootstrap,
        ];
    }

    return [
        'schema' => 1,
        'generated_at' => date('c'),
        'project' => [
            'name' => bp_project_name($root),
            'root' => basename($root),
            'php_version' => PHP_VERSION,
            'stack' => [
                'PHP 8.1 (procedural, no framework)',
                'PDO with MySQL (primary) and SQLite (factory/translation layer)',
                'Bootstrap 5.3 + Bootstrap Icons',
                'jQuery 3.7 + DataTables 1.13',
                'Chart.js 4.4',
                'Dompdf 3.1',
                'Apache on Laragon (Windows)',
            ],
            'entry_points' => ['index.php', 'login.php', 'dashboard.php', 'logout.php', 'migration.php', 'seeder.php'],
        ],
        'counts' => [
            'php_files' => bp_php_file_count($root),
            'pages' => count($pages),
            'ajax' => count($ajax),
            'helpers' => count($helpers),
            'migrations' => count($migrationFiles),
            'tables' => count($tables),
            'tests' => count($testFiles),
            'js_files' => count($jsFiles),
            'css_files' => count($cssFiles),
        ],
        'modules' => $modules,
        'pages' => $pages,
        'ajax' => $ajax,
        'helpers' => $helpers,
        'migrations' => [
            'count' => count($migrationFiles),
            'latest' => $migrationFiles !== [] ? basename(end($migrationFiles)) : null,
            'recent' => array_map('basename', array_slice($migrationFiles, -10)),
            'tables' => $tables,
        ],
        'tests' => [
            'count' => count($testFiles),
            'latest' => $testNames !== [] ? end($testNames) : null,
            'recent' => array_slice($testNames, -15),
        ],
        'assets' => [
            'js' => $jsFiles,
            'css' => $cssFiles,
        ],
        'conventions' => bp_conventions(),
        'known_gaps' => $gaps,
    ];
}

function bp_parse_feature(string $markdown): array
{
    $lines = preg_split('/\r\n|\n/', $markdown) ?: [];
    $title = '';
    $sections = [];
    $current = null;
    $buffer = [];

    foreach ($lines as $line) {
        if (preg_match('/^#\s+(.+)$/', $line, $matches) === 1) {
            $title = trim($matches[1]);
            continue;
        }

        if (preg_match('/^##\s+(.+)$/', $line, $matches) === 1) {
            if ($current !== null) {
                $sections[$current] = trim(implode("\n", $buffer));
            }
            $current = bp_slugify($matches[1]);
            $buffer = [];
            continue;
        }

        if ($current !== null) {
            $buffer[] = $line;
        }
    }

    if ($current !== null) {
        $sections[$current] = trim(implode("\n", $buffer));
    }

    return [
        'title' => $title,
        'slug' => bp_slugify($title),
        'sections' => $sections,
        'raw' => trim($markdown),
    ];
}

function bp_list_items(string $text): array
{
    preg_match_all('/^\s*[-*]\s+(.+)$/m', $text, $matches);

    $items = [];
    foreach ($matches[1] ?? [] as $item) {
        $item = trim($item);
        $item = preg_replace('/^\[[ xX]\]\s*/', '', $item) ?? $item;
        if ($item !== '') {
            $items[] = $item;
        }
    }

    return $items;
}

function bp_required_sections(): array
{
    return [
        'summary',
        'problem',
        'scope',
        'modules',
        'roles-and-permissions',
        'ui',
        'data-model',
        'endpoints',
        'business-rules',
        'acceptance-criteria',
        'tests',
    ];
}

function bp_section_label(string $key): string
{
    $labels = [
        'summary' => 'Summary',
        'problem' => 'Problem',
        'scope' => 'Scope',
        'modules' => 'Modules',
        'roles-and-permissions' => 'Roles and permissions',
        'files' => 'Files',
        'ui' => 'UI',
        'data-model' => 'Data model',
        'endpoints' => 'Endpoints',
        'business-rules' => 'Business rules',
        'acceptance-criteria' => 'Acceptance criteria',
        'tests' => 'Tests',
        'open-questions' => 'Open questions',
    ];

    return $labels[$key] ?? ucwords(str_replace('-', ' ', $key));
}

function bp_validate_feature(array $feature): array
{
    $errors = [];

    if ($feature['title'] === '') {
        $errors[] = 'Missing the top-level "# Feature title" heading.';
    }

    foreach (bp_required_sections() as $key) {
        if (($feature['sections'][$key] ?? '') === '') {
            $errors[] = 'Missing section: ## ' . bp_section_label($key);
        }
    }

    return $errors;
}

function bp_render_project_md(array $manifest): string
{
    $project = $manifest['project'];
    $counts = $manifest['counts'];
    $lines = [];

    $lines[] = '# ' . $project['name'] . ' — Project Blueprint';
    $lines[] = '';
    $lines[] = '> Generated by `blueprint/import.php` on ' . $manifest['generated_at'] . '.';
    $lines[] = '> Re-run the importer after structural changes. Do not edit this file by hand.';
    $lines[] = '';
    $lines[] = '## 1. Stack';
    $lines[] = '';
    foreach ($project['stack'] as $item) {
        $lines[] = '- ' . $item;
    }
    $lines[] = '';
    $lines[] = '## 2. Snapshot';
    $lines[] = '';
    $lines[] = '| Metric | Count |';
    $lines[] = '| --- | ---: |';
    foreach ($counts as $key => $value) {
        $lines[] = '| ' . ucwords(str_replace('_', ' ', (string) $key)) . ' | ' . (int) $value . ' |';
    }
    $lines[] = '';
    $lines[] = 'Entry points: `' . implode('`, `', $project['entry_points']) . '`.';
    $lines[] = '';
    $lines[] = '## 3. Modules';
    $lines[] = '';
    $lines[] = '| Module | Pages | AJAX | Permissions | Status |';
    $lines[] = '| --- | ---: | ---: | --- | --- |';
    foreach ($manifest['modules'] as $name => $module) {
        $status = $module['status'] ?? ($module['placeholder'] ? 'placeholder' : 'active');
        $permissions = $module['permissions'] === [] ? '—' : '`' . implode('`, `', $module['permissions']) . '`';
        $lines[] = '| `' . $name . '` | ' . count($module['pages']) . ' | ' . count($module['ajax']) . ' | ' . $permissions . ' | ' . $status . ' |';
    }
    $lines[] = '';
    $lines[] = '## 4. Data model';
    $lines[] = '';
    $lines[] = 'Tables discovered in `database/migrations/` (' . count($manifest['migrations']['tables']) . '):';
    $lines[] = '';
    $lines[] = '`' . implode('`, `', $manifest['migrations']['tables']) . '`';
    $lines[] = '';
    $lines[] = 'Latest migration: `' . ($manifest['migrations']['latest'] ?? 'none') . '`.';
    $lines[] = '';
    $lines[] = '## 5. Helpers';
    $lines[] = '';
    foreach ($manifest['helpers'] as $helper) {
        $functions = $helper['functions'] === []
            ? 'no functions detected'
            : implode(', ', array_map(static fn(string $name): string => '`' . $name . '()`', $helper['functions']));
        $lines[] = '- `' . $helper['path'] . '` — ' . $functions;
    }
    $lines[] = '';
    $lines[] = '## 6. Non-negotiable conventions';
    $lines[] = '';
    foreach ($manifest['conventions'] as $convention) {
        $lines[] = '- **' . $convention['id'] . '** — ' . $convention['rule'];
    }
    $lines[] = '';
    $lines[] = '## 7. Known gaps';
    $lines[] = '';
    if ($manifest['known_gaps'] === []) {
        $lines[] = '- None detected.';
    } else {
        foreach ($manifest['known_gaps'] as $gap) {
            $lines[] = '- **' . $gap['id'] . '** — ' . $gap['summary'];
            foreach ($gap['items'] as $item) {
                $lines[] = '  - `' . $item . '`';
            }
        }
    }
    $lines[] = '';
    $lines[] = '## 8. Feature workflow';
    $lines[] = '';
    $lines[] = '1. Create a spec: `php blueprint/new-feature.php "Feature Name"`';
    $lines[] = '2. Fill in `blueprint/features/<slug>.md`.';
    $lines[] = '3. Generate the AI brief: `php blueprint/generate.php blueprint/features/<slug>.md`';
    $lines[] = '4. Feed `blueprint/output/<slug>-ai-prompt.md` to the AI.';
    $lines[] = '5. Implement, add the PHP test, run it, and refresh this blueprint with `php blueprint/import.php` when the structure changes.';
    $lines[] = '';

    return implode("\n", $lines);
}

function bp_render_ai_prompt(array $manifest, array $feature): string
{
    $lines = [];
    $lines[] = '# AI Implementation Brief — ' . $feature['title'];
    $lines[] = '';
    $lines[] = 'You are a senior PHP engineer working inside the **NoxRadius** codebase.';
    $lines[] = 'Implement the feature described below without breaking existing behavior.';
    $lines[] = 'Follow the project rules in this brief exactly. If the spec conflicts with a rule, stop and ask.';
    $lines[] = '';
    $lines[] = '## 1. Project snapshot';
    $lines[] = '';
    $lines[] = '- Stack: ' . implode('; ', $manifest['project']['stack']) . '.';
    $lines[] = '- Code size: ' . $manifest['counts']['php_files'] . ' PHP files, ' . $manifest['counts']['pages'] . ' pages, ' . $manifest['counts']['ajax'] . ' AJAX endpoints, ' . $manifest['counts']['helpers'] . ' helpers, ' . $manifest['counts']['migrations'] . ' migrations, ' . $manifest['counts']['tests'] . ' tests.';
    $lines[] = '- Architecture: one PHP file per page (`pages/<module>/<action>.php`), AJAX endpoints in `ajax/<module>/`, shared logic in `helpers/`, layout partials in `templates/partials/`.';
    $lines[] = '- Every web entry point requires `bootstrap.php` once. It sets the timezone, hardens the session cookie, configures error logging and loads the core helpers.';
    $lines[] = '- Database access goes through `helpers/db_helper.php`; the connection is created by `DatabaseFactory` in `config/database.php`.';
    $lines[] = '';
    $lines[] = '## 2. Non-negotiable rules';
    $lines[] = '';
    foreach ($manifest['conventions'] as $convention) {
        $lines[] = '- **' . $convention['id'] . '**: ' . $convention['rule'];
    }
    $lines[] = '';
    $lines[] = '## 3. Relevant existing code';
    $lines[] = '';

    $requestedModules = bp_list_items($feature['sections']['modules'] ?? '');
    $matchedModules = [];
    foreach ($requestedModules as $requested) {
        $key = bp_slugify($requested);
        if (isset($manifest['modules'][$key])) {
            $matchedModules[$key] = $manifest['modules'][$key];
        }
    }

    if ($matchedModules === []) {
        $lines[] = 'The module names in the spec did not match the project map. Pick the correct modules from this list:';
        $lines[] = '';
        $lines[] = '`' . implode('`, `', array_keys($manifest['modules'])) . '`';
        $lines[] = '';
    } else {
        foreach ($matchedModules as $name => $module) {
            $lines[] = '### Module: `' . $name . '`';
            $lines[] = '';
            if ($module['pages'] !== []) {
                $lines[] = 'Pages:';
                foreach ($module['pages'] as $page) {
                    $lines[] = '- `' . $page . '`';
                }
                $lines[] = '';
            }
            if ($module['ajax'] !== []) {
                $lines[] = 'AJAX endpoints:';
                foreach ($module['ajax'] as $endpoint) {
                    $lines[] = '- `' . $endpoint . '`';
                }
                $lines[] = '';
            }
            if ($module['permissions'] !== []) {
                $lines[] = 'Permissions used by this module: `' . implode('`, `', $module['permissions']) . '`.';
                $lines[] = '';
            }
        }
    }

    $explicitFiles = bp_list_items($feature['sections']['files'] ?? '');
    if ($explicitFiles !== []) {
        $lines[] = '### Files named in the spec';
        $lines[] = '';
        foreach ($explicitFiles as $file) {
            $file = trim($file, "` \t");
            $exists = is_file(BP_ROOT . '/' . ltrim($file, '/'));
            $lines[] = '- `' . $file . '`' . ($exists ? ' — existing' : ' — to create');
        }
        $lines[] = '';
    }

    $dataModel = $feature['sections']['data-model'] ?? '';
    preg_match_all('/`([a-z0-9_]+)`/i', $dataModel, $tableMatches);
    $mentionedTables = array_values(array_intersect(
        array_unique($tableMatches[1] ?? []),
        $manifest['migrations']['tables']
    ));

    if ($mentionedTables !== []) {
        $lines[] = '### Tables named in the spec (already exist)';
        $lines[] = '';
        foreach ($mentionedTables as $table) {
            $lines[] = '- `' . $table . '`';
        }
        $lines[] = '';
    }

    $lines[] = '### Existing tables';
    $lines[] = '';
    $lines[] = '`' . implode('`, `', $manifest['migrations']['tables']) . '`';
    $lines[] = '';
    $lines[] = '### Helpers available';
    $lines[] = '';
    foreach ($manifest['helpers'] as $helper) {
        $functions = $helper['functions'] === []
            ? 'no functions detected'
            : implode(', ', array_map(static fn(string $name): string => '`' . $name . '()`', $helper['functions']));
        $lines[] = '- `' . $helper['path'] . '` — ' . $functions;
    }
    $lines[] = '';
    $lines[] = '### Recent test scripts (follow their style)';
    $lines[] = '';
    foreach ($manifest['tests']['recent'] as $test) {
        $lines[] = '- `tests/' . $test . '`';
    }
    $lines[] = '';
    $lines[] = '## 4. Feature specification';
    $lines[] = '';
    $lines[] = $feature['raw'];
    $lines[] = '';
    $lines[] = '## 5. Implementation protocol';
    $lines[] = '';
    $lines[] = '1. Read every file listed above before editing.';
    $lines[] = '2. Write a short plan: files to create/modify, migration, permissions, test.';
    $lines[] = '3. If a schema change is needed, create ONE new migration in `database/migrations/` named `YYYYMMDDHHMMSS_<action>_<description>.sql`. Never edit an existing migration.';
    $lines[] = '4. Implement reusable backend logic in `helpers/`, then expose it through `ajax/<module>/` endpoints.';
    $lines[] = '5. Implement the UI in `pages/<module>/` using Bootstrap 5 and the existing DataTable/modal patterns.';
    $lines[] = '6. Add `tests/test_<slug>_<YYYYMMDD_HHMMSS>.php` covering happy path, validation, authorization and data integrity.';
    $lines[] = '7. Run `php -l` on every changed PHP file, then run the new test and the nearest existing regression tests.';
    $lines[] = '8. Report exactly what changed and the test output. Do not claim success without running the test.';
    $lines[] = '';
    $lines[] = '## 6. Output contract';
    $lines[] = '';
    $lines[] = 'Return your answer in this order:';
    $lines[] = '';
    $lines[] = '1. **Plan** — 5–10 bullets.';
    $lines[] = '2. **Files** — table of path, action (create/modify), purpose.';
    $lines[] = '3. **Migration** — full SQL, or "none".';
    $lines[] = '4. **Code** — full contents for new files; precise diffs for modified files.';
    $lines[] = '5. **Test** — full test script and the command to run it.';
    $lines[] = '6. **Verification** — commands run and their results.';
    $lines[] = '7. **Open questions** — only if something is genuinely ambiguous.';
    $lines[] = '';
    $lines[] = '## 7. Definition of done';
    $lines[] = '';
    $done = [
        'New migration only; no existing migration was edited, renamed or deleted.',
        'Every page and AJAX endpoint enforces authentication and the narrowest permission.',
        'Every mutating endpoint calls `csrf_require()`.',
        'Inputs are trimmed and validated server-side; output is escaped.',
        'Mutations write an audit entry and persist the audit columns.',
        'Business records use soft delete, not hard delete.',
        'Every DataTable has a sequential `#` first column.',
        'A PHP test script was created and passes with exit code 0.',
        'No files were created under `docs/` while the documentation hold is active.',
        'Queries use `db_helper.php` and remain MySQL/SQLite compatible.',
        'No destructive database command was run.',
    ];
    foreach ($done as $item) {
        $lines[] = '- [ ] ' . $item;
    }
    $lines[] = '';
    $lines[] = '## 8. Ask before coding if any of these are unclear';
    $lines[] = '';
    $lines[] = '- The exact permission names and which roles should have them.';
    $lines[] = '- The exact table/column names or whether a new table is preferred.';
    $lines[] = '- Where the UI entry point should live and whether an existing page should be extended.';
    $lines[] = '- Whether existing data needs a backfill or a phased migration.';
    $lines[] = '- Whether external services (SMS, email, OLT, Mikrotik) are in scope or should be stubbed.';
    $lines[] = '';

    return implode("\n", $lines);
}
