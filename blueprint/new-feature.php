<?php

declare(strict_types=1);

/**
 * blueprint/new-feature.php
 *
 * Creates a feature specification from blueprint/feature-template.md.
 *
 * Usage:
 *   php blueprint/new-feature.php "Feature Name" [--force]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/lib/blueprint.php';

$args = array_slice($argv, 1);
$force = false;
$nameParts = [];

foreach ($args as $arg) {
    if ($arg === '--force' || $arg === '-f') {
        $force = true;
        continue;
    }

    if (str_starts_with($arg, '-')) {
        fwrite(STDERR, "Unknown option: {$arg}\n");
        fwrite(STDERR, "Usage: php blueprint/new-feature.php \"Feature Name\" [--force]\n");
        exit(2);
    }

    $nameParts[] = $arg;
}

$name = trim(implode(' ', $nameParts));

if ($name === '') {
    fwrite(STDERR, "Usage: php blueprint/new-feature.php \"Feature Name\" [--force]\n");
    fwrite(STDERR, "Example: php blueprint/new-feature.php \"Subscriber Bulk SMS\"\n");
    exit(2);
}

$slug = bp_slugify($name);

if ($slug === '') {
    fwrite(STDERR, "The feature name must contain at least one letter or number.\n");
    exit(2);
}

$templateFile = __DIR__ . '/feature-template.md';

if (!is_file($templateFile)) {
    fwrite(STDERR, "Missing template: blueprint/feature-template.md\n");
    exit(1);
}

$target = __DIR__ . '/features/' . $slug . '.md';

if (is_file($target) && !$force) {
    fwrite(STDERR, "Feature spec already exists: blueprint/features/{$slug}.md\n");
    fwrite(STDERR, "Use --force to overwrite it.\n");
    exit(1);
}

$template = bp_read($templateFile);

$content = str_replace(
    ['{{FEATURE_NAME}}', '{{SLUG}}', '{{DATE}}'],
    [$name, $slug, date('Y-m-d')],
    $template
);

bp_write($target, $content);

echo "Created blueprint/features/{$slug}.md\n";
echo "Next: fill in every section, then run:\n";
echo "  php blueprint/generate.php blueprint/features/{$slug}.md\n";
