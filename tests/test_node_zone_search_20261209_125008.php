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

// ------------------------------------------------------------------ nodes.php
$nodes = file_get_contents($root . '/pages/networks/nodes.php');
check('nodes page exists', $nodes !== false);
check('nodes modal zone is a dropdown select (no text input)', strpos($nodes, '<select class="form-select" id="zone_id" name="zone_id">') !== false && strpos($nodes, 'id="zoneSearch"') === false);
check('nodes modal zone dropdown has No Zone + zone options', strpos($nodes, '<option value="">No Zone</option>') !== false && strpos($nodes, "htmlspecialchars(\$z['zone_code'])") !== false);
check('nodes modal has no zone datalist/hidden input', strpos($nodes, 'id="zoneDatalist"') === false && strpos($nodes, '<input type="hidden" id="zone_id"') === false);
check('nodes zone field is always visible (no NAP-only gating)', strpos($nodes, '<div class="col-md-6" id="zoneFieldWrap">') !== false && strpos($nodes, '$("#zoneFieldWrap").removeClass("d-none")') !== false);
check('nodes type list includes Distribution and Electric Post matching live-map types', strpos($nodes, "'Distribution', 'Electric Post'") !== false);
check('nodes zone field still submits through the node form', strpos($nodes, 'id="nodeForm"') !== false);
check('nodes page cache-busts crud.js so zone population updates apply', strpos($nodes, 'crud.js?v=') !== false && strpos($nodes, 'filemtime') !== false);
check('nodes page no longer carries the zone search resolver', strpos($nodes, 'resolveZoneInput') === false && strpos($nodes, 'NX_ZONE_MAP') === false);

// ------------------------------------------------------------------ crud.js
$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js exists', $crud !== false);
check('crud edit fills the zone dropdown from the row', strpos($crud, '$("#zone_id").val(row.data("zone-id")') !== false);
check('crud add resets the zone dropdown', strpos($crud, '$("#zone_id").val("");') !== false);
check('crud no longer references the removed zone search input', strpos($crud, 'zoneSearch') === false);
check('crud edit matches legacy lowercase types case-insensitively', strpos($crud, 'wantedType') !== false && strpos($crud, 'toLowerCase() === wantedType') !== false);

// --------------------------------------------------------------- node-view.php
$view = file_get_contents($root . '/pages/networks/node-view.php');
check('node view exists', $view !== false);
check('node view zone is a dropdown select (no text input)', strpos($view, '<select class="form-select" id="edit_zone_id" name="zone_id">') !== false && strpos($view, 'id="edit_zone_search"') === false);
check('node view zone dropdown preselects the current zone', strpos($view, "(int) (\$node['zone_id'] ?? 0) === (int) \$z['id'] ? ' selected'") !== false);
check('node view has no zone datalist/hidden input', strpos($view, 'id="editZoneDatalist"') === false && strpos($view, '<input type="hidden" id="edit_zone_id"') === false);
check('node view zone field is always visible (no NAP-only gating)', strpos($view, '$("#editZoneWrap").removeClass("d-none")') !== false);
check('node view preselects type case-insensitively (legacy nap values)', strpos($view, 'strcasecmp((string) $node[\'type\'], $t) === 0') !== false);
check('node view edit form still posts to nodes save endpoint', strpos($view, 'ajax/networks/save.php') !== false);
check('node view cache-busts crud.js', strpos($view, 'crud.js?v=') !== false && strpos($view, 'filemtime') !== false);
check('node view no longer carries the zone search resolver', strpos($view, 'resolveEditZoneInput') === false && strpos($view, 'NX_ZONE_MAP') === false);

// ------------------------------------------------------------------ syntax
$nodeBin = trim((string) @shell_exec('where node 2>nul'));
if ($nodeBin !== '') {
    $nodeBin = strtok($nodeBin, "\r\n");
    $out = [];
    $code = 1;
    exec('"' . $nodeBin . '" --check ' . escapeshellarg($root . '/assets/js/crud.js') . ' 2>&1', $out, $code);
    check('crud.js passes node --check', $code === 0);
} else {
    echo "SKIP: crud.js node --check (node not on PATH)\n";
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
