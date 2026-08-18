(function () {
    "use strict";

    var modalEl = document.getElementById("techTicketMapModal");
    if (!modalEl) {
        return;
    }

    var map = null;
    var marker = null;
    var markersGroup = null;

    function esc(value) {
        if (value === null || value === undefined) {
            return "";
        }
        return String(value)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function ensureMap() {
        if (map || typeof L === "undefined") {
            return;
        }
        map = L.map("techTicketMap", { zoomControl: true });
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(map);
        markersGroup = L.featureGroup();
        markersGroup.addTo(map);
    }

    function clearMarkers() {
        if (marker) {
            map.removeLayer(marker);
            marker = null;
        }
        markersGroup.clearLayers();
    }

    function pinIcon() {
        return L.divIcon({
            className: "nx-map-pin",
            html: '<i class="bi bi-geo-alt-fill" style="font-size:1.6rem;color:#e11d48;filter:drop-shadow(0 1px 3px rgba(0,0,0,.5));"></i>',
            iconSize: [24, 32],
            iconAnchor: [12, 32],
            popupAnchor: [0, -28]
        });
    }

    function openSinglePin(lat, lng, label) {
        ensureMap();
        clearMarkers();
        var latNum = parseFloat(lat);
        var lngNum = parseFloat(lng);
        if (isNaN(latNum) || isNaN(lngNum)) {
            return;
        }
        var m = L.marker([latNum, lngNum], { icon: pinIcon() });
        if (label) {
            m.bindPopup("<strong>" + esc(label) + "</strong><br>" + esc(lat) + ", " + esc(lng), { minWidth: 180 });
        } else {
            m.bindPopup("<strong>Location</strong><br>" + esc(lat) + ", " + esc(lng), { minWidth: 180 });
        }
        m.addTo(markersGroup);
        map.setView([latNum, lngNum], 15);
        m.openPopup();
        $("#techTicketMapModalLabel").text("Ticket Location");
        modalEl.querySelector(".modal-dialog").className = "modal-dialog modal-dialog-centered";
        var bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        bsModal.show();
        setTimeout(function () { map.invalidateSize(); }, 200);
    }

    function openAllTickets(tickets) {
        ensureMap();
        clearMarkers();
        var bounds = [];
        $.each(tickets, function (i, t) {
            var lat = parseFloat(t.latitude);
            var lng = parseFloat(t.longitude);
            if (isNaN(lat) || isNaN(lng)) {
                return;
            }
            var statusColor = { open: "#2563eb", in_progress: "#f59e0b", resolved: "#16a34a", closed: "#6b7280" };
            var color = statusColor[t.status] || "#6b7280";
            var icon = L.divIcon({
                className: "nx-map-pin",
                html: '<i class="bi bi-geo-alt-fill" style="font-size:1.3rem;color:' + color + ';filter:drop-shadow(0 1px 2px rgba(0,0,0,.4));"></i>',
                iconSize: [20, 28],
                iconAnchor: [10, 28],
                popupAnchor: [0, -24]
            });
            var m = L.marker([lat, lng], { icon: icon });
            var popup = '<div class="fw-bold mb-1">' + esc(t.subject || "Ticket #" + t.id) + "</div>";
            if (t.subscriber_name) {
                popup += "<div><strong>Subscriber:</strong> " + esc(t.subscriber_name) + "</div>";
            }
            popup += "<div><strong>Status:</strong> " + esc(t.status) + " &middot; " + esc(t.priority) + "</div>";
            popup += "<div class='text-muted small'>" + esc(lat) + ", " + esc(lng) + "</div>";
            m.bindPopup(popup, { minWidth: 200 });
            m.addTo(markersGroup);
            bounds.push([lat, lng]);

            if (!isNaN(t.nap_lat) && !isNaN(t.nap_lng)) {
                var napIconDiv = L.divIcon({
                    className: "nx-map-pin",
                    html: '<i class="bi bi-geo-alt-fill" style="font-size:1.1rem;color:#e11d48;filter:drop-shadow(0 1px 2px rgba(0,0,0,.4));"></i>',
                    iconSize: [18, 24],
                    iconAnchor: [9, 24],
                    popupAnchor: [0, -20]
                });
                var nm = L.marker([t.nap_lat, t.nap_lng], { icon: napIconDiv });
                var napPopup = '<div class="fw-bold mb-1">' + esc(t.nap_name || "NAP") + "</div>";
                napPopup += "<div class='text-muted small'>" + esc(t.nap_lat) + ", " + esc(t.nap_lng) + "</div>";
                nm.bindPopup(napPopup, { minWidth: 160 });
                nm.addTo(markersGroup);

                var line = L.polyline([[lat, lng], [t.nap_lat, t.nap_lng]], {
                    color: "#6366f1",
                    weight: 2.5,
                    opacity: 0.7,
                    dashArray: "8, 6"
                });
                line.addTo(markersGroup);
                bounds.push([t.nap_lat, t.nap_lng]);
            }
        });
        $("#techTicketMapModalLabel").text("Ticket Locations Map");
        modalEl.querySelector(".modal-dialog").className = "modal-dialog modal-dialog-centered";
        var bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        bsModal.show();
        setTimeout(function () {
            map.invalidateSize();
            if (bounds.length === 0) {
                map.setView([14.6, 121.0], 11);
            } else if (bounds.length === 1) {
                map.setView(bounds[0], 15);
            } else {
                map.fitBounds(bounds, { padding: [60, 60], maxZoom: 16 });
            }
        }, 200);
    }

    function subscriberIcon() {
        return L.divIcon({
            className: "nx-map-pin",
            html: '<i class="bi bi-geo-alt-fill" style="font-size:1.6rem;color:#2563eb;filter:drop-shadow(0 1px 3px rgba(0,0,0,.5));"></i>',
            iconSize: [24, 32],
            iconAnchor: [12, 32],
            popupAnchor: [0, -28]
        });
    }

    function napIcon() {
        return L.divIcon({
            className: "nx-map-pin",
            html: '<i class="bi bi-geo-alt-fill" style="font-size:1.6rem;color:#e11d48;filter:drop-shadow(0 1px 3px rgba(0,0,0,.5));"></i>',
            iconSize: [24, 32],
            iconAnchor: [12, 32],
            popupAnchor: [0, -28]
        });
    }

    function openLine(subLat, subLng, subLabel, napLat, napLng, napLabel) {
        ensureMap();
        clearMarkers();
        var subLatN = parseFloat(subLat);
        var subLngN = parseFloat(subLng);
        var napLatN = parseFloat(napLat);
        var napLngN = parseFloat(napLng);
        if (isNaN(subLatN) || isNaN(subLngN) || isNaN(napLatN) || isNaN(napLngN)) {
            return;
        }

        var subMarker = L.marker([subLatN, subLngN], { icon: subscriberIcon() });
        subMarker.bindPopup("<strong>Subscriber</strong><br>" + esc(subLabel || "") + "<br>" + esc(subLat) + ", " + esc(subLng), { minWidth: 180 });
        subMarker.addTo(markersGroup);

        var napMarker = L.marker([napLatN, napLngN], { icon: napIcon() });
        napMarker.bindPopup("<strong>NAP</strong><br>" + esc(napLabel || "") + "<br>" + esc(napLat) + ", " + esc(napLng), { minWidth: 180 });
        napMarker.addTo(markersGroup);

        var line = L.polyline([[subLatN, subLngN], [napLatN, napLngN]], {
            color: "#6366f1",
            weight: 3,
            opacity: 0.8,
            dashArray: "8, 6"
        });
        line.addTo(markersGroup);

        var bounds = L.latLngBounds([[subLatN, subLngN], [napLatN, napLngN]]);
        map.fitBounds(bounds, { padding: [60, 60], maxZoom: 16 });

        $("#techTicketMapModalLabel").text("Subscriber \u2194 NAP Connection");
        modalEl.querySelector(".modal-dialog").className = "modal-dialog modal-dialog-centered";
        var bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        bsModal.show();
        setTimeout(function () { map.invalidateSize(); }, 200);

        setTimeout(function () { subMarker.openPopup(); }, 350);
    }

    window.NXTicketMap = {
        openPin: openSinglePin,
        openAllTickets: openAllTickets,
        openLine: openLine
    };
})();
