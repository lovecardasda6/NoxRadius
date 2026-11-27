<?php

declare(strict_types=1);

/**
 * blueprint/generate.php
 *
 * Combines the project manifest with a feature specification and writes a
 * self-contained AI implementation brief.
 *
 * Usage:
 *   php blueprint/generate.php <spec-path|slug> [--refresh] [--force]
 *
 * Examples:
 *   php blueprint/generate.php blueprint/features/subscriber-bulk-sms.md
 *   php blueprint/generate.php subscriber-bulk-sms
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/lib/blueprint.php';

$args = array_slice($argv, 1);
$refresh = false;
$force = false;
$target = '';

foreach ($args as $arg) {
    if ($arg === '--refresh' || $arg === '-r') {
        $refresh = true;
        continue;
    }

    if ($arg === '--force' || $arg === '-f') {
        $force = true;
        continue;
    }

    if (str_starts_with($arg, '-')) {
        fwrite(STDERR, "Unknown option: {$arg}\n");
        fwrite(STDERR, "Usage: php blueprint/generate.php <spec-path|slug> [--refresh] [--force]\n");
        exit(2);
    }

    if ($target !== '') {
        fwrite(STDERR, "Only one feature spec can be generated at a time.\n");
        exit(2);
    }

    $target = $arg;
}

if ($target === '') {
    fwrite(STDERR, "Usage: php blueprint/generate.php <spec-path|slug> [--refresh] [--force]\n");
    fwrite(STDERR, "Example: php blueprint/generate.php subscriber-bulk-sms\n");
    exit(2);
}

$candidates = [
    $target,
    __DIR__ . '/features/' . $target,
    __DIR__ . '/features/' . $target . '.md',
];

$specFile = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate)) {
        $specFile = $candidate;
        break;
    }
}

if ($specFile === null) {
    fwrite(STDERR, "Feature spec not found: {$target}\n");
    fwrite(STDERR, "Create one first: php blueprint/new-feature.php \"Feature Name\"\n");
    exit(1);
}

$manifestFile = __DIR__ . '/project.json';
$manifest = null;

if (!$refresh && is_file($manifestFile)) {
    $decoded = json_decode(bp_read($manifestFile), true);
    if (is_array($decoded) && isset($decoded['project'], $decoded['modules'], $decoded['conventions'])) {
        $manifest = $decoded;
    }
}

if ($manifest === null) {
    $manifest = bp_scan(BP_ROOT);
    bp_write($manifestFile, bp_json($manifest));
    bp_write(__DIR__ . '/project.md', bp_render_project_md($manifest));
    echo "Project manifest refreshed.\n";
}

$feature = bp_parse_feature(bp_read($specFile));
$errors = bp_validate_feature($feature);

if ($errors !== []) {
    fwrite(STDERR, "Feature spec is incomplete:\n");
    foreach ($errors as $error) {
        fwrite(STDERR, "  - {$error}\n");
    }

    if (!$force) {
        fwrite(STDERR, "\nFill in the missing sections, or re-run with --force to generate anyway.\n");
        exit(1);
    }

    fwrite(STDERR, "\nContinuing because --force was passed.\n");
}

$outputFile = __DIR__ . '/output/' . $feature['slug'] . '-ai-prompt.md';
bp_write($outputFile, bp_render_ai_prompt($manifest, $feature));

$relativeOutput = 'blueprint/output/' . $feature['slug'] . '-ai-prompt.md';

echo "Generated {$relativeOutput}\n";
echo "  Feature:  {$feature['title']}\n";
echo "  Sections: " . count($feature['sections']) . "\n";
echo "  Modules:  " . count($manifest['modules']) . " available\n";
echo "\nPaste that file into your AI coding assistant.\n";
