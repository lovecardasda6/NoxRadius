(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    initLiveMap();
  });

  function initLiveMap() {
    var mapEl = document.getElementById("liveMap");
    if (!mapEl) return;

    if (typeof L === "undefined") {
      console.warn("Leaflet not loaded.");
      return;
    }

    var naps = window.NX_NAPS || [];
    var isEmpty = !!window.NX_LIVE_MAP_EMPTY;
    var focus = window.NX_FOCUS || null;
    var hasFocus = !!(focus && typeof focus.lat === "number" && typeof focus.lng === "number" && isFinite(focus.lat) && isFinite(focus.lng));
    var focusId = focus && typeof focus.id === "number" && focus.id > 0 ? focus.id : 0;
    var focusType = focus && focus.type ? String(focus.type) : "";
    var canAddNode = !!window.NX_CAN_ADD_NODE;
    var markers = [];

    var map = L.map("liveMap");

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    function nodeViewUrl(id) {
      var nid = parseInt(id, 10);
      return nid > 0 ? "node-view.php?id=" + nid : null;
    }

    function nodeLabelHtml(name, type, nodeId) {
      var url = nodeViewUrl(nodeId);
      var nameHtml = url
        ? '<a class="node-label-link" href="' + url + '" target="_blank" rel="noopener">' + escHtml(name) + "</a>"
        : escHtml(name);
      var html = '<span class="node-label-name">' + nameHtml + "</span>";
      if (type) {
        html += '<br><span class="node-label-type">' + escHtml(type) + "</span>";
      }
      return html;
    }

    function bindNodeLabel(layer, name, type, extraClass, nodeId, offset) {
      layer.bindTooltip(nodeLabelHtml(name, type, nodeId), {
        permanent: true,
        direction: "top",
        offset: offset || [0, -10],
        opacity: 1,
        className: "node-label-tooltip" + (extraClass ? " " + extraClass : "")
      });
    }

    function addFocusMarker() {
      var focusMarker = L.circleMarker([focus.lat, focus.lng], {
        radius: 12,
        color: "#fff",
        weight: 3,
        fillColor: "#d97706",
        fillOpacity: 0.95,
        className: "nap-marker",
        bubblingMouseEvents: false
      });
      var focusUrl = nodeViewUrl(focusId);
      var focusNameHtml = focusUrl
        ? '<a href="' + focusUrl + '" target="_blank" rel="noopener">' + escHtml(focus.name || "Focus Location") + "</a>"
        : escHtml(focus.name || "Focus Location");
      focusMarker.bindPopup(
        '<div class="nap-name">' + focusNameHtml + "</div>" +
        (focusType ? "<div><strong>Type:</strong> " + escHtml(focusType) + "</div>" : "") +
        "<div><strong>Coords:</strong> " + focus.lat.toFixed(6) + ", " + focus.lng.toFixed(6) + "</div>",
        { minWidth: 200 }
      );
      bindNodeLabel(focusMarker, focus.name || "Focus Location", focusType, "is-focused", focusId);
      focusMarker.addTo(map);
      return focusMarker;
    }

    function addNapMarker(nap, bounds) {
      var lat = parseFloat(nap.latitude);
      var lng = parseFloat(nap.longitude);
      if (isNaN(lat) || isNaN(lng)) return null;

      var active = parseInt(nap.is_active, 10) === 1;
      var lineColor = nap.line_color || "#2563eb";
      var typeKey = String(nap.type || "").trim().toLowerCase() || "other";
      var typeStyle = nodeTypeStyle(typeKey);
      var markerColor = typeStyle.color;

      var isFocusNode = hasFocus && (
        (focusId > 0 && parseInt(nap.id, 10) === focusId) ||
        (focusId === 0 && Math.abs(lat - focus.lat) < 0.000001 && Math.abs(lng - focus.lng) < 0.000001)
      );

      var marker = L.marker([lat, lng], {
        icon: L.divIcon({
          className: "nx-type-marker-icon" + (active ? "" : " is-inactive"),
          html: '<div class="nx-type-marker' + (isFocusNode ? " is-focused" : "") + '" style="--nx-type-color:' + typeStyle.color + '"><i class="bi ' + typeStyle.icon + '"></i></div>',
          iconSize: [30, 38],
          iconAnchor: [15, 36],
          popupAnchor: [0, -34]
        }),
        zIndexOffset: isFocusNode ? 1000 : 0,
        bubblingMouseEvents: false
      });

      var parentLat = parseFloat(nap.parent_latitude);
      var parentLng = parseFloat(nap.parent_longitude);
      var parentName = nap.parent_name || "";
      if (!parentName && nap.parent_id) {
        for (var pi = 0; pi < naps.length; pi++) {
          if (parseInt(naps[pi].id, 10) === parseInt(nap.parent_id, 10)) {
            parentName = naps[pi].name || "";
            parentLat = parseFloat(naps[pi].latitude);
            parentLng = parseFloat(naps[pi].longitude);
            break;
          }
        }
      }
      marker._nxNapId = nap.id;
      marker._nxTypeKey = typeKey;
      marker._nxParentId = nap.parent_id ? parseInt(nap.parent_id, 10) : null;
      marker._nxZoneId = nap.zone_id ? parseInt(nap.zone_id, 10) : null;
      marker._nxLine = null;
      marker._nxCircle = null;

      if (parentName && !isNaN(parentLat) && !isNaN(parentLng)) {
        var parentLine = L.polyline([[lat, lng], [parentLat, parentLng]], {
          color: lineColor,
          weight: 2,
          opacity: active ? 0.8 : 0.35
        });
        parentLine.addTo(map);
        marker._nxLine = parentLine;
        if (bounds) bounds.push([parentLat, parentLng]);
      }

      var napUrl = nodeViewUrl(nap.id);
      var napNameHtml = napUrl
        ? '<a href="' + napUrl + '" target="_blank" rel="noopener">' + escHtml(nap.name) + "</a>"
        : escHtml(nap.name);
      var popupHtml =
        '<div class="nap-name">' + napNameHtml + "</div>" +
        "<div><strong>Type:</strong> " + escHtml(nap.type) + "</div>" +
        (parentName ? "<div><strong>Parent:</strong> " + escHtml(parentName) + "</div>" : "") +
        "<div><strong>Coverage:</strong> " + (nap.coverage_m ? nap.coverage_m + " m" : "—") + "</div>" +
        "<div><strong>Status:</strong> <span class='badge bg-" + (active ? "success" : "secondary") + "'>" + (active ? "Active" : "Inactive") + "</span></div>" +
        "<div><strong>Coords:</strong> " + lat.toFixed(6) + ", " + lng.toFixed(6) + "</div>" +
        (nap.note ? "<div><strong>Note:</strong> " + escHtml(nap.note) + "</div>" : "") +
        (canAddNode && nap.id ? '<div class="mt-2"><button type="button" class="btn btn-sm btn-outline-primary map-edit-node-btn" data-node-id="' + parseInt(nap.id, 10) + '"><i class="bi bi-pencil me-1"></i>Edit</button></div>' : "");

      marker.bindPopup(popupHtml, { minWidth: 220 });
      bindNodeLabel(
        marker,
        nap.name,
        nap.type,
        (isFocusNode ? "is-focused" : "") + (active ? "" : " is-inactive"),
        nap.id,
        [0, -40]
      );
      marker.addTo(map);
      marker._nxIsFocusNode = isFocusNode;

      var coverage = parseFloat(nap.coverage_m);
      if (!isNaN(coverage) && coverage > 0) {
        var coverageCircle = L.circle([lat, lng], {
          radius: coverage,
          color: markerColor,
          weight: 1,
          fillColor: markerColor,
          fillOpacity: active ? 0.08 : 0.04
        });
        coverageCircle.addTo(map);
        marker._nxCircle = coverageCircle;
      }

      if (bounds) bounds.push([lat, lng]);
      return marker;
    }

    // ------------------------------------------------------ filter by type
    function nodeTypeStyle(key) {
      switch (key) {
        case "nap": return { icon: "bi-hdd-rack", color: "#2563eb" };
        case "distribution": return { icon: "bi-diagram-3", color: "#7c3aed" };
        case "electric post": return { icon: "bi-lightning-charge-fill", color: "#d97706" };
        case "repair location": return { icon: "bi-tools", color: "#dc2626" };
        case "subscriber location": return { icon: "bi-person-fill", color: "#db2777" };
        case "olt": return { icon: "bi-broadcast", color: "#0891b2" };
        case "onu": return { icon: "bi-router", color: "#0f766e" };
        case "router": return { icon: "bi-hdd-network", color: "#334155" };
        case "switch": return { icon: "bi-arrow-left-right", color: "#475569" };
        case "splitter": return { icon: "bi-diagram-2", color: "#9333ea" };
        case "access point": return { icon: "bi-wifi", color: "#0284c7" };
        case "tower": return { icon: "bi-broadcast-tower", color: "#92400e" };
        case "repeater": return { icon: "bi-arrow-repeat", color: "#65a30d" };
        case "gateway": return { icon: "bi-link-45deg", color: "#0e7490" };
        case "server": return { icon: "bi-server", color: "#111827" };
        default: return { icon: "bi-tag-fill", color: "#6b7280" };
      }
    }

    function typeIcon(key) {
      return nodeTypeStyle(key).icon;
    }

    function toggleLayer(layer, show) {
      if (!layer) return;
      if (show) {
        if (!map.hasLayer(layer)) layer.addTo(map);
      } else if (map.hasLayer(layer)) {
        map.removeLayer(layer);
      }
    }

    var selectedTypeKeys = null;
    var selectedZoneId = "";

    function buildZoneFilter() {
      var sel = document.getElementById("mapZoneFilter");
      if (!sel) return;

      var zonesById = {};
      var zoneIds = [];
      naps.forEach(function (nap) {
        if (!nap.zone_id) return;
        var zid = String(parseInt(nap.zone_id, 10));
        if (!zonesById[zid]) {
          zonesById[zid] = {
            id: zid,
            name: String(nap.zone_name || "").trim() || ("Zone " + zid),
            count: 0
          };
          zoneIds.push(zid);
        }
        zonesById[zid].count++;
      });
      zoneIds.sort(function (a, b) {
        return zonesById[a].name.localeCompare(zonesById[b].name);
      });

      var prevZone = sel.value || selectedZoneId || "";
      while (sel.firstChild) {
        sel.removeChild(sel.firstChild);
      }

      var allOption = document.createElement("option");
      allOption.value = "";
      allOption.textContent = "All Zones";
      sel.appendChild(allOption);

      zoneIds.forEach(function (zid) {
        var opt = document.createElement("option");
        opt.value = zid;
        opt.textContent = zonesById[zid].name + " (" + zonesById[zid].count + ")";
        sel.appendChild(opt);
      });

      sel.value = prevZone && zonesById[prevZone] ? prevZone : "";
      selectedZoneId = sel.value;
    }

    function syncFilterButtons() {
      var barEl = document.getElementById("mapTypeFilterBar");
      var result = { totalTypes: 0, selectedTypes: 0 };
      if (!barEl || !selectedTypeKeys) return result;

      var typeBtns = barEl.querySelectorAll("button[data-type-key]");
      for (var ti2 = 0; ti2 < typeBtns.length; ti2++) {
        result.totalTypes++;
        var on = !!selectedTypeKeys[typeBtns[ti2].getAttribute("data-type-key")];
        if (on) result.selectedTypes++;
        typeBtns[ti2].classList.toggle("btn-primary", on);
        typeBtns[ti2].classList.toggle("btn-outline-secondary", !on);
        typeBtns[ti2].classList.toggle("opacity-50", !on);
        typeBtns[ti2].setAttribute("aria-pressed", on ? "true" : "false");
      }

      var allBtn = document.getElementById("mapFilterAllBtn");
      if (allBtn) {
        var allOn = result.totalTypes > 0 && result.selectedTypes === result.totalTypes;
        allBtn.classList.toggle("btn-primary", allOn);
        allBtn.classList.toggle("btn-outline-secondary", !allOn);
        allBtn.setAttribute("aria-pressed", allOn ? "true" : "false");
        allBtn.disabled = result.totalTypes === 0;
      }
      return result;
    }

    function applyTypeFilter() {
      var barEl = document.getElementById("mapTypeFilterBar");
      if (!barEl || !selectedTypeKeys) return;

      var visibleById = {};
      var visibleCount = 0;
      var mi;
      for (mi = 0; mi < markers.length; mi++) {
        var zoneMatches = !selectedZoneId || String(markers[mi]._nxZoneId || "") === String(selectedZoneId);
        var showMarker = !!selectedTypeKeys[markers[mi]._nxTypeKey] && zoneMatches;
        visibleById[markers[mi]._nxNapId] = showMarker;
        if (showMarker) visibleCount++;
        toggleLayer(markers[mi], showMarker);
      }
      for (mi = 0; mi < markers.length; mi++) {
        var parentVisible = markers[mi]._nxParentId && visibleById[markers[mi]._nxParentId];
        toggleLayer(markers[mi]._nxLine, !!visibleById[markers[mi]._nxNapId] && !!parentVisible);
        toggleLayer(markers[mi]._nxCircle, !!visibleById[markers[mi]._nxNapId]);
      }

      var sync = syncFilterButtons();
      var isFiltered = selectedZoneId !== "" || sync.selectedTypes < sync.totalTypes;

      var hint = document.getElementById("mapPointCountHint");
      if (hint) {
        hint.textContent = isFiltered
          ? visibleCount + " of " + naps.length + " point(s) shown · labels show node + type"
          : naps.length + " point(s) with coordinates · labels show node + type";
      }
    }

    function buildTypeFilters() {
      var barEl = document.getElementById("mapTypeFilterBar");
      if (!barEl) return;

      var typesByKey = {};
      var keys = [];
      naps.forEach(function (nap) {
        var label = String(nap.type || "").trim() || "Other";
        var key = label.toLowerCase();
        if (!typesByKey[key]) {
          typesByKey[key] = { key: key, label: label, count: 0 };
          keys.push(key);
        }
        typesByKey[key].count++;
      });
      keys.sort();

      if (!selectedTypeKeys) selectedTypeKeys = {};
      var nextSelected = {};
      keys.forEach(function (key) {
        nextSelected[key] = Object.prototype.hasOwnProperty.call(selectedTypeKeys, key)
          ? !!selectedTypeKeys[key]
          : true;
      });
      selectedTypeKeys = nextSelected;

      while (barEl.firstChild) {
        barEl.removeChild(barEl.firstChild);
      }

      var allBtn = document.createElement("button");
      allBtn.type = "button";
      allBtn.id = "mapFilterAllBtn";
      allBtn.className = "btn btn-sm btn-outline-secondary";
      allBtn.title = "All types";
      allBtn.setAttribute("aria-label", "All types");
      var allIcon = document.createElement("i");
      allIcon.className = "bi bi-grid-fill";
      allBtn.appendChild(allIcon);
      barEl.appendChild(allBtn);

      if (!keys.length) {
        var emptyItem = document.createElement("span");
        emptyItem.className = "text-muted-c small";
        emptyItem.textContent = "No mapped types";
        barEl.appendChild(emptyItem);
      }

      keys.forEach(function (key) {
        var typeInfo = typesByKey[key];
        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn btn-sm map-type-filter-btn";
        btn.setAttribute("data-type-key", key);
        btn.title = typeInfo.label + " (" + typeInfo.count + ")";
        btn.setAttribute("aria-label", typeInfo.label + " (" + typeInfo.count + ")");

        var icon = document.createElement("i");
        icon.className = "bi " + typeIcon(key);

        var countBadge = document.createElement("span");
        countBadge.className = "badge rounded-pill bg-secondary-subtle text-secondary-emphasis ms-1";
        countBadge.textContent = String(typeInfo.count);

        btn.appendChild(icon);
        btn.appendChild(countBadge);
        barEl.appendChild(btn);
      });

      buildZoneFilter();
      applyTypeFilter();
    }

    var zoneFilterEl = document.getElementById("mapZoneFilter");
    if (zoneFilterEl) {
      zoneFilterEl.addEventListener("change", function () {
        selectedZoneId = zoneFilterEl.value;
        applyTypeFilter();
      });
    }

    var filterBar = document.getElementById("mapTypeFilterBar");
    if (filterBar) {
      filterBar.addEventListener("click", function (e) {
        var btn = e.target && e.target.closest ? e.target.closest("button") : null;
        if (!btn || !filterBar.contains(btn)) return;

        if (!selectedTypeKeys) selectedTypeKeys = {};

        if (btn.id === "mapFilterAllBtn") {
          naps.forEach(function (nap) {
            var key = String(nap.type || "").trim().toLowerCase() || "other";
            selectedTypeKeys[key] = true;
          });
        } else if (btn.getAttribute("data-type-key")) {
          var typeKey = btn.getAttribute("data-type-key");
          selectedTypeKeys[typeKey] = !selectedTypeKeys[typeKey];
        } else {
          return;
        }

        applyTypeFilter();
      });
    }

    // -------------------------------------------------- add node by map click
    var addingNode = false;
    var activeAddType = "NAP";
    var editingNodeId = null;
    var addTypeBar = document.getElementById("mapAddTypeBar");
    var typeBar = document.getElementById("addNodeTypeBar");
    var btnCancelAdd = document.getElementById("btnCancelAddNode");
    var addForm = document.getElementById("mapNodeForm");
    var saveBtn = document.getElementById("mapNodeSaveBtn");
    var errorEl = document.getElementById("mapNodeError");

    function getAddModal() {
      var modalEl = document.getElementById("addNodeModal");
      if (!modalEl || typeof bootstrap === "undefined") return null;
      return bootstrap.Modal.getOrCreateInstance(modalEl);
    }

    function syncAddButtons() {
      if (!addTypeBar) return;
      var btns = addTypeBar.querySelectorAll("button[data-add-type]");
      for (var ai2 = 0; ai2 < btns.length; ai2++) {
        var isActive = addingNode && btns[ai2].getAttribute("data-add-type") === activeAddType;
        btns[ai2].classList.toggle("btn-success", isActive);
        btns[ai2].classList.toggle("btn-outline-success", !isActive);
        btns[ai2].setAttribute("aria-pressed", isActive ? "true" : "false");
      }
    }

    function buildAddTypeButtons() {
      if (!canAddNode || !addTypeBar) return;
      if (addTypeBar.querySelector("button[data-add-type]")) return;

      var label = document.createElement("span");
      label.className = "fw-semibold small";
      var labelIcon = document.createElement("i");
      labelIcon.className = "bi bi-plus-circle-fill me-1";
      label.appendChild(labelIcon);
      label.appendChild(document.createTextNode("Add:"));
      addTypeBar.appendChild(label);

      var types = window.NX_ADD_NODE_TYPES && window.NX_ADD_NODE_TYPES.length ? window.NX_ADD_NODE_TYPES : ["NAP"];
      types.forEach(function (typeName) {
        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn btn-sm btn-outline-success map-add-type-btn";
        btn.setAttribute("data-add-type", typeName);
        btn.title = "Add " + typeName;
        btn.setAttribute("aria-label", "Add " + typeName);

        var plusIcon = document.createElement("i");
        plusIcon.className = "bi bi-plus-lg";
        var typeIconEl = document.createElement("i");
        typeIconEl.className = "bi " + typeIcon(String(typeName).trim().toLowerCase()) + " ms-1";
        var text = document.createElement("span");
        text.className = "ms-1";
        text.textContent = typeName;

        btn.appendChild(plusIcon);
        btn.appendChild(typeIconEl);
        btn.appendChild(text);
        addTypeBar.appendChild(btn);
      });

      syncAddButtons();
    }

    function setAddingNode(on, type) {
      if (on && typeof addingCable !== "undefined" && addingCable && typeof setAddingCable === "function") setAddingCable(false);
      if (type) activeAddType = type;
      addingNode = on;
      mapEl.classList.toggle("adding-node", on);
      if (typeBar) typeBar.classList.toggle("d-none", !on);
      var hintTypeEl = document.getElementById("addNodeTypeHintType");
      if (hintTypeEl) hintTypeEl.textContent = activeAddType;
      syncAddButtons();
    }

    function showAddError(message) {
      if (!errorEl) return;
      errorEl.textContent = message;
      errorEl.classList.remove("d-none");
    }

    function hideAddError() {
      if (!errorEl) return;
      errorEl.textContent = "";
      errorEl.classList.add("d-none");
    }

    function openAddModal(latlng) {
      editingNodeId = null;
      if (addForm) addForm.reset();
      var titleEl = document.getElementById("mapNodeModalTitle");
      if (titleEl) titleEl.textContent = "Add Node on Map";
      if (saveBtn) saveBtn.textContent = "Save Node";
      var latEl = document.getElementById("mapNodeLat");
      var lngEl = document.getElementById("mapNodeLng");
      var modalTypeEl = document.getElementById("mapNodeType");
      if (latEl) latEl.value = latlng.lat.toFixed(7);
      if (lngEl) lngEl.value = latlng.lng.toFixed(7);
      if (modalTypeEl) modalTypeEl.value = activeAddType;
      hideAddError();
      var modal = getAddModal();
      if (modal) modal.show();
    }

    function openEditModal(nap) {
      if (!nap) return;
      editingNodeId = parseInt(nap.id, 10);

      function setVal(id, value) {
        var el = document.getElementById(id);
        if (el) el.value = value === null || value === undefined ? "" : String(value);
      }

      var parentEl = document.getElementById("mapNodeParent");
      if (parentEl && nap.parent_id) {
        var hasParentOption = false;
        for (var oi = 0; oi < parentEl.options.length; oi++) {
          if (parseInt(parentEl.options[oi].value, 10) === parseInt(nap.parent_id, 10)) hasParentOption = true;
        }
        if (!hasParentOption) {
          var parentOption = document.createElement("option");
          parentOption.value = String(nap.parent_id);
          parentOption.textContent = String(nap.parent_name || "Parent node");
          parentEl.appendChild(parentOption);
        }
      }

      setVal("mapNodeId", nap.id);
      setVal("mapNodeName", nap.name);
      setVal("mapNodeLat", nap.latitude);
      setVal("mapNodeLng", nap.longitude);
      setVal("mapNodeParent", nap.parent_id || "");
      setVal("mapNodeZone", nap.zone_id || "");
      setVal("mapNodePorts", nap.ports);
      setVal("mapNodeCoverage", nap.coverage_m);
      setVal("mapNodeColor", nap.line_color || "#2563eb");
      setVal("mapNodeColorHex", nap.line_color || "#2563eb");
      setVal("mapNodeInReading", nap.in_reading);
      setVal("mapNodeOutReading", nap.out_reading);
      setVal("mapNodePortReading", nap.port_reading);
      setVal("mapNodeNote", nap.note);

      var typeEl = document.getElementById("mapNodeType");
      if (typeEl) {
        var wantedType = String(nap.type || "").trim().toLowerCase();
        for (var ti3 = 0; ti3 < typeEl.options.length; ti3++) {
          if (String(typeEl.options[ti3].value).trim().toLowerCase() === wantedType) {
            typeEl.value = typeEl.options[ti3].value;
            break;
          }
        }
      }

      var activeEl = document.getElementById("mapNodeActive");
      if (activeEl) activeEl.checked = parseInt(nap.is_active, 10) === 1;

      var titleEl2 = document.getElementById("mapNodeModalTitle");
      if (titleEl2) titleEl2.textContent = "Edit Node";
      if (saveBtn) saveBtn.textContent = "Update Node";

      hideAddError();
      var modal2 = getAddModal();
      if (modal2) modal2.show();
    }

    if (canAddNode) {
      buildAddTypeButtons();

      if (addTypeBar) {
        addTypeBar.addEventListener("click", function (e) {
          var btn = e.target && e.target.closest ? e.target.closest("button[data-add-type]") : null;
          if (!btn || !addTypeBar.contains(btn)) return;
          var clickedType = btn.getAttribute("data-add-type");
          if (addingNode && activeAddType === clickedType) {
            setAddingNode(false, clickedType);
          } else {
            setAddingNode(true, clickedType);
          }
        });
      }

      if (btnCancelAdd) {
        btnCancelAdd.addEventListener("click", function () {
          setAddingNode(false);
        });
      }

      document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && addingNode) {
          setAddingNode(false);
        }
      });

      map.on("click", function (e) {
        if (!addingNode || addingCable || editingCable) return;
        if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest && e.originalEvent.target.closest("a")) return;
        setAddingNode(false);
        openAddModal(e.latlng);
      });

      document.addEventListener("click", function (e) {
        var editBtn = e.target && e.target.closest ? e.target.closest(".map-edit-node-btn") : null;
        if (!editBtn) return;
        var editId = parseInt(editBtn.getAttribute("data-node-id"), 10);
        for (var ei = 0; ei < naps.length; ei++) {
          if (parseInt(naps[ei].id, 10) === editId) {
            openEditModal(naps[ei]);
            break;
          }
        }
      });

      var addModalEl = document.getElementById("addNodeModal");
      if (addModalEl) {
        addModalEl.addEventListener("shown.bs.modal", function () {
          var nameEl = document.getElementById("mapNodeName");
          if (nameEl) nameEl.focus();
        });
      }

      var colorEl = document.getElementById("mapNodeColor");
      var colorHexEl = document.getElementById("mapNodeColorHex");
      if (colorEl && colorHexEl) {
        colorEl.addEventListener("input", function () {
          colorHexEl.value = colorEl.value;
        });
        colorHexEl.addEventListener("change", function () {
          if (/^#[0-9a-fA-F]{6}$/.test(colorHexEl.value)) {
            colorEl.value = colorHexEl.value;
          }
        });
      }
    }

    // -------------------------------------------------- fiber cable lines
    // Draw a cable by clicking bend points, drag points to bend/move them,
    // drag a midpoint dot to insert a bend, drag the line itself to move the
    // whole cable. Endpoints near a node snap to that node (From/To node).
    var canManageCables = canAddNode;
    var mapCables = window.NX_MAP_CABLES || [];
    var fiberCableLayers = {};
    var addingCable = false;
    var draftPoints = [];
    var draftLine = null;
    var draftMarkers = [];
    var editingCable = null;
    var editPoints = [];
    var editLine = null;
    var editVertexMarkers = [];
    var editMidMarkers = [];
    var cableModalRoute = [];
    var cableModalSaved = false;
    var coreColorsCleared = false;
    var standardFiberColors = [
      "#2563eb", "#f97316", "#16a34a", "#92400e", "#64748b", "#f8fafc",
      "#dc2626", "#111827", "#eab308", "#a855f7", "#ec4899", "#06b6d4"
    ];
    var cableSnapRadiusM = 30;

    function cableToast(icon, message) {
      if (typeof window.Swal !== "undefined" && window.Swal) {
        window.Swal.fire({ icon: icon, title: message, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
      }
    }

    function cableCsrfToken() {
      var form = document.getElementById("mapCableForm");
      var tokenEl = form ? form.querySelector('input[name="csrf_token"]') : null;
      return tokenEl ? tokenEl.value : "";
    }

    function cableLengthMeters(latlngs) {
      var total = 0;
      for (var ci = 1; ci < latlngs.length; ci++) {
        total += latlngs[ci - 1].distanceTo(latlngs[ci]);
      }
      return total;
    }

    function formatCableLength(meters) {
      if (meters >= 1000) return (meters / 1000).toFixed(2) + " km";
      return Math.round(meters) + " m";
    }

    function cableMidpointLatLng(latlngs) {
      if (!latlngs.length) return L.latLng(14.6, 121.0);
      if (latlngs.length === 1) return latlngs[0];
      var total = cableLengthMeters(latlngs);
      var half = total / 2;
      var walked = 0;
      for (var ci = 1; ci < latlngs.length; ci++) {
        var seg = latlngs[ci - 1].distanceTo(latlngs[ci]);
        if (walked + seg >= half && seg > 0) {
          var ratio = (half - walked) / seg;
          return L.latLng(
            latlngs[ci - 1].lat + (latlngs[ci].lat - latlngs[ci - 1].lat) * ratio,
            latlngs[ci - 1].lng + (latlngs[ci].lng - latlngs[ci - 1].lng) * ratio
          );
        }
        walked += seg;
      }
      return latlngs[latlngs.length - 1];
    }

    function routeToLatLngs(route) {
      var latlngs = [];
      if (!route) return latlngs;
      route.forEach(function (point) {
        var lat = Array.isArray(point) ? parseFloat(point[0]) : parseFloat(point.lat);
        var lng = Array.isArray(point) ? parseFloat(point[1]) : parseFloat(point.lng);
        if (!isNaN(lat) && !isNaN(lng)) latlngs.push(L.latLng(lat, lng));
      });
      return latlngs;
    }

    function latLngsToRoute(latlngs) {
      return latlngs.map(function (ll) {
        return [Math.round(ll.lat * 10000000) / 10000000, Math.round(ll.lng * 10000000) / 10000000];
      });
    }

    function nearestNodeAt(latlng) {
      var best = null;
      var bestDist = cableSnapRadiusM;
      naps.forEach(function (nap) {
        var nlat = parseFloat(nap.latitude);
        var nlng = parseFloat(nap.longitude);
        if (isNaN(nlat) || isNaN(nlng)) return;
        var dist = latlng.distanceTo(L.latLng(nlat, nlng));
        if (dist <= bestDist) {
          bestDist = dist;
          best = { id: parseInt(nap.id, 10), name: nap.name || "", latlng: L.latLng(nlat, nlng) };
        }
      });
      return best;
    }

    function endpointsForPoints(latlngs) {
      var result = { fromId: "", toId: "", fromName: "", toName: "" };
      if (!latlngs.length) return result;
      var fromNode = nearestNodeAt(latlngs[0]);
      if (fromNode) {
        result.fromId = fromNode.id;
        result.fromName = fromNode.name;
      }
      if (latlngs.length > 1) {
        var toNode = nearestNodeAt(latlngs[latlngs.length - 1]);
        if (toNode && String(toNode.id) !== String(result.fromId)) {
          result.toId = toNode.id;
          result.toName = toNode.name;
        }
      }
      return result;
    }

    function cableEndpointText(fromName, toName) {
      var parts = [];
      if (fromName) parts.push("From: " + fromName);
      if (toName) parts.push("To: " + toName);
      return parts.length ? parts.join(" · ") : "Free route (no node snap)";
    }

    function refreshCableCountHint() {
      var hint = document.getElementById("mapCableCountHint");
      if (hint) hint.textContent = mapCables.length + " cable line(s) on map";
      var drawCount = document.getElementById("cableDrawHintCount");
      if (drawCount) drawCount.textContent = String(draftPoints.length);
    }

    function cablePopupHtml(cable) {
      var latlngs = routeToLatLngs(cable.route);
      var dots = "";
      if (cable.core_colors && cable.core_colors.length) {
        var shown = cable.core_colors.slice(0, 48);
        dots = shown.map(function (c) {
          return '<span class="cable-core-dot" title="' + escHtml(c) + '" style="background:' + escHtml(c) + '"></span>';
        }).join("");
        if (cable.core_colors.length > shown.length) {
          dots += '<span class="small text-muted-c">+' + (cable.core_colors.length - shown.length) + " more</span>";
        }
      }
      var html =
        '<div class="nap-name">' + escHtml(cable.name || "Fiber Cable") + "</div>" +
        "<div><strong>Cores:</strong> " + parseInt(cable.core_count, 10) + "C</div>" +
        '<div><strong>Cable color:</strong> <span class="cable-core-dot" style="background:' + escHtml(cable.color || "#2563eb") + '"></span> ' + escHtml(cable.color || "") + "</div>" +
        "<div><strong>Length:</strong> " + escHtml(formatCableLength(cableLengthMeters(latlngs))) + "</div>" +
        "<div><strong>Endpoints:</strong> " + escHtml(cableEndpointText(cable.from_name, cable.to_name)) + "</div>" +
        (dots ? "<div class=\"mt-1\"><strong>Core colors:</strong> " + dots + "</div>" : "") +
        (cable.notes ? "<div><strong>Notes:</strong> " + escHtml(cable.notes) + "</div>" : "") +
        "<div><strong>Status:</strong> <span class='badge bg-" + (parseInt(cable.is_active, 10) === 1 ? "success" : "secondary") + "'>" + (parseInt(cable.is_active, 10) === 1 ? "Active" : "Inactive") + "</span></div>";
      if (canManageCables && cable.id) {
        html +=
          '<div class="mt-2 d-flex flex-wrap gap-1">' +
          '<button type="button" class="btn btn-sm btn-outline-primary map-edit-cable-route-btn" data-cable-id="' + parseInt(cable.id, 10) + '"><i class="bi bi-bezier2 me-1"></i>Edit Route</button>' +
          '<button type="button" class="btn btn-sm btn-outline-secondary map-edit-cable-details-btn" data-cable-id="' + parseInt(cable.id, 10) + '"><i class="bi bi-pencil me-1"></i>Edit Details</button>' +
          '<button type="button" class="btn btn-sm btn-outline-danger map-delete-cable-btn" data-cable-id="' + parseInt(cable.id, 10) + '"><i class="bi bi-trash me-1"></i>Delete</button>' +
          "</div>" +
          '<div class="form-text mt-1">Drag the circle handles at both cable ends to reposition them.</div>';
      }
      return html;
    }

    function removeFiberCableLayer(id) {
      var entry = fiberCableLayers[id];
      if (!entry) return;
      if (entry.line && map.hasLayer(entry.line)) map.removeLayer(entry.line);
      if (entry.label && map.hasLayer(entry.label)) map.removeLayer(entry.label);
      if (entry.endMarkers) {
        entry.endMarkers.forEach(function (m) {
          if (map.hasLayer(m)) map.removeLayer(m);
        });
      }
      delete fiberCableLayers[id];
    }

    function cableEndHandle(latlng, color, tooltipText, isEdit) {
      var handle = L.marker(latlng, {
        icon: L.divIcon({
          className: "fiber-cable-end-marker" + (isEdit ? " is-edit" : ""),
          html: '<span style="border-color:' + escHtml(color || "#2563eb") + '"></span>',
          iconSize: [20, 20],
          iconAnchor: [10, 10]
        }),
        keyboard: false,
        bubblingMouseEvents: false,
        zIndexOffset: 600
      });
      handle.bindTooltip(tooltipText, { direction: "top", opacity: 0.95, className: "node-label-tooltip" });
      return handle;
    }

    function renderFiberCable(cable) {
      if (!cable || !cable.id || !cable.route || cable.route.length < 2) return null;
      removeFiberCableLayer(cable.id);
      var latlngs = routeToLatLngs(cable.route);
      if (latlngs.length < 2) return null;
      var isActive = parseInt(cable.is_active, 10) === 1;
      var line = L.polyline(latlngs, {
        color: cable.color || "#2563eb",
        weight: 5,
        opacity: isActive ? 0.92 : 0.4,
        lineCap: "round",
        lineJoin: "round"
      });
      line._nxCableId = cable.id;
      line.bindPopup(cablePopupHtml(cable), { minWidth: 230 });
      line.bindTooltip(escHtml(cable.name || "Fiber Cable") + " · " + parseInt(cable.core_count, 10) + "C", {
        direction: "top",
        opacity: 0.95,
        className: "node-label-tooltip"
      });
      line.addTo(map);
      var label = L.marker(cableMidpointLatLng(latlngs), {
        icon: L.divIcon({
          className: "fiber-cable-mid-label",
          html: "<span>" + parseInt(cable.core_count, 10) + "C</span>",
          iconSize: [0, 0]
        }),
        interactive: false,
        keyboard: false,
        zIndexOffset: 500
      });
      label.addTo(map);
      var endMarkers = [];
      if (canManageCables) {
        [0, latlngs.length - 1].forEach(function (pointIndex) {
          var endMarker = cableEndHandle(
            latlngs[pointIndex],
            cable.color || "#2563eb",
            pointIndex === 0 ? "Start point - drag to reposition the cable end" : "End point - drag to reposition the cable end",
            false
          );
          endMarker.on("mousedown", function (mdEvent) {
            if (mdEvent.originalEvent) {
              mdEvent.originalEvent.preventDefault();
              mdEvent.originalEvent.stopPropagation();
            }
            startIdleCableEndDrag(cable, pointIndex, endMarker, line, label);
          });
          endMarker.on("dblclick", function (dbEvent) {
            if (dbEvent.originalEvent) {
              dbEvent.originalEvent.preventDefault();
              dbEvent.originalEvent.stopPropagation();
            }
            startCableEdit(cable);
          });
          endMarker.addTo(map);
          endMarkers.push(endMarker);
        });
      }
      fiberCableLayers[cable.id] = { line: line, label: label, cable: cable, endMarkers: endMarkers };
      return line;
    }

    function findCableById(id) {
      var wanted = parseInt(id, 10);
      for (var ci2 = 0; ci2 < mapCables.length; ci2++) {
        if (parseInt(mapCables[ci2].id, 10) === wanted) return mapCables[ci2];
      }
      return null;
    }

    // ------------------------------------------------ drawing a new cable
    function clearDraftLayers() {
      if (draftLine) {
        if (map.hasLayer(draftLine)) map.removeLayer(draftLine);
        draftLine = null;
      }
      draftMarkers.forEach(function (m) {
        if (map.hasLayer(m)) map.removeLayer(m);
      });
      draftMarkers = [];
    }

    function renderDraft() {
      clearDraftLayers();
      var colorEl = document.getElementById("mapCableColor");
      var draftColor = colorEl && /^#[0-9a-fA-F]{6}$/.test(colorEl.value) ? colorEl.value : "#2563eb";
      if (draftPoints.length >= 2) {
        draftLine = L.polyline(draftPoints, {
          color: draftColor,
          weight: 5,
          opacity: 0.9,
          dashArray: "10 6",
          lineCap: "round",
          lineJoin: "round"
        }).addTo(map);
      }
      draftPoints.forEach(function (ll, idx) {
        var marker = L.circleMarker(ll, {
          radius: 7,
          color: "#ffffff",
          weight: 2,
          fillColor: draftColor,
          fillOpacity: 1,
          bubblingMouseEvents: false
        }).addTo(map);
        var isDraftEnd = idx === 0 || idx === draftPoints.length - 1;
        marker.bindTooltip(isDraftEnd ? "Cable end point - drag to reposition" : "Bend point - drag to move", { direction: "top", opacity: 0.95, className: "node-label-tooltip" });
        marker.on("mousedown", function (mdEvent) {
          if (mdEvent.originalEvent) {
            mdEvent.originalEvent.preventDefault();
            mdEvent.originalEvent.stopPropagation();
          }
          manualDragLatLng(function (moveLl) {
            draftPoints[idx] = moveLl;
            marker.setLatLng(moveLl);
            if (draftLine) draftLine.setLatLngs(draftPoints);
          }, function (finalLl) {
            draftPoints[idx] = finalLl;
            renderDraft();
          });
        });
        marker.on("dblclick", function () {
          draftPoints.splice(idx, 1);
          renderDraft();
          refreshCableCountHint();
        });
        draftMarkers.push(marker);
      });
      refreshCableCountHint();
    }

    function setAddingCable(on) {
      var wasAdding = addingCable;
      addingCable = on;
      mapEl.classList.toggle("adding-cable", on);
      var drawBar = document.getElementById("cableDrawBar");
      if (drawBar) drawBar.classList.toggle("d-none", !on);
      var btnAdd = document.getElementById("btnAddCable");
      if (btnAdd) {
        btnAdd.classList.toggle("btn-primary", on);
        btnAdd.classList.toggle("btn-outline-primary", !on);
        btnAdd.setAttribute("aria-pressed", on ? "true" : "false");
      }
      if (on) {
        if (addingNode) setAddingNode(false);
        if (editingCable) cancelCableEdit();
        if (!wasAdding) draftPoints = [];
        renderDraft();
        map.doubleClickZoom.disable();
      } else {
        draftPoints = [];
        clearDraftLayers();
        map.doubleClickZoom.enable();
      }
      refreshCableCountHint();
    }

    map.on("click", function (e) {
      if (!addingCable || editingCable) return;
      if (e.originalEvent && e.originalEvent.target && e.originalEvent.target.closest && e.originalEvent.target.closest("a")) return;
      var ll = e.latlng;
      var snap = nearestNodeAt(ll);
      if (snap) ll = L.latLng(snap.latlng.lat, snap.latlng.lng);
      draftPoints.push(ll);
      renderDraft();
    });

    // ------------------------------------------------ editing a cable route
    function clearEditLayers() {
      if (editLine) {
        if (map.hasLayer(editLine)) map.removeLayer(editLine);
        editLine = null;
      }
      editVertexMarkers.forEach(function (m) {
        if (map.hasLayer(m)) map.removeLayer(m);
      });
      editVertexMarkers = [];
      editMidMarkers.forEach(function (m) {
        if (map.hasLayer(m)) map.removeLayer(m);
      });
      editMidMarkers = [];
    }

    // Manual point dragging on the map container. Leaflet's SVG-path drag
    // handler proved unreliable for circle markers, so all cable point/end
    // dragging goes through this helper (mousemove on the container,
    // mouseup on container or document).
    function manualDragLatLng(onMove, onUp) {
      var container = map.getContainer();
      var finished = false;
      map.dragging.disable();
      function onMouseMove(moveEvent) {
        if (finished) return;
        onMove(map.mouseEventToLatLng(moveEvent));
      }
      function onMouseUp(upEvent) {
        if (finished) return;
        finished = true;
        container.removeEventListener("mousemove", onMouseMove);
        container.removeEventListener("mouseup", onMouseUp);
        document.removeEventListener("mouseup", onMouseUp);
        map.dragging.enable();
        if (onUp) onUp(map.mouseEventToLatLng(upEvent));
      }
      container.addEventListener("mousemove", onMouseMove);
      container.addEventListener("mouseup", onMouseUp);
      document.addEventListener("mouseup", onMouseUp);
    }

    function snapPointToNode(latlng) {
      var snap = nearestNodeAt(latlng);
      return snap ? L.latLng(snap.latlng.lat, snap.latlng.lng) : latlng;
    }

    function startManualPointDrag(index) {
      manualDragLatLng(function (ll) {
        editPoints[index] = ll;
        if (editLine) editLine.setLatLngs(editPoints);
      }, function (ll2) {
        editPoints[index] = ll2;
        if (editLine) editLine.setLatLngs(editPoints);
        buildEditHandles();
      });
    }

    function updateCableEditEndpointInfo() {
      var el = document.getElementById("cableEditEndpointInfo");
      if (!el) return;
      if (!editingCable || !editPoints.length) {
        el.textContent = "";
        return;
      }
      var ends = endpointsForPoints(editPoints);
      el.textContent = "Start: " + (ends.fromName || "free point") + " / End: " + (ends.toName || "free point");
    }

    function buildEditHandles() {
      editVertexMarkers.forEach(function (m) {
        if (map.hasLayer(m)) map.removeLayer(m);
      });
      editVertexMarkers = [];
      editMidMarkers.forEach(function (m) {
        if (map.hasLayer(m)) map.removeLayer(m);
      });
      editMidMarkers = [];
      if (!editingCable) return;
      var editColor = editingCable.color || "#2563eb";

      editPoints.forEach(function (ll, idx) {
        var isEnd = idx === 0 || idx === editPoints.length - 1;
        var vertex;
        if (isEnd) {
          vertex = cableEndHandle(
            ll,
            editColor,
            idx === 0 ? "Start point - drag to reposition the cable end" : "End point - drag to reposition the cable end",
            true
          ).addTo(map);
        } else {
          vertex = L.circleMarker(ll, {
            radius: 7,
            color: "#ffffff",
            weight: 2,
            fillColor: editColor,
            fillOpacity: 1,
            bubblingMouseEvents: false
          }).addTo(map);
          vertex.bindTooltip("Bend point - drag to move", { direction: "top", opacity: 0.95, className: "node-label-tooltip" });
        }
        vertex.on("mousedown", function (mdEvent) {
          if (mdEvent.originalEvent) {
            mdEvent.originalEvent.preventDefault();
            mdEvent.originalEvent.stopPropagation();
          }
          manualDragLatLng(function (moveLl) {
            var target = isEnd ? snapPointToNode(moveLl) : moveLl;
            editPoints[idx] = target;
            vertex.setLatLng(target);
            if (editLine) editLine.setLatLngs(editPoints);
            updateCableEditEndpointInfo();
          }, function (finalLl) {
            editPoints[idx] = isEnd ? snapPointToNode(finalLl) : finalLl;
            if (editLine) editLine.setLatLngs(editPoints);
            buildEditHandles();
          });
        });
        vertex.on("dblclick", function () {
          if (editPoints.length > 2) {
            editPoints.splice(idx, 1);
            if (editLine) editLine.setLatLngs(editPoints);
            buildEditHandles();
          } else {
            cableToast("warning", "A cable line needs at least 2 points.");
          }
        });
        editVertexMarkers.push(vertex);
      });

      for (var seg = 0; seg < editPoints.length - 1; seg++) {
        (function (segIndex) {
          var a = editPoints[segIndex];
          var b = editPoints[segIndex + 1];
          var mid = L.latLng((a.lat + b.lat) / 2, (a.lng + b.lng) / 2);
          var midMarker = L.circleMarker(mid, {
            radius: 4,
            color: "#111827",
            weight: 1.5,
            fillColor: "#ffffff",
            fillOpacity: 1,
            bubblingMouseEvents: false
          }).addTo(map);
          midMarker.bindTooltip("Drag to bend the cable here", { direction: "top", opacity: 0.95, className: "node-label-tooltip" });
          midMarker.on("mousedown", function (mdEvent) {
            if (mdEvent.originalEvent) {
              mdEvent.originalEvent.preventDefault();
              mdEvent.originalEvent.stopPropagation();
            }
            var insertAt = segIndex + 1;
            editPoints.splice(insertAt, 0, mid);
            if (editLine) editLine.setLatLngs(editPoints);
            buildEditHandles();
            startManualPointDrag(insertAt);
          });
          editMidMarkers.push(midMarker);
        })(seg);
      }
      updateCableEditEndpointInfo();
    }

    function startWholeCableDrag(startLatLng) {
      var container = map.getContainer();
      var original = editPoints.map(function (ll) { return L.latLng(ll.lat, ll.lng); });
      map.dragging.disable();
      function onMove(moveEvent) {
        var ll = map.mouseEventToLatLng(moveEvent);
        var dLat = ll.lat - startLatLng.lat;
        var dLng = ll.lng - startLatLng.lng;
        editPoints = original.map(function (p) { return L.latLng(p.lat + dLat, p.lng + dLng); });
        if (editLine) editLine.setLatLngs(editPoints);
      }
      function onUp() {
        container.removeEventListener("mousemove", onMove);
        container.removeEventListener("mouseup", onUp);
        map.dragging.enable();
        buildEditHandles();
      }
      container.addEventListener("mousemove", onMove);
      container.addEventListener("mouseup", onUp);
    }

    function startCableEdit(cable) {
      if (!cable || !canManageCables) return;
      if (addingCable) setAddingCable(false);
      if (editingCable) cancelCableEdit();
      map.closePopup();
      editingCable = cable;
      editPoints = routeToLatLngs(cable.route);
      removeFiberCableLayer(cable.id);
      editLine = L.polyline(editPoints, {
        color: cable.color || "#2563eb",
        weight: 5,
        opacity: 0.95,
        lineCap: "round",
        lineJoin: "round"
      }).addTo(map);
      editLine.on("mousedown", function (lineEvent) {
        if (!editingCable || !lineEvent.latlng) return;
        startWholeCableDrag(lineEvent.latlng);
      });
      buildEditHandles();
      var editBar = document.getElementById("cableEditBar");
      if (editBar) editBar.classList.remove("d-none");
      map.doubleClickZoom.disable();
    }

    function endCableEdit(rerender) {
      var finished = editingCable;
      clearEditLayers();
      editingCable = null;
      editPoints = [];
      updateCableEditEndpointInfo();
      var editBar = document.getElementById("cableEditBar");
      if (editBar) editBar.classList.add("d-none");
      map.doubleClickZoom.enable();
      if (finished && rerender !== false) renderFiberCable(finished);
    }

    function cancelCableEdit() {
      endCableEdit(true);
    }

    function replaceMapCable(updated) {
      for (var ui = 0; ui < mapCables.length; ui++) {
        if (parseInt(mapCables[ui].id, 10) === parseInt(updated.id, 10)) {
          mapCables[ui] = updated;
          return;
        }
      }
      mapCables.push(updated);
    }

    function saveCableRoute(cable, latlngs, onSuccess, onFailure, onFinally) {
      var ends = endpointsForPoints(latlngs);
      var fd = new FormData();
      fd.append("csrf_token", cableCsrfToken());
      fd.append("id", cable.id);
      fd.append("code", cable.code || "");
      fd.append("fiber_count", cable.core_count);
      fd.append("line_color", cable.color || "#2563eb");
      fd.append("route_json", JSON.stringify(latLngsToRoute(latlngs)));
      fd.append("core_colors_json", cable.core_colors && cable.core_colors.length ? JSON.stringify(cable.core_colors) : "");
      fd.append("from_node_id", ends.fromId || "");
      fd.append("to_node_id", ends.toId || "");
      fd.append("status", parseInt(cable.is_active, 10) === 1 ? "active" : "inactive");
      fd.append("notes", cable.notes || "");

      fetch("../../ajax/networks/cable_save.php", { method: "POST", body: fd, credentials: "same-origin" })
        .then(function (response) { return response.json(); })
        .then(function (res) {
          if (!res || !res.success) {
            if (onFailure) onFailure((res && res.message) || "Failed to save cable position.");
            return;
          }
          var updated = {
            id: res.id,
            code: res.code || "",
            name: res.code || ("Fiber Cable #" + res.id),
            core_count: res.fiber_count,
            color: res.line_color,
            core_colors: res.core_colors || [],
            route: res.route || latLngsToRoute(latlngs),
            from_node_id: res.from_node_id,
            to_node_id: res.to_node_id,
            from_name: ends.fromName,
            to_name: ends.toName,
            is_active: res.status === "active" ? 1 : 0,
            notes: res.notes || ""
          };
          if (onSuccess) onSuccess(updated, res);
        })
        .catch(function () {
          if (onFailure) onFailure("Failed to save cable position. Please try again.");
        })
        .finally(function () {
          if (onFinally) onFinally();
        });
    }

    function saveCablePosition() {
      if (!editingCable) return;
      var cable = editingCable;
      var saveBtnPos = document.getElementById("btnSaveCablePosition");
      if (saveBtnPos) saveBtnPos.disabled = true;
      saveCableRoute(cable, editPoints, function (updated, res) {
        replaceMapCable(updated);
        endCableEdit(false);
        renderFiberCable(updated);
        cableToast("success", res.message || "Cable position saved.");
      }, function (message) {
        cableToast("error", message || "Failed to save cable position.");
      }, function () {
        if (saveBtnPos) saveBtnPos.disabled = false;
      });
    }

    // Directly reposition one cable end on the idle map: drag a white end
    // handle, release to save (snaps to a nearby node when close).
    function startIdleCableEndDrag(cable, pointIndex, marker, line, label) {
      var dragPoints = routeToLatLngs(cable.route);
      var originalRoute = JSON.stringify(latLngsToRoute(dragPoints));
      manualDragLatLng(function (moveLl) {
        var target = snapPointToNode(moveLl);
        dragPoints[pointIndex] = target;
        marker.setLatLng(target);
        line.setLatLngs(dragPoints);
        if (label) label.setLatLng(cableMidpointLatLng(dragPoints));
      }, function (finalLl) {
        dragPoints[pointIndex] = snapPointToNode(finalLl);
        if (JSON.stringify(latLngsToRoute(dragPoints)) === originalRoute) {
          renderFiberCable(cable);
          return;
        }
        saveCableRoute(cable, dragPoints, function (updated) {
          replaceMapCable(updated);
          renderFiberCable(updated);
          cableToast("success", "Cable end repositioned and saved.");
        }, function (message) {
          renderFiberCable(cable);
          cableToast("error", message || "Failed to reposition cable end.");
        });
      });
    }

    // ------------------------------------------------ cable details modal
    function getCableModal() {
      var modalEl = document.getElementById("cableModal");
      if (!modalEl || typeof bootstrap === "undefined") return null;
      return bootstrap.Modal.getOrCreateInstance(modalEl);
    }

    function showCableError(message) {
      var el = document.getElementById("mapCableError");
      if (!el) return;
      el.textContent = message;
      el.classList.remove("d-none");
    }

    function hideCableError() {
      var el = document.getElementById("mapCableError");
      if (!el) return;
      el.textContent = "";
      el.classList.add("d-none");
    }

    function currentCoreColorValues() {
      var container = document.getElementById("mapCableCoreColors");
      if (!container) return [];
      var inputs = container.querySelectorAll(".cable-core-color-input");
      var values = [];
      for (var ii = 0; ii < inputs.length; ii++) values.push(String(inputs[ii].value || ""));
      return values;
    }

    function buildCoreColorInputs(count, existingValues) {
      var container = document.getElementById("mapCableCoreColors");
      if (!container) return;
      while (container.firstChild) container.removeChild(container.firstChild);
      var n = parseInt(count, 10);
      if (isNaN(n) || n < 1) {
        var placeholder = document.createElement("span");
        placeholder.className = "text-muted-c small";
        placeholder.textContent = "Enter the number of cores above, then assign a color per core here.";
        container.appendChild(placeholder);
        return;
      }
      if (n > 999) n = 999;
      var colorEl = document.getElementById("mapCableColor");
      var fallback = colorEl && /^#[0-9a-fA-F]{6}$/.test(colorEl.value) ? colorEl.value : "#2563eb";
      for (var idx = 0; idx < n; idx++) {
        var row = document.createElement("div");
        row.className = "cable-core-color-row";
        var label = document.createElement("label");
        label.className = "form-label mb-0 small";
        label.style.minWidth = "64px";
        label.textContent = "Core " + (idx + 1);
        var input = document.createElement("input");
        input.type = "color";
        input.className = "form-control form-control-color cable-core-color-input";
        var existing = existingValues && existingValues[idx] ? String(existingValues[idx]) : "";
        input.value = /^#[0-9a-fA-F]{6}$/.test(existing) ? existing : fallback;
        input.title = "Core " + (idx + 1) + " color";
        row.appendChild(label);
        row.appendChild(input);
        container.appendChild(row);
      }
    }

    function openCableModal(cable, routeLatLngs) {
      var form = document.getElementById("mapCableForm");
      if (!form) return;
      form.reset();
      cableModalRoute = routeLatLngs ? routeLatLngs.slice() : routeToLatLngs(cable ? cable.route : []);
      coreColorsCleared = false;
      cableModalSaved = false;

      var ends = cable
        ? { fromId: cable.from_node_id || "", toId: cable.to_node_id || "", fromName: cable.from_name || "", toName: cable.to_name || "" }
        : endpointsForPoints(cableModalRoute);

      function setVal(id, value) {
        var el = document.getElementById(id);
        if (el) el.value = value === null || value === undefined ? "" : String(value);
      }
      setVal("mapCableId", cable ? cable.id : "");
      setVal("mapCableCode", cable ? (cable.code || "") : "");
      setVal("mapCableCoreCount", cable ? cable.core_count : "");
      var cableColor = cable && cable.color ? cable.color : "#2563eb";
      setVal("mapCableColor", cableColor);
      setVal("mapCableColorHex", cableColor);
      setVal("mapCableFromNode", ends.fromId || "");
      setVal("mapCableToNode", ends.toId || "");
      setVal("mapCableEndpointInfo", cableEndpointText(ends.fromName, ends.toName));
      setVal("mapCableNotes", cable ? (cable.notes || "") : "");

      var activeEl = document.getElementById("mapCableActive");
      if (activeEl) activeEl.checked = cable ? parseInt(cable.is_active, 10) === 1 : true;

      buildCoreColorInputs(cable ? cable.core_count : "", cable ? (cable.core_colors || []) : []);

      var titleEl = document.getElementById("mapCableModalTitle");
      if (titleEl) titleEl.textContent = cable ? "Edit Fiber Cable" : "Add Fiber Cable";
      var saveBtnEl = document.getElementById("mapCableSaveBtn");
      if (saveBtnEl) saveBtnEl.textContent = cable ? "Update Cable" : "Save Cable";

      hideCableError();
      var modal = getCableModal();
      if (modal) modal.show();
    }

    if (canManageCables) {
      var btnAddCable = document.getElementById("btnAddCable");
      if (btnAddCable) {
        btnAddCable.addEventListener("click", function () {
          if (addingCable) {
            setAddingCable(false);
          } else {
            setAddingCable(true);
          }
        });
      }

      var btnCancelCable = document.getElementById("btnCancelCable");
      if (btnCancelCable) btnCancelCable.addEventListener("click", function () { setAddingCable(false); });

      var btnUndoCablePoint = document.getElementById("btnUndoCablePoint");
      if (btnUndoCablePoint) {
        btnUndoCablePoint.addEventListener("click", function () {
          if (draftPoints.length) {
            draftPoints.pop();
            renderDraft();
          }
        });
      }

      var btnFinishCable = document.getElementById("btnFinishCable");
      if (btnFinishCable) {
        btnFinishCable.addEventListener("click", function () {
          if (draftPoints.length < 2) {
            cableToast("warning", "Click at least 2 points on the map for the cable line.");
            return;
          }
          openCableModal(null, draftPoints);
        });
      }

      var btnCancelCableEdit = document.getElementById("btnCancelCableEdit");
      if (btnCancelCableEdit) btnCancelCableEdit.addEventListener("click", function () { cancelCableEdit(); });

      var btnSaveCablePosition = document.getElementById("btnSaveCablePosition");
      if (btnSaveCablePosition) btnSaveCablePosition.addEventListener("click", function () { saveCablePosition(); });

      document.addEventListener("keydown", function (e) {
        if (e.key !== "Escape") return;
        if (editingCable) {
          cancelCableEdit();
        } else if (addingCable) {
          setAddingCable(false);
        }
      });

      document.addEventListener("click", function (e) {
        var routeBtn = e.target && e.target.closest ? e.target.closest(".map-edit-cable-route-btn") : null;
        var detailsBtn = e.target && e.target.closest ? e.target.closest(".map-edit-cable-details-btn") : null;
        var deleteBtn = e.target && e.target.closest ? e.target.closest(".map-delete-cable-btn") : null;

        if (routeBtn) {
          var routeCable = findCableById(routeBtn.getAttribute("data-cable-id"));
          if (routeCable) startCableEdit(routeCable);
          return;
        }
        if (detailsBtn) {
          var detailsCable = findCableById(detailsBtn.getAttribute("data-cable-id"));
          if (detailsCable) {
            map.closePopup();
            openCableModal(detailsCable, routeToLatLngs(detailsCable.route));
          }
          return;
        }
        if (deleteBtn) {
          var deleteId = parseInt(deleteBtn.getAttribute("data-cable-id"), 10);
          var doDelete = function () {
            var fd = new FormData();
            fd.append("csrf_token", cableCsrfToken());
            fd.append("id", deleteId);
            fd.append("remarks", "Deleted from live map");
            fetch("../../ajax/networks/cable_delete.php", { method: "POST", body: fd, credentials: "same-origin" })
              .then(function (response) { return response.json(); })
              .then(function (res) {
                if (!res || !res.success) {
                  cableToast("error", (res && res.message) || "Failed to delete cable.");
                  return;
                }
                mapCables = mapCables.filter(function (c) { return parseInt(c.id, 10) !== deleteId; });
                removeFiberCableLayer(deleteId);
                refreshCableCountHint();
                cableToast("success", res.message || "Fiber cable deleted.");
              })
              .catch(function () {
                cableToast("error", "Failed to delete cable. Please try again.");
              });
          };
          if (typeof window.Swal !== "undefined" && window.Swal) {
            window.Swal.fire({
              icon: "warning",
              title: "Delete this fiber cable line?",
              text: "The cable will be removed from the live map (soft delete).",
              showCancelButton: true,
              confirmButtonText: "Delete",
              cancelButtonText: "Cancel"
            }).then(function (result) {
              if (result && result.isConfirmed) doDelete();
            });
          } else if (window.confirm("Delete this fiber cable line?")) {
            doDelete();
          }
        }
      });

      // Cable color picker <-> hex sync (same pattern as the node color).
      var cableColorEl = document.getElementById("mapCableColor");
      var cableColorHexEl = document.getElementById("mapCableColorHex");
      if (cableColorEl && cableColorHexEl) {
        cableColorEl.addEventListener("input", function () {
          cableColorHexEl.value = cableColorEl.value;
        });
        cableColorHexEl.addEventListener("change", function () {
          if (/^#[0-9a-fA-F]{6}$/.test(cableColorHexEl.value)) {
            cableColorEl.value = cableColorHexEl.value;
          }
        });
      }

      var coreCountEl = document.getElementById("mapCableCoreCount");
      if (coreCountEl) {
        coreCountEl.addEventListener("input", function () {
          var preserved = currentCoreColorValues();
          coreColorsCleared = false;
          buildCoreColorInputs(coreCountEl.value, preserved);
        });
      }

      var btnStandardColors = document.getElementById("btnCableStandardColors");
      if (btnStandardColors) {
        btnStandardColors.addEventListener("click", function () {
          var container = document.getElementById("mapCableCoreColors");
          if (!container) return;
          var inputs = container.querySelectorAll(".cable-core-color-input");
          if (!inputs.length) {
            cableToast("warning", "Enter the number of cores first.");
            return;
          }
          coreColorsCleared = false;
          for (var si = 0; si < inputs.length; si++) {
            inputs[si].value = standardFiberColors[si % standardFiberColors.length];
          }
        });
      }

      var btnColorAllCores = document.getElementById("btnCableColorAllCores");
      if (btnColorAllCores) {
        btnColorAllCores.addEventListener("click", function () {
          var container = document.getElementById("mapCableCoreColors");
          var colorInput = document.getElementById("mapCableColor");
          if (!container || !colorInput) return;
          var inputs = container.querySelectorAll(".cable-core-color-input");
          if (!inputs.length) {
            cableToast("warning", "Enter the number of cores first.");
            return;
          }
          coreColorsCleared = false;
          for (var ai = 0; ai < inputs.length; ai++) inputs[ai].value = colorInput.value;
        });
      }

      var btnClearCoreColors = document.getElementById("btnCableClearCoreColors");
      if (btnClearCoreColors) {
        btnClearCoreColors.addEventListener("click", function () {
          coreColorsCleared = true;
          buildCoreColorInputs("", []);
        });
      }

      var cableForm = document.getElementById("mapCableForm");
      var cableSaveBtn = document.getElementById("mapCableSaveBtn");
      var cableModalEl = document.getElementById("cableModal");
      if (cableModalEl) {
        cableModalEl.addEventListener("hidden.bs.modal", function () {
          if (!cableModalSaved && addingCable) {
            // Details were cancelled: keep the draft points so drawing can resume.
            renderDraft();
          }
        });
        cableModalEl.addEventListener("shown.bs.modal", function () {
          var codeEl = document.getElementById("mapCableCode");
          if (codeEl) codeEl.focus();
        });
      }

      if (cableForm) {
        cableForm.addEventListener("submit", function (e) {
          e.preventDefault();
          hideCableError();

          var coreCount = parseInt(document.getElementById("mapCableCoreCount").value, 10);
          var colorValue = String(document.getElementById("mapCableColor").value || "").trim();
          if (isNaN(coreCount) || coreCount < 1 || coreCount > 999) {
            showCableError("Number of cores must be between 1 and 999.");
            return;
          }
          if (!/^#[0-9a-fA-F]{6}$/.test(colorValue)) {
            showCableError("Cable color is required.");
            return;
          }
          if (!cableModalRoute || cableModalRoute.length < 2) {
            showCableError("Draw at least 2 points for the cable line, then save.");
            return;
          }

          var routeEl = document.getElementById("mapCableRoute");
          if (routeEl) routeEl.value = JSON.stringify(latLngsToRoute(cableModalRoute));

          var coreValues = currentCoreColorValues();
          var mainColor = colorValue.toLowerCase();
          var hasDistinctCoreColor = coreValues.some(function (v) { return String(v).toLowerCase() !== mainColor; });
          var coreJsonEl = document.getElementById("mapCableCoreColorsJson");
          if (coreJsonEl) {
            coreJsonEl.value = (!coreColorsCleared && coreValues.length && hasDistinctCoreColor) ? JSON.stringify(coreValues) : "";
          }

          var fd = new FormData(cableForm);
          if (cableSaveBtn) cableSaveBtn.disabled = true;

          fetch("../../ajax/networks/cable_save.php", { method: "POST", body: fd, credentials: "same-origin" })
            .then(function (response) { return response.json(); })
            .then(function (res) {
              if (!res || !res.success) {
                showCableError((res && res.message) || "Failed to save cable.");
                return;
              }
              var endsNow = endpointsForPoints(cableModalRoute);
              var savedCable = {
                id: res.id,
                code: res.code || "",
                name: res.code || ("Fiber Cable #" + res.id),
                core_count: res.fiber_count,
                color: res.line_color,
                core_colors: res.core_colors || [],
                route: res.route || latLngsToRoute(cableModalRoute),
                from_node_id: res.from_node_id,
                to_node_id: res.to_node_id,
                from_name: endsNow.fromName,
                to_name: endsNow.toName,
                is_active: res.status === "active" ? 1 : 0,
                notes: res.notes || ""
              };
              var existingIndex = -1;
              for (var ui2 = 0; ui2 < mapCables.length; ui2++) {
                if (parseInt(mapCables[ui2].id, 10) === parseInt(savedCable.id, 10)) existingIndex = ui2;
              }
              if (existingIndex >= 0) {
                mapCables[existingIndex] = savedCable;
              } else {
                mapCables.push(savedCable);
              }
              renderFiberCable(savedCable);
              refreshCableCountHint();
              cableModalSaved = true;
              var modal = getCableModal();
              if (modal) modal.hide();
              if (addingCable) setAddingCable(false);
              cableToast("success", res.message || "Fiber cable saved.");
            })
            .catch(function () {
              showCableError("Failed to save cable. Please try again.");
            })
            .finally(function () {
              if (cableSaveBtn) cableSaveBtn.disabled = false;
            });
        });
      }
    }

    mapCables.forEach(function (cable) {
      renderFiberCable(cable);
    });
    refreshCableCountHint();

    if (canAddNode && addForm) {
      addForm.addEventListener("submit", function (e) {
        e.preventDefault();
        hideAddError();

        var fd = new FormData(addForm);
        function formValue(key) {
          var value = fd.get(key);
          return value === null ? "" : String(value);
        }

        var nodeName = formValue("name").trim();
        var nodeType = formValue("type").trim();
        var lat = parseFloat(formValue("latitude"));
        var lng = parseFloat(formValue("longitude"));
        var lineColor = formValue("line_color").trim();

        if (!nodeName) {
          showAddError("Node name is required.");
          return;
        }
        if (!nodeType) {
          showAddError("Type is required.");
          return;
        }
        if (isNaN(lat) || lat < -90 || lat > 90) {
          showAddError("Latitude must be between -90 and 90.");
          return;
        }
        if (isNaN(lng) || lng < -180 || lng > 180) {
          showAddError("Longitude must be between -180 and 180.");
          return;
        }
        if (!/^#[0-9a-fA-F]{6}$/.test(lineColor)) {
          showAddError("Connection line color is required.");
          return;
        }

        if (saveBtn) saveBtn.disabled = true;

        fetch("../../ajax/networks/save.php", {
          method: "POST",
          body: fd,
          credentials: "same-origin"
        })
          .then(function (response) {
            return response.json();
          })
          .then(function (res) {
            if (!res || !res.success) {
              showAddError((res && res.message) || "Failed to save node.");
              return;
            }

            var newNap = {
              id: res.id,
              name: nodeName,
              type: nodeType,
              latitude: formValue("latitude"),
              longitude: formValue("longitude"),
              coverage_m: formValue("coverage_m") || null,
              line_color: lineColor,
              is_active: fd.get("is_active") ? 1 : 0,
              parent_id: formValue("parent_id") || null,
              zone_id: formValue("zone_id") || null,
              ports: formValue("ports") || null,
              in_reading: formValue("in_reading") || null,
              out_reading: formValue("out_reading") || null,
              port_reading: formValue("port_reading") || null,
              note: formValue("note")
            };

            var isEditing = editingNodeId !== null;
            var marker = null;

            if (isEditing) {
              var napIndex = -1;
              for (var ni2 = 0; ni2 < naps.length; ni2++) {
                if (parseInt(naps[ni2].id, 10) === editingNodeId) {
                  napIndex = ni2;
                  break;
                }
              }
              if (napIndex >= 0) naps[napIndex] = newNap;

              var oldIndex = -1;
              var oldMarker = null;
              for (var oi2 = 0; oi2 < markers.length; oi2++) {
                if (parseInt(markers[oi2]._nxNapId, 10) === editingNodeId) {
                  oldIndex = oi2;
                  oldMarker = markers[oi2];
                  break;
                }
              }
              if (oldMarker) {
                if (oldMarker._nxLine) map.removeLayer(oldMarker._nxLine);
                if (oldMarker._nxCircle) map.removeLayer(oldMarker._nxCircle);
                map.removeLayer(oldMarker);
                markers.splice(oldIndex, 1);
              }

              marker = addNapMarker(newNap);
              if (marker) markers.splice(oldIndex >= 0 ? oldIndex : markers.length, 0, marker);
              editingNodeId = null;
            } else {
              naps.push(newNap);
              marker = addNapMarker(newNap);
              if (marker) markers.push(marker);
            }

            var modal = getAddModal();
            if (modal) modal.hide();
            addForm.reset();

            var titleEl3 = document.getElementById("mapNodeModalTitle");
            if (titleEl3) titleEl3.textContent = "Add Node on Map";
            if (saveBtn) saveBtn.textContent = "Save Node";

            var newTypeKey = String(newNap.type || "").trim().toLowerCase() || "other";
            if (!selectedTypeKeys) selectedTypeKeys = {};
            selectedTypeKeys[newTypeKey] = true;
            buildTypeFilters();

            if (marker) {
              map.setView([lat, lng], map.getZoom() < 16 ? 16 : map.getZoom());
              marker.openPopup();
            }

            if (!isEditing) {
              setAddingNode(true, nodeType);
            }
          })
          .catch(function () {
            showAddError("Failed to save node. Please try again.");
          })
          .finally(function () {
            if (saveBtn) saveBtn.disabled = false;
          });
      });
    }

    if (isEmpty || naps.length === 0) {
      buildTypeFilters();
      if (hasFocus) {
        var emptyFocusMarker = addFocusMarker();
        map.setView([focus.lat, focus.lng], 16);
        emptyFocusMarker.openPopup();
      } else {
        map.setView([14.6, 121.0], 11);
      }
      return;
    }

    var bounds = [];
    var focusNodeMarker = null;

    naps.forEach(function (nap) {
      var marker = addNapMarker(nap, bounds);
      if (!marker) return;
      if (marker._nxIsFocusNode) {
        focusNodeMarker = marker;
      }
      markers.push(marker);
    });

    buildTypeFilters();

    if (hasFocus) {
      map.setView([focus.lat, focus.lng], 16);
      if (focusNodeMarker) {
        focusNodeMarker.openPopup();
      } else {
        addFocusMarker().openPopup();
      }
    } else if (bounds.length === 1) {
      map.setView(bounds[0], 14);
    } else if (bounds.length > 1) {
      map.fitBounds(bounds, { padding: [40, 40] });
    }
  }

  function escHtml(str) {
    if (str === null || str === undefined) return "";
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }
})();
