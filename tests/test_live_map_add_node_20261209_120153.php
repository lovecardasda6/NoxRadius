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
check('add capability derived from networks.manage', strpos($page, "\$canManage = auth_can('networks.manage')") !== false);
check('page still cache-busts live-map.js', strpos($page, 'live-map.js?v=') !== false && strpos($page, 'filemtime') !== false);
check('NX_CAN_ADD_NODE exposed to JS', strpos($page, 'NX_CAN_ADD_NODE') !== false);

// ------------------------------------------------------- + type strip
check('old header Add Node button removed', strpos($page, 'id="btnAddMapNode"') === false);
check('old type dropdown select removed', strpos($page, 'id="addNodeTypeSelect"') === false);
$managePos = strpos($page, 'if ($canManage)');
$stripPos = strpos($page, 'id="mapAddTypeBar"');
check('+ type strip only rendered for managers', $managePos !== false && $stripPos !== false && $managePos < $stripPos);
check('+ type strip sits above the filter strip and map', $stripPos !== false && $stripPos < strpos($page, 'id="mapTypeFilterBar"') && $stripPos < strpos($page, 'id="liveMap"'));
check('add node types exposed to JS', strpos($page, 'NX_ADD_NODE_TYPES') !== false);
check('picking hint bar present', strpos($page, 'id="addNodeTypeBar"') !== false && strpos($page, 'id="addNodeTypeHintType"') !== false);
check('picking hint instructs to click the map', strpos($page, 'Click on the map to place the') !== false && strpos($page, 'pin, then fill in the details') !== false);
check('hint bar has cancel button', strpos($page, 'id="btnCancelAddNode"') !== false);

// ------------------------------------------------------------- type list
foreach (['NAP', 'Distribution', 'Electric Post', 'Repair Location', 'Subscriber Location'] as $requiredType) {
    check("type list includes $requiredType", strpos($page, "'$requiredType'") !== false);
}
foreach (['OLT', 'Splitter', 'Access Point', 'Tower', 'Other'] as $standardType) {
    check("type list keeps standard type $standardType", strpos($page, "'$standardType'") !== false);
}

// ------------------------------------------------------------------ modal
check('add-node modal present', strpos($page, 'id="addNodeModal"') !== false);
check('map node form present', strpos($page, 'id="mapNodeForm"') !== false);
check('form carries CSRF field', strpos($page, 'csrf_field()') !== false);
check('form has name field', strpos($page, 'name="name"') !== false && strpos($page, 'for="mapNodeName"') !== false);
check('form has type select', strpos($page, 'name="type"') !== false && strpos($page, 'id="mapNodeType"') !== false);
check('form has latitude field', strpos($page, 'name="latitude"') !== false && strpos($page, 'id="mapNodeLat"') !== false);
check('form has longitude field', strpos($page, 'name="longitude"') !== false && strpos($page, 'id="mapNodeLng"') !== false);
check('form has parent select', strpos($page, 'name="parent_id"') !== false);
check('form has ports and coverage fields', strpos($page, 'name="ports"') !== false && strpos($page, 'name="coverage_m"') !== false);
check('form has line color field', strpos($page, 'name="line_color"') !== false);
check('form has zone select', strpos($page, 'name="zone_id"') !== false);
check('form has is_active switch checked by default', strpos($page, 'name="is_active"') !== false && strpos($page, 'id="mapNodeActive" name="is_active" value="1" checked') !== false);
check('form has note field', strpos($page, 'name="note"') !== false);
check('form has inline error area', strpos($page, 'id="mapNodeError"') !== false);
check('form has save button', strpos($page, 'id="mapNodeSaveBtn"') !== false && strpos($page, 'Save Node') !== false);
check('non-admin hint mentions Unconfirmed', strpos($page, 'appear under Unconfirmed') !== false);

// ------------------------------------------------------------ stat tiles
foreach (['statTotal', 'statActive', 'statInactive', 'statMapped'] as $statId) {
    check("removed stat tile $statId absent", strpos($page, 'id="' . $statId . '"') === false);
}
check('stat tile markup removed from page', strpos($page, 'stat-tile') === false);
check('map point count hint still present', strpos($page, 'id="mapPointCountHint"') !== false);
check('crosshair cursor style for picking mode', strpos($page, '#liveMap.adding-node') !== false && strpos($page, 'cursor: crosshair') !== false);

