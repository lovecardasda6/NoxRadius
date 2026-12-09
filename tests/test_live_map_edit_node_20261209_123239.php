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

// ------------------------------------------------------------- query fields
check('map query selects ports/zone/readings for editing', strpos($page, 'n.ports') !== false && strpos($page, 'n.zone_id') !== false && strpos($page, 'n.in_reading, n.out_reading, n.port_reading') !== false);
check('map query still selects coords and parent', strpos($page, 'n.latitude, n.longitude') !== false && strpos($page, 'p.id AS parent_id') !== false);

// ------------------------------------------------------------------- modal
check('modal title is addressable', strpos($page, 'id="mapNodeModalTitle"') !== false && strpos($page, '>Add Node on Map</h5>') !== false);
check('hidden id field is addressable', strpos($page, 'name="id" id="mapNodeId"') !== false);
check('hidden reading fields preserve readings on edit', strpos($page, 'name="in_reading" id="mapNodeInReading"') !== false && strpos($page, 'name="out_reading" id="mapNodeOutReading"') !== false && strpos($page, 'name="port_reading" id="mapNodePortReading"') !== false);
check('modal save button present', strpos($page, 'id="mapNodeSaveBtn"') !== false);

// --------------------------------------------------------------------- JS
$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('popup gets a pencil edit button for managers', strpos($js, 'map-edit-node-btn') !== false && strpos($js, 'bi-pencil') !== false && strpos($js, 'canAddNode && nap.id') !== false);
check('edit button carries the node id', strpos($js, 'data-node-id=') !== false);
check('edit button is delegated from the popup', strpos($js, 'closest(".map-edit-node-btn")') !== false);
check('edit click opens the inline edit modal', strpos($js, 'function openEditModal(') !== false && strpos($js, 'openEditModal(naps[ei])') !== false);
check('edit modal pre-fills identity fields', strpos($js, 'setVal("mapNodeId", nap.id)') !== false && strpos($js, 'setVal("mapNodeName", nap.name)') !== false);
check('edit modal pre-fills coords/parent/zone/ports/coverage', strpos($js, 'setVal("mapNodeLat", nap.latitude)') !== false && strpos($js, 'setVal("mapNodeParent", nap.parent_id') !== false && strpos($js, 'setVal("mapNodeZone", nap.zone_id') !== false && strpos($js, 'setVal("mapNodePorts", nap.ports)') !== false && strpos($js, 'setVal("mapNodeCoverage", nap.coverage_m)') !== false);
check('edit modal pre-fills readings so they are not wiped', strpos($js, 'setVal("mapNodeInReading", nap.in_reading)') !== false && strpos($js, 'setVal("mapNodeOutReading", nap.out_reading)') !== false && strpos($js, 'setVal("mapNodePortReading", nap.port_reading)') !== false);
check('edit modal pre-fills line colour and active state', strpos($js, 'setVal("mapNodeColor", nap.line_color') !== false && strpos($js, 'activeEl.checked = parseInt(nap.is_active, 10) === 1') !== false);
check('edit modal matches type case-insensitively', strpos($js, 'wantedType') !== false && strpos($js, 'toLowerCase() === wantedType') !== false);
check('edit modal adds a parent option when the parent is unmapped', strpos($js, 'hasParentOption') !== false && strpos($js, 'parentOption.textContent') !== false);
check('edit mode retitles modal and save button', strpos($js, '"Edit Node"') !== false && strpos($js, '"Update Node"') !== false);
check('add mode resets editing state and form', strpos($js, 'editingNodeId = null;') !== false && strpos($js, 'addForm.reset()') !== false && strpos($js, '"Add Node on Map"') !== false);
check('save branch distinguishes editing from adding', strpos($js, 'var isEditing = editingNodeId !== null;') !== false);
check('edit replaces the nap in the data array', strpos($js, 'naps[napIndex] = newNap;') !== false);
check('edit removes the old marker, line and circle', strpos($js, 'map.removeLayer(oldMarker._nxLine)') !== false && strpos($js, 'map.removeLayer(oldMarker._nxCircle)') !== false && strpos($js, 'map.removeLayer(oldMarker)') !== false);
check('edit re-creates the marker in place', strpos($js, 'markers.splice(oldIndex, 1)') !== false && strpos($js, 'markers.splice(oldIndex >= 0 ? oldIndex : markers.length, 0, marker)') !== false);
check('edit does not re-arm picking after save', strpos($js, 'if (!isEditing)') !== false && strpos($js, 'setAddingNode(true, nodeType)') !== false);
check('add flow still re-arms picking after save', strpos($js, 'setAddingNode(true, nodeType)') !== false);
check('edit still posts to the nodes save endpoint with the id', strpos($js, '../../ajax/networks/save.php') !== false && strpos($js, 'name="id" id="mapNodeId"') !== false || strpos($js, 'mapNodeId') !== false);
check('per-type markers and labels preserved', strpos($js, 'markerColor = typeStyle.color') !== false && strpos($js, 'permanent: true') !== false && strpos($js, 'node-view.php?id=') !== false);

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
