(function () {
  "use strict";

  var mapRef = null;
  var losMarkers = {};
  var napMarkers = {};
  var initialBounds = null;

  document.addEventListener("DOMContentLoaded", function () {
    initLosMap();

    window.NXLosMap = {
      locate: function (subscriberId) {
        if (!mapRef || !losMarkers[subscriberId]) return;
        var marker = losMarkers[subscriberId];
        var latLng = marker.getLatLng();
        mapRef.flyTo([latLng.lat, latLng.lng], 17, { duration: 1.2 });
        setTimeout(function () {
          marker.openPopup();
        }, 1300);
      },
      focus: function (lat, lng, zoom) {
        if (!mapRef) return;
        mapRef.flyTo([lat, lng], zoom || 16, { duration: 1.2 });
      },
      resize: function (resetView) {
        if (!mapRef) return;
        mapRef.invalidateSize();
        if (resetView && initialBounds) {
          if (initialBounds.length === 1) {
            mapRef.setView(initialBounds[0], 14);
          } else {
            mapRef.fitBounds(initialBounds, { padding: [40, 40], maxZoom: 16 });
          }
        }
      },
      focusNap: function (napId) {
        if (!mapRef) return;
        var marker = napMarkers[napId];
        if (!marker) {
          var nap = (window.NX_LOS_NAPS || []).filter(function (n) {
            return String(n.id) === String(napId);
          })[0];
          if (nap && !isNaN(parseFloat(nap.latitude)) && !isNaN(parseFloat(nap.longitude))) {
            mapRef.flyTo([parseFloat(nap.latitude), parseFloat(nap.longitude)], 16, { duration: 1.2 });
          }
          return;
        }
        var latLng = marker.getLatLng();
        mapRef.flyTo([latLng.lat, latLng.lng], 16, { duration: 1.2 });
        setTimeout(function () {
          marker.openPopup();
        }, 1300);
      }
    };
  });

  function initLosMap() {
    var mapEl = document.getElementById("losMap");
    if (!mapEl) return;

    if (typeof L === "undefined") {
      console.warn("Leaflet not loaded.");
      return;
    }

    var naps = window.NX_LOS_NAPS || [];
    var points = window.NX_LOS_POINTS || [];
    var summary = window.NX_LOS_SUMMARY || {};

    var map = L.map("losMap");
    mapRef = map;

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var bounds = [];

    naps.forEach(function (nap) {
      var lat = parseFloat(nap.latitude);
      var lng = parseFloat(nap.longitude);
      if (isNaN(lat) || isNaN(lng)) return;

      var active = parseInt(nap.is_active, 10) === 1;
      var losCount = parseInt(summary[nap.id] || "0", 10);
      var markerColor = active ? "#2563eb" : "#6b7280";

      var marker = L.circleMarker([lat, lng], {
        radius: 9,
        color: "#fff",
        weight: 2,
        fillColor: markerColor,
        fillOpacity: active ? 0.9 : 0.4,
        className: "nap-marker" + (active ? "" : " inactive")
      });

      var popupHtml =
        '<div class="los-name">' + escHtml(nap.name) + "</div>" +
        "<div><strong>Type:</strong> " + escHtml(nap.type) + "</div>" +
        "<div><strong>Coverage:</strong> " + (nap.coverage_m ? nap.coverage_m + " m" : "—") + "</div>" +
        "<div><strong>LOS subscribers:</strong> <span class='badge bg-" + (losCount > 0 ? "danger" : "secondary") + "'>" + losCount + "</span></div>" +
        (losCount >= 2 ? "<div class='text-danger fw-semibold'>&#9888; Possible wide-area outage</div>" : "") +
        "<div><strong>Coords:</strong> " + lat.toFixed(6) + ", " + lng.toFixed(6) + "</div>";

      marker.bindPopup(popupHtml, { minWidth: 220 });
      marker.addTo(map);
      napMarkers[String(nap.id)] = marker;

      var coverage = parseFloat(nap.coverage_m);
      if (!isNaN(coverage) && coverage > 0) {
        L.circle([lat, lng], {
          radius: coverage,
          color: markerColor,
          weight: 1,
          fillColor: markerColor,
          fillOpacity: active ? 0.08 : 0.04
        }).addTo(map);
      }

      bounds.push([lat, lng]);
    });

    points.forEach(function (pt) {
      var lat = parseFloat(pt.latitude);
      var lng = parseFloat(pt.longitude);
      if (isNaN(lat) || isNaN(lng)) return;

      var napLat = parseFloat(pt.nap_latitude);
      var napLng = parseFloat(pt.nap_longitude);
      if (pt.nap_name && !isNaN(napLat) && !isNaN(napLng)) {
        L.polyline([[lat, lng], [napLat, napLng]], {
          color: "#b91c1c",
          weight: 2,
          opacity: 0.6,
          dashArray: "4 6"
        }).addTo(map);
      }

      var marker = L.circleMarker([lat, lng], {
        radius: 6,
        color: "#fff",
        weight: 2,
        fillColor: "#b91c1c",
        fillOpacity: 0.95
      });

      var popupHtml =
        '<div class="los-name">' + escHtml(pt.name) + "</div>" +
        (pt.nap_name ? "<div><strong>NAP:</strong> " + escHtml(pt.nap_name) + "</div>" : "") +
        (pt.zone_code !== "Unassigned" ? "<div><strong>Zone:</strong> " + escHtml(pt.zone_code) + "</div>" : "") +
        "<div><strong>OLT:</strong> " + escHtml(pt.olt_model) + (pt.olt_ip ? " (" + escHtml(pt.olt_ip) + ")" : "") + "</div>" +
        "<div><strong>PON / ONU:</strong> " + pt.pon_port + " / " + pt.onu_index + "</div>" +
        (pt.ont_serial ? "<div><strong>Serial:</strong> " + escHtml(pt.ont_serial) + "</div>" : "") +
        "<div><strong>Reason:</strong> <span class='text-danger'>" + escHtml(pt.reason) + "</span></div>" +
        '<div><a href="' + baseUrl() + '/pages/subscribers/view.php?id=' + pt.subscriber_id + '" target="_blank">View subscriber</a></div>';

      marker.bindPopup(popupHtml, { minWidth: 230 });
      marker.addTo(map);

      losMarkers[String(pt.subscriber_id)] = marker;

      bounds.push([lat, lng]);
    });

    if (points.length === 0 && naps.length === 0) {
      map.setView([14.6, 121.0], 11);
      return;
    }

    initialBounds = bounds;
    if (bounds.length === 1) {
      map.setView(bounds[0], 14);
    } else if (bounds.length > 1) {
      map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
    }
  }

  function baseUrl() {
    return window.BASE_URL || "";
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