// --------------------------------------------------------------------- JS
$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('JS reads NX_CAN_ADD_NODE', strpos($js, 'NX_CAN_ADD_NODE') !== false);
check('JS registers a map click handler', strpos($js, 'map.on("click"') !== false);
check('JS only opens the picker flow while adding', strpos($js, 'if (!addingNode) return;') !== false);
check('JS prefills lat/lng from the click with 7 decimals', strpos($js, 'latlng.lat.toFixed(7)') !== false && strpos($js, 'latlng.lng.toFixed(7)') !== false);
check('JS builds + type buttons from NX_ADD_NODE_TYPES', strpos($js, 'function buildAddTypeButtons(') !== false && strpos($js, 'NX_ADD_NODE_TYPES') !== false && strpos($js, 'data-add-type') !== false);
check('JS + button label includes plus icon and type name', strpos($js, 'bi-plus-lg') !== false && strpos($js, 'text.textContent = typeName') !== false);
check('JS + buttons use one delegated click handler', strpos($js, 'addTypeBar.addEventListener("click"') !== false && strpos($js, 'button[data-add-type]') !== false);
check('clicking a + type arms that type for picking', strpos($js, 'setAddingNode(true, clickedType)') !== false);
check('clicking the armed + type again disarms picking', strpos($js, 'setAddingNode(false, clickedType)') !== false);
check('JS presets modal type from the armed + type', strpos($js, 'modalTypeEl.value = activeAddType') !== false);
check('JS highlights the armed + type button', strpos($js, 'function syncAddButtons(') !== false && strpos($js, 'btn-success') !== false && strpos($js, 'aria-pressed') !== false);
check('JS hint bar names the armed type', strpos($js, 'addNodeTypeHintType') !== false && strpos($js, 'hintTypeEl.textContent = activeAddType') !== false);
check('JS stays armed for the next node after save (batch adding)', strpos($js, 'setAddingNode(true, nodeType)') !== false);
check('JS shows the Bootstrap modal on map click', strpos($js, 'openAddModal') !== false && strpos($js, 'modal.show()') !== false);
check('JS cancel button exits picking mode', strpos($js, 'btnCancelAddNode') !== false && strpos($js, 'setAddingNode(false)') !== false);
check('JS Escape exits picking mode', strpos($js, '"Escape"') !== false);
check('JS toggles crosshair class while picking', strpos($js, 'classList.toggle("adding-node"') !== false);
check('JS syncs line color picker and hex text', strpos($js, 'mapNodeColor') !== false && strpos($js, 'mapNodeColorHex') !== false);
check('JS posts to the existing nodes save endpoint', strpos($js, '../../ajax/networks/save.php') !== false && strpos($js, 'method: "POST"') !== false);
check('JS validates latitude range before saving', strpos($js, 'lat < -90') !== false && strpos($js, 'Latitude must be between -90 and 90.') !== false);
check('JS validates longitude range before saving', strpos($js, 'lng > 180') !== false && strpos($js, 'Longitude must be between -180 and 180.') !== false);
check('JS validates line color before saving', strpos($js, 'Connection line color is required.') !== false);
check('JS disables save button during submit', strpos($js, 'saveBtn.disabled = true') !== false && strpos($js, 'saveBtn.disabled = false') !== false);
check('JS shows server error message inline', strpos($js, 'res.message') !== false && strpos($js, 'showAddError') !== false);
check('JS adds the new marker without a reload', strpos($js, 'addNapMarker(newNap)') !== false && strpos($js, 'marker.openPopup()') !== false);
check('JS no longer updates removed stat tiles after save', strpos($js, 'updateCounts(newNap)') === false && strpos($js, 'bumpStat') === false);
check('JS syncs + button pressed state on build', substr_count($js, 'syncAddButtons();') >= 2);
check('JS reuses shared marker builder', strpos($js, 'function addNapMarker(') !== false);
check('markers no longer bubble clicks to the map', strpos($js, 'bubblingMouseEvents: false') !== false);
check('label tooltip still permanent with name + type', strpos($js, 'permanent: true') !== false && strpos($js, 'node-label-type') !== false);
check('per-type marker colours preserved', strpos($js, 'markerColor = typeStyle.color') !== false && strpos($js, 'nodeTypeStyle') !== false);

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
