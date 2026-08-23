<?php

declare(strict_types=1);

$pass = 0;
$fail = 0;
function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS: $name\n"; }
    else { $fail++; echo "FAIL: $name\n"; }
}

// Manifest
$manifestRaw = file_get_contents('C:/laragon/www/NoxRadius/assets/pwa/subscriber-manifest.json');
check('subscriber manifest exists', $manifestRaw !== false);
$manifest = json_decode((string) $manifestRaw, true);
check('manifest is valid json', is_array($manifest));
check('manifest scoped to subscriber portal', ($manifest['scope'] ?? '') === '../pages/subscriber-portal/');
check('manifest start_url is portal index', ($manifest['start_url'] ?? '') === '../pages/subscriber-portal/index.php');
check('manifest uses portable relative paths', strpos($manifestRaw, '/NoxRadius/') === false);
check('manifest declares standalone display', ($manifest['display'] ?? '') === 'standalone');
check('manifest has 192 and 512 icons',
    in_array('192x192', array_column($manifest['icons'] ?? [], 'sizes'), true)
    && in_array('512x512', array_column($manifest['icons'] ?? [], 'sizes'), true));

// Service worker
$sw = file_get_contents('C:/laragon/www/NoxRadius/assets/pwa/subscriber-sw.js');
check('service worker exists', $sw !== false);
check('sw cache namespaced for subscriber', strpos($sw, '"noxradius-subscriber-v1"') !== false);
check('sw network-first for portal pages', strpos($sw, 'url.pathname.indexOf("/pages/subscriber-portal/")') !== false);
check('sw falls back to cache when offline', strpos($sw, 'caches.match(request)') !== false);
check('sw uses portable relative precache', strpos($sw, '/NoxRadius/') === false && strpos($sw, '"../css/auth.css"') !== false);

// Registration + install script
$pwaJs = file_get_contents('C:/laragon/www/NoxRadius/assets/js/subscriber-pwa.js');
check('pwa register script exists', $pwaJs !== false);
check('registers subscriber-sw.js', strpos($pwaJs, 'assets/pwa/subscriber-sw.js') !== false);
check('handles beforeinstallprompt', strpos($pwaJs, 'beforeinstallprompt') !== false);
check('reveals installAppBtn', strpos($pwaJs, 'installAppBtn') !== false);

// Pages wired up
foreach (['login.php', 'register.php', 'index.php', 'account.php'] as $page) {
    $html = file_get_contents('C:/laragon/www/NoxRadius/pages/subscriber-portal/' . $page);
    check("$page links manifest", strpos($html, '../../assets/pwa/subscriber-manifest.json') !== false);
    check("$page has theme-color meta", strpos($html, '<meta name="theme-color" content="#2563eb">') !== false);
    check("$page loads pwa script", strpos($html, 'assets/js/subscriber-pwa.js') !== false);
}

$topbar = file_get_contents('C:/laragon/www/NoxRadius/pages/subscriber-portal/_topbar.php');
check('topbar has install app button', strpos($topbar, 'id="installAppBtn"') !== false);

// Technician PWA untouched
check('technician sw still present', file_exists('C:/laragon/www/NoxRadius/assets/pwa/sw.js'));
check('technician manifest untouched', strpos(
    (string) file_get_contents('C:/laragon/www/NoxRadius/assets/pwa/manifest.json'),
    '"name": "NoxRadius Team"'
) !== false);

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail === 0 ? 0 : 1);
