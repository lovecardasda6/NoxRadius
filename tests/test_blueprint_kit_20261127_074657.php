<?php

declare(strict_types=1);

$pass = 0;
$fail = 0;

function check(string $name, bool $ok): void
{
    global $pass, $fail;

    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name\n";
    }
}

require_once __DIR__ . '/../blueprint/lib/blueprint.php';

$root = BP_ROOT;
$blueprintDir = $root . '/blueprint';

check('blueprint directory exists', is_dir($blueprintDir));
check('blueprint library exists', is_file($blueprintDir . '/lib/blueprint.php'));
check('blueprint importer exists', is_file($blueprintDir . '/import.php'));
check('blueprint new-feature command exists', is_file($blueprintDir . '/new-feature.php'));
check('blueprint generator exists', is_file($blueprintDir . '/generate.php'));
check('blueprint feature template exists', is_file($blueprintDir . '/feature-template.md'));
check('blueprint example feature exists', is_file($blueprintDir . '/features/example-subscriber-bulk-sms.md'));
check('blueprint README exists', is_file($blueprintDir . '/README.md'));

$template = bp_read($blueprintDir . '/feature-template.md');
foreach (bp_required_sections() as $section) {
    check('template has section: ' . $section, strpos($template, '## ' . bp_section_label($section)) !== false);
}
check('template has feature name placeholder', strpos($template, '{{FEATURE_NAME}}') !== false);
check('template has slug placeholder', strpos($template, '{{SLUG}}') !== false);

$spec = bp_read($blueprintDir . '/features/example-subscriber-bulk-sms.md');
$feature = bp_parse_feature($spec);
check('example feature title parsed', $feature['title'] === 'Subscriber Bulk SMS');
check('example feature slug parsed', $feature['slug'] === 'subscriber-bulk-sms');
check('example feature has all sections', bp_validate_feature($feature) === []);

$invalid = bp_validate_feature(['title' => '', 'sections' => []]);
check('validator rejects empty feature', count($invalid) > 0);
check('slugify normalizes punctuation', bp_slugify('Hello, World!') === 'hello-world');
check('SQL comment stripper removes header comments', strpos(bp_strip_sql_comments("-- ALTER TABLE ADD COLUMN\nSELECT 1"), 'ALTER TABLE') === false);

$manifest = bp_scan($root);
check('manifest has project name', $manifest['project']['name'] === 'NoxRadius');
check('manifest counts pages', ($manifest['counts']['pages'] ?? 0) >= 80);
check('manifest counts AJAX endpoints', ($manifest['counts']['ajax'] ?? 0) >= 100);
check('manifest counts migrations', ($manifest['counts']['migrations'] ?? 0) >= 100);
check('manifest has subscribers module', isset($manifest['modules']['subscribers']));
check('manifest has sms-gateway module', isset($manifest['modules']['sms-gateway']));
check('manifest has mixed module status', isset($manifest['modules']['networks']['status']) && $manifest['modules']['networks']['status'] === 'mixed');
check('manifest tables include subscribers', in_array('subscribers', $manifest['migrations']['tables'], true));
check('manifest tables include sms_templates', in_array('sms_templates', $manifest['migrations']['tables'], true));
check('manifest does not invent ADD table', !in_array('ADD', $manifest['migrations']['tables'], true));
check('manifest lists top-level helper functions', in_array('sms_gateway_send', bp_php_functions(bp_read($root . '/helpers/sms_gateway.php')), true));
check('manifest skips class methods', !in_array('__construct', bp_php_functions(bp_read($root . '/helpers/olt.php')), true));

$gapIds = array_column($manifest['known_gaps'], 'id');
check('no pages-without-bootstrap gap', !in_array('pages-without-bootstrap', $gapIds, true));
check('no ajax-without-bootstrap gap', !in_array('ajax-without-bootstrap', $gapIds, true));

$jsonPath = $blueprintDir . '/project.json';
$decoded = json_decode(bp_read($jsonPath), true);
check('project.json is valid JSON', is_array($decoded));
check('project.json has generated_at', is_array($decoded) && isset($decoded['generated_at']));
check('project.json has modules', is_array($decoded) && isset($decoded['modules']['subscribers']));

$projectMarkdown = bp_read($blueprintDir . '/project.md');
check('project.md has title', strpos($projectMarkdown, '# NoxRadius — Project Blueprint') !== false);
check('project.md has stack section', strpos($projectMarkdown, '## 1. Stack') !== false);
check('project.md has module table', strpos($projectMarkdown, '## 3. Modules') !== false);
check('project.md has data model', strpos($projectMarkdown, '## 4. Data model') !== false);
check('project.md has conventions', strpos($projectMarkdown, '**migrations**') !== false);

$promptPath = $blueprintDir . '/output/subscriber-bulk-sms-ai-prompt.md';
check('AI prompt was generated', is_file($promptPath));
$prompt = bp_read($promptPath);
check('AI prompt has title', strpos($prompt, '# AI Implementation Brief — Subscriber Bulk SMS') !== false);
check('AI prompt has project snapshot', strpos($prompt, '## 1. Project snapshot') !== false);
check('AI prompt has rules', strpos($prompt, '**migrations**') !== false && strpos($prompt, '**datatables**') !== false);
check('AI prompt has subscribers module', strpos($prompt, '### Module: `subscribers`') !== false);
check('AI prompt has sms-gateway module', strpos($prompt, '### Module: `sms-gateway`') !== false);
check('AI prompt has files named in spec', strpos($prompt, '### Files named in the spec') !== false);
check('AI prompt annotates existing files', strpos($prompt, '`pages/subscribers/index.php`') !== false && strpos($prompt, 'existing') !== false);
check('AI prompt does not double-wrap file paths', strpos($prompt, '``pages/subscribers/index.php``') === false);
check('AI prompt has full feature spec', strpos($prompt, '## 4. Feature specification') !== false);
check('AI prompt has output contract', strpos($prompt, '## 6. Output contract') !== false);
check('AI prompt has definition of done', strpos($prompt, '## 7. Definition of done') !== false);
check('AI prompt has ask-before-coding section', strpos($prompt, '## 8. Ask before coding') !== false);

foreach (['import.php', 'new-feature.php', 'generate.php'] as $script) {
    $source = bp_read($blueprintDir . '/' . $script);
    check($script . ' is CLI-only', strpos($source, "PHP_SAPI !== 'cli'") !== false);
}

$htaccess = bp_read($blueprintDir . '/.htaccess');
check('blueprint denies web access', strpos($htaccess, 'Require all denied') !== false);
check('output ignores generated prompts', strpos(bp_read($blueprintDir . '/output/.gitignore'), '*') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
