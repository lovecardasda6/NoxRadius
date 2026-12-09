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
        if (!addingNode) return;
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
