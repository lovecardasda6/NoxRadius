<?php

declare(strict_types=1);

/**
 * blueprint/import.php
 *
 * Scans the project this kit is installed in and writes:
 *   blueprint/project.json  machine-readable project manifest
 *   blueprint/project.md    human-readable project blueprint
 *
 * Usage:
 *   php blueprint/import.php [--quiet]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/lib/blueprint.php';

$options = array_slice($argv, 1);
$quiet = in_array('--quiet', $options, true) || in_array('-q', $options, true);

foreach ($options as $option) {
    if (!in_array($option, ['--quiet', '-q'], true)) {
        fwrite(STDERR, "Unknown option: {$option}\n");
        fwrite(STDERR, "Usage: php blueprint/import.php [--quiet]\n");
        exit(2);
    }
}

$manifest = bp_scan(BP_ROOT);

bp_write(__DIR__ . '/project.json', bp_json($manifest));
bp_write(__DIR__ . '/project.md', bp_render_project_md($manifest));

if ($quiet) {
    exit(0);
}

echo $manifest['project']['name'] . " blueprint imported.\n";
echo "  Root:         " . BP_ROOT . "\n";
echo "  Pages:        " . $manifest['counts']['pages'] . "\n";
echo "  AJAX:         " . $manifest['counts']['ajax'] . "\n";
echo "  Helpers:      " . $manifest['counts']['helpers'] . "\n";
echo "  Migrations:   " . $manifest['counts']['migrations'] . "\n";
echo "  Tables:       " . $manifest['counts']['tables'] . "\n";
echo "  Tests:        " . $manifest['counts']['tests'] . "\n";
echo "  Known gaps:   " . count($manifest['known_gaps']) . "\n";
echo "\n";
echo "Wrote blueprint/project.json and blueprint/project.md\n";
echo "Next: php blueprint/new-feature.php \"My Feature\"\n";
