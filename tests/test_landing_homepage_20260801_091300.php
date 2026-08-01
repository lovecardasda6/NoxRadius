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

$root = dirname(__DIR__);

check('index.php exists', is_file($root . '/index.php'));

$html = file_get_contents($root . '/index.php');
check('index.php is readable', $html !== false);

check('html doctype present', strpos($html, '<!DOCTYPE html>') !== false);
check('has Bootstrap CSS', strpos($html, 'bootstrap@5.3.3') !== false);
check('has local stylesheet', strpos($html, 'assets/css/style.css') !== false);
check('has local script', strpos($html, 'assets/js/main.js') !== false);
check('has theme toggle button', strpos($html, 'data-theme-toggle') !== false);

$sections = ['overview', 'features', 'architecture', 'stack', 'contact'];
foreach ($sections as $section) {
    check("has section id=$section", strpos($html, 'id="' . $section . '"') !== false);
}

check('has hero heading', strpos($html, '<h1>') !== false);
check('mentions FreeRadius', stripos($html, 'FreeRadius') !== false);
check('mentions Mikrotik', stripos($html, 'Mikrotik') !== false);
check('mentions OLT', stripos($html, 'OLT') !== false);
check('has feature tiles', strpos($html, 'feature-tile') !== false);
check('has architecture flow', strpos($html, 'arch-step') !== false);
check('has stats strip', strpos($html, 'stat-strip') !== false);
check('has footer', strpos($html, '<footer') !== false);
check('has login link', strpos($html, 'login.php') !== false);
check('no rounded corners (tile UI radius zero)', strpos($html, 'border-radius') === false);
check('htmlspecialchars used for dynamic output', substr_count($html, 'htmlspecialchars(') >= 5);
check('no dashboard widgets (charts canvas)', strpos($html, 'canvas') === false);
check('no dashboard widgets (DataTable)', strpos($html, 'onlineTable') === false);

$css = file_get_contents($root . '/assets/css/style.css');
check('style.css readable', $css !== false);
check('style.css forces zero radius globally', strpos($css, 'border-radius: var(--nx-radius) !important') !== false);
check('style.css has dark theme vars', strpos($css, '[data-bs-theme="dark"]') !== false);
check('style.css has hero styles', strpos($css, '.hero') !== false);
check('style.css has feature tile styles', strpos($css, '.feature-tile') !== false);
check('style.css has footer styles', strpos($css, '.footer') !== false);

$js = file_get_contents($root . '/assets/js/main.js');
check('main.js readable', $js !== false);
check('main.js has theme toggle', strpos($js, 'data-theme-toggle') !== false);
check('main.js has scroll spy', strpos($js, 'initScrollSpy') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
