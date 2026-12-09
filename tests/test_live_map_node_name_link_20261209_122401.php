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

$page = file_get_contents($root . '/pages/networks/live-map.php');
check('live map page exists', $page !== false);
check('live map still requires networks.view', strpos($page, "auth_require_permission('networks.view')") !== false);
check('live map still cache-busts live-map.js', strpos($page, 'live-map.js?v=') !== false);

// --------------------------------------------------------- stat tiles gone
check('stat tiles row removed', strpos($page, 'stat-tile') === false && strpos($page, 'statTotal') === false
    && strpos($page, 'statActive') === false && strpos($page, 'statInactive') === false && strpos($page, 'statMapped') === false);
check('active-count loop removed with the tiles', strpos($page, '$activeCount') === false && strpos($page, '$total - $activeCount') === false);
check('map point count hint still present', strpos($page, 'id="mapPointCountHint"') !== false);

// ------------------------------------------------------------- card removal
check('map is no longer wrapped in a card', strpos($page, 'class="card"') === false && strpos($page, 'card-header') === false && strpos($page, 'card-body') === false);
$pageContentPos = strpos($page, 'class="page-content"');
$liveMapPos = strpos($page, '<div id="liveMap">');
check('map sits directly inside page-content', $pageContentPos !== false && $liveMapPos !== false && $pageContentPos < $liveMapPos);
check('add strip still inside page-content before the map', strpos($page, 'id="mapAddTypeBar"') !== false && strpos($page, 'id="mapAddTypeBar"') < $liveMapPos);
check('filter strip still inside page-content before the map', strpos($page, 'id="mapTypeFilterBar"') !== false && strpos($page, 'id="mapTypeFilterBar"') < $liveMapPos);
check('map height reclaimed after tiles/card removal', strpos($page, 'height: calc(100vh - 120px)') !== false);
check('page-content has no scrollbar (flex column, overflow hidden)', strpos($page, '.page-content {') !== false && strpos($page, 'display: flex;') !== false && strpos($page, 'flex-direction: column;') !== false && strpos($page, 'overflow: hidden;') !== false);
check('main fills exactly one viewport height', strpos($page, '.main {') !== false && strpos($page, 'height: 100vh;') !== false);
check('map flexes to remaining space without overflowing', strpos($page, '#liveMap {') !== false && strpos($page, 'flex: 1 1 auto;') !== false && strpos($page, 'min-height: 0;') !== false);

// --------------------------------------------------------------- name links
check('label link CSS present and clickable', strpos($page, '.node-label-link') !== false && strpos($page, 'pointer-events: auto') !== false);
check('popup name link CSS present', strpos($page, '.leaflet-popup-content .nap-name a') !== false);
check('node-view page exists', is_file($root . '/pages/networks/node-view.php'));

// --------------------------------------------------------------------- JS
$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('JS builds node-view urls by id', strpos($js, 'function nodeViewUrl(') !== false && strpos($js, '"node-view.php?id="') !== false);
check('label name is a new-tab link', strpos($js, 'node-label-link') !== false && strpos($js, 'target="_blank"') !== false && strpos($js, 'rel="noopener"') !== false);
check('label link still escapes the node name', strpos($js, 'escHtml(name)') !== false);
check('map markers pass their id to the label', strpos($js, 'nap.id') !== false && strpos($js, 'bindNodeLabel(') !== false);
check('marker popup name is a new-tab link', strpos($js, 'napNameHtml') !== false && strpos($js, 'nodeViewUrl(nap.id)') !== false);
check('focus marker name links when a focus id is present', strpos($js, 'nodeViewUrl(focusId)') !== false);
check('picking ignores clicks on links', strpos($js, 'closest("a")') !== false);
check('JS no longer maintains removed stat tiles', strpos($js, 'bumpStat') === false && strpos($js, 'updateCounts') === false);
check('add strip buttons start unpressed (sync on build)', substr_count($js, 'syncAddButtons();') >= 2);
check('per-type marker colours and permanent labels preserved', strpos($js, 'markerColor = typeStyle.color') !== false && strpos($js, 'permanent: true') !== false);

$nodeBin = trim((string) @shell_exec('where node 2>nul'));
if ($nodeBin !== '') {
    $nodeBin = strtok($nodeBin, "\r\n");
    $out = [];
    $code = 1;
    exec('"' . $nodeBin . '" --check ' . escapeshellarg($root . '/assets/js/live-map.js') . ' 2>&1', $out, $code);
    check('live-map.js passes node --check', $code === 0);
} else {
    echo "SKIP: live-map.js node --check (node not on PATH)\n";
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
