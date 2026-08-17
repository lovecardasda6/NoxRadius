(function (global) {
  "use strict";

  // Field Leader portal: install-prompt + online/offline awareness, daily team
  // composition, technician picker, and 3-minute GPS broadcasting.
  global.Tech = global.Tech || {};

  function initInstallPrompt() {
    var deferredPrompt = null;
    window.addEventListener("beforeinstallprompt", function (e) {
      e.preventDefault();
      deferredPrompt = e;
      var btn = document.getElementById("installAppBtn");
      if (btn) {
        btn.classList.remove("d-none");
        btn.addEventListener("click", function () {
          if (!deferredPrompt) return;
          deferredPrompt.prompt();
          deferredPrompt.userChoice.then(function () {
            deferredPrompt = null;
            btn.classList.add("d-none");
          });
        });
      }
    });
  }

  function initNetworkState() {
    function update() {
      var el = document.getElementById("netStateBadge");
      if (!el) return;
      var online = navigator.onLine;
      el.textContent = online ? "Online" : "Offline";
      el.className =
        "badge " +
        (online ? "bg-success" : "bg-danger") +
        " tech-net-state ms-2";
    }
    window.addEventListener("online", update);
    window.addEventListener("offline", update);
    update();
  }

  // ------------------------------------------------------------------ table
  function initCompositionTable() {
    var teamTable = document.getElementById("teamMembersTable");
    if (teamTable && typeof $.fn.DataTable !== "undefined") {
      $("#teamMembersTable").DataTable({
        responsive: true,
        pageLength: 25,
        lengthChange: false,
        order: [],
        columnDefs: [
          { targets: 0, orderable: false, render: function (data, type, row, meta) { return meta.row + 1; } },
          { targets: -1, orderable: false }
        ],
        language: {
          emptyTable: "No members assigned to this team yet."
        }
      });
      return;
    }

    var tableEl = document.getElementById("todayCompositionTable");
    if (!tableEl || typeof $.fn.DataTable === "undefined") return;

    tableEl._dt = $("#todayCompositionTable").DataTable({
      responsive: true,
      pageLength: 25,
      lengthChange: false,
      order: [[2, "asc"], [1, "asc"]],
      columnDefs: [
        { targets: 0, orderable: false, render: function (data, type, row, meta) { return meta.row + 1; } },
        { targets: -1, orderable: false },
        { targets: 2, visible: true }
      ],
      language: {
        emptyTable: "No composition recorded yet today. Use the Select buttons above to build your team."
      }
    });
  }

  function escText(s) {
    return String(s == null ? "" : s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  function renderCompositionTable() {
    var tableEl = document.getElementById("todayCompositionTable");
    if (!tableEl) return;
    var data = currentComposition();

    if (tableEl._dt) {
      var dt = tableEl._dt;
      dt.clear();
      data.forEach(function (r) {
        var roleHtml = r.role === "leader"
          ? '<span class="badge bg-primary"><i class="bi bi-star-fill me-1"></i>Leader</span>'
          : '<span class="badge bg-secondary"><i class="bi bi-person-fill me-1"></i>Member</span>';
        var removeHtml = '<button class="btn btn-sm btn-outline-danger btn-remove-tech" data-id="' + r.employee_id + '" data-name="' + escText(r.name) + '" title="Remove from today"><i class="bi bi-x-lg"></i></button>';
        dt.row.add(["", escText(r.name), roleHtml, removeHtml]);
      });
      dt.draw();
      return;
    }

    var tbody = $("#todayCompositionTable tbody").empty();
    if (!data.length) {
      tbody.html('<tr><td colspan="4" class="text-center text-muted-c py-4">No composition recorded yet today. Use the Select buttons above to build your team.</td></tr>');
      return;
    }
    data.forEach(function (r) {
      var badge = r.role === "leader" ? "bg-primary" : "bg-secondary";
      var icon = r.role === "leader" ? "bi-star-fill" : "bi-person-fill";
      var label = r.role === "leader" ? "Leader" : "Member";
      $("<tr>")
        .append($("<td></td>"))
        .append($("<td>").addClass("fw-semibold").text(r.name))
        .append($("<td>").append('<span class="badge ' + badge + '"><i class="bi ' + icon + ' me-1"></i>' + label + "</span>"))
        .append($("<td>").addClass("text-end").append(
          $("<button>").addClass("btn btn-sm btn-outline-danger btn-remove-tech")
            .attr("data-id", r.employee_id).attr("data-name", r.name).attr("title", "Remove from today")
            .html('<i class="bi bi-x-lg"></i>')
        ))
        .appendTo(tbody);
    });
  }

  // --------------------------------------------------------------- picker
  function currentComposition() {
    return window.NX_TODAY_COMPOSITION || [];
  }

  function currentMembers() {
    return currentComposition().filter(function (r) { return r.role !== "leader"; }).map(function (r) { return r.employee_id; });
  }

  function currentLeaderId() {
    var lead = currentComposition().filter(function (r) { return r.role === "leader"; });
    return lead.length ? lead[0].employee_id : 0;
  }

  function initTechPicker() {
    var role = "";
    var searchTimer = null;

    function openPicker(targetRole) {
      role = targetRole;
      $("#techPickerTitle").text(role === "leader" ? "Select Team Leader" : "Select Team Member");
      $("#techPickerSearch").val("");
      renderCandidates("");
      $("#techPickerModal").modal("show");
    }

    function renderCandidates(term) {
      var tbody = $("#techPickerBody").empty();
      var q = (term || "").toLowerCase();
      var assigned = {};
      currentComposition().forEach(function (r) { assigned[String(r.employee_id)] = true; });

      var filtered = (window.NX_TECH_CANDIDATES || []).filter(function (c) {
        if (assigned[String(c.id)]) return false;
        if (q === "") return true;
        return (c.name || "").toLowerCase().indexOf(q) !== -1 ||
               (c.position || "").toLowerCase().indexOf(q) !== -1;
      });

      if (!filtered.length) {
        tbody.append('<tr><td colspan="5" class="text-center text-muted-c py-4">No available technicians found.</td></tr>');
        $("#techPickerHint").text("Employees already on today's team are hidden.");
        return;
      }

      filtered.forEach(function (c, i) {
        $("<tr>")
          .append($("<td>").text(i + 1))
          .append($("<td>").addClass("fw-semibold").text(c.name))
          .append($("<td>").text(c.position || "—"))
          .append($("<td>").text(c.branch_name || "Unassigned"))
          .append(
            $("<td>").addClass("text-center").append(
              $("<button>").addClass("btn btn-sm btn-primary btn-pick-tech")
                .attr("data-id", c.id).attr("data-name", c.name)
                .html('<i class="bi bi-check-lg"></i> Select')
            )
          )
          .appendTo(tbody);
      });
      $("#techPickerHint").text("Tap Select to add " + (role === "leader" ? "this technician as the team leader" : "this technician as a team member") + " for today.");
    }

    $("#selectLeaderBtn").on("click", function () { openPicker("leader"); });
    $("#selectMemberBtn").on("click", function () { openPicker("member"); });

    $("#techPickerSearch").on("input", function () {
      var term = $(this).val();
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () { renderCandidates(term); }, 150);
    });

    $(document).off("click", ".btn-pick-tech").on("click", ".btn-pick-tech", function () {
      var btn = $(this);
      var leaderId = role === "leader" ? parseInt(btn.data("id"), 10) : currentLeaderId();
      var members = role === "member"
        ? currentMembers().concat([parseInt(btn.data("id"), 10)])
        : currentMembers();
      saveComposition(leaderId, members, "Added " + btn.data("name") + " as " + role + ".");
    });
  }

  function saveComposition(leaderId, members, successMessage) {
    var payload = ["csrf_token=" + encodeURIComponent(window.NX_CSRF || "")];
    if (leaderId) payload.push("leader_id=" + encodeURIComponent(leaderId));
    (members || []).forEach(function (m) {
      if (String(m) !== String(leaderId)) payload.push("member_ids[]=" + encodeURIComponent(m));
    });
    if (window.NX_GPS_FIX) {
      payload.push("gps_coordinate=" + encodeURIComponent(window.NX_GPS_FIX.latitude + "," + window.NX_GPS_FIX.longitude));
    }

    $.ajax({
      url: window.NX_COMPOSITION_URL,
      method: "POST",
      data: payload.join("&"),
      dataType: "json",
      beforeSend: function () { $("#techPickerModal").modal("hide"); }
    })
      .done(function (res) {
        if (res && res.success) {
          // Refresh the in-memory composition from the server so the table can
          // update in place (no page reload) and so later leader/member picks
          // always build on the full, current team instead of clearing it.
          window.NX_TODAY_COMPOSITION = (res.composition || []).map(function (r) {
            var rawRole = r.team_role || "member";
            return {
              id: parseInt(r.id, 10) || 0,
              employee_id: parseInt(r.employee_id, 10) || 0,
              name: r.name || "",
              role: rawRole === "team_leader" ? "leader" : (rawRole === "leader" ? "leader" : "member")
            };
          });
          renderCompositionTable();
          if (typeof Swal !== "undefined") {
            Swal.fire({ icon: "success", title: res.message || "Today's composition updated.", timer: 1200, showConfirmButton: false });
          }
        } else {
          if (typeof Swal !== "undefined") {
            Swal.fire({ icon: "error", title: (res && res.message) || "Failed to update composition." });
          }
        }
      })
      .fail(function () {
        if (typeof Swal !== "undefined") {
          Swal.fire({ icon: "error", title: "Failed to update composition." });
        }
      });
  }

  $(document).off("click", ".btn-remove-tech").on("click", ".btn-remove-tech", function () {
    var btn = $(this);
    var members = currentMembers();
    var leaderId = currentLeaderId();
    var removedId = parseInt(btn.data("id"), 10);

    if (leaderId === removedId) {
      leaderId = 0;
      members = members.length ? members : [];
    } else {
      members = members.filter(function (id) { return id !== removedId; });
    }
    saveComposition(leaderId, members, "Removed from today's team.");
  });

  // ------------------------------------------------------------------ GPS
  function initGpsBroadcast() {
    var sendBtn = document.getElementById("gpsSendNowBtn");
    var coordsText = document.getElementById("gpsCoordsText");
    var lastText = document.getElementById("gpsLastText");

    function hasGeolocation() {
      return "geolocation" in navigator;
    }

    function sendLocation(lat, lng) {
      window.NX_GPS_FIX = { latitude: lat, longitude: lng };
      if (coordsText) coordsText.textContent = lat.toFixed(6) + ", " + lng.toFixed(6);
      if (lastText) lastText.textContent = new Date().toLocaleTimeString();

      $.ajax({
        url: window.NX_LOCATION_URL,
        method: "POST",
        data: {
          csrf_token: window.NX_CSRF || "",
          employee_id: window.NX_GPS_EMPLOYEE_ID || 0,
          team_role: window.NX_GPS_EMPLOYEE_ROLE || "",
          latitude: lat,
          longitude: lng
        },
        dataType: "json"
      }).fail(function () {
        // Offline broadcasts are simply retried on the next tick.
      });
    }

    function broadcast() {
      if (!hasGeolocation()) {
        if (coordsText) coordsText.textContent = "GPS not supported on this device.";
        return;
      }
      navigator.geolocation.getCurrentPosition(
        function (pos) {
          sendLocation(pos.coords.latitude, pos.coords.longitude);
        },
        function () {
          if (coordsText) coordsText.textContent = "Location unavailable. Tap Broadcast now when you have a signal.";
        },
        { enableHighAccuracy: true, maximumAge: 30000, timeout: 20000 }
      );
    }

    if (!hasGeolocation()) {
      if (coordsText) coordsText.textContent = "GPS not supported on this device.";
      if (sendBtn) sendBtn.disabled = true;
      return;
    }

    broadcast();
    setInterval(broadcast, window.NX_GPS_INTERVAL_MS || 180000);

    document.addEventListener("visibilitychange", function () {
      if (!document.hidden) broadcast();
    });

    if (sendBtn) sendBtn.addEventListener("click", broadcast);
  }

  document.addEventListener("DOMContentLoaded", function () {
    initInstallPrompt();
    initNetworkState();
    initCompositionTable();
    initTechPicker();
    initGpsBroadcast();
  });

  // ------------------------------------------------------------------ billing
  // Payment Received (Finance -> Billing): subscriber picker, plan/amount
  // autofill, client signature pad, optional proof images, and the
  // payment/proof tables.

  function initSignaturePad() {
    var canvas = document.getElementById("signatureCanvas");
    var dataInput = document.getElementById("paymentSignatureData");
    if (!canvas || !dataInput) return;

    var ctx = canvas.getContext("2d");
    var drawing = false;
    var hasInk = false;

    ctx.lineWidth = 3;
    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    ctx.strokeStyle = "#0f172a";

    function pos(e) {
      var rect = canvas.getBoundingClientRect();
      var x = (e.clientX - rect.left) * (canvas.width / rect.width);
      var y = (e.clientY - rect.top) * (canvas.height / rect.height);
      return { x: x, y: y };
    }

    function start(e) {
      e.preventDefault();
      drawing = true;
      hasInk = true;
      var p = pos(e);
      ctx.beginPath();
      ctx.moveTo(p.x, p.y);
      canvas.setPointerCapture && canvas.setPointerCapture(e.pointerId);
    }

    function move(e) {
      if (!drawing) return;
      e.preventDefault();
      var p = pos(e);
      ctx.lineTo(p.x, p.y);
      ctx.stroke();
    }

    function stop() {
      if (!drawing) return;
      drawing = false;
      if (hasInk) {
        dataInput.value = canvas.toDataURL("image/png");
      }
    }

    canvas.addEventListener("pointerdown", start);
    canvas.addEventListener("pointermove", move);
    canvas.addEventListener("pointerup", stop);
    canvas.addEventListener("pointerleave", stop);

    var clearBtn = document.getElementById("clearSignatureBtn");
    if (clearBtn) {
      clearBtn.addEventListener("click", function () {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasInk = false;
        drawing = false;
        dataInput.value = "";
      });
    }
  }

  function renderProofPreviews() {
    var row = document.getElementById("proofPreviewRow");
    if (!row) return;
    row.innerHTML = "";
    (window.__paymentProofs || []).forEach(function (proof, i) {
      var wrap = document.createElement("div");
      wrap.className = "proof-thumb";
      wrap.style.position = "relative";

      var img = document.createElement("img");
      img.src = proof.data;
      img.width = 72;
      img.height = 72;
      img.className = "border rounded object-fit-cover";

      var rm = document.createElement("button");
      rm.type = "button";
      rm.className = "btn btn-sm btn-danger btn-remove-proof";
      rm.style.position = "absolute";
      rm.style.top = "-6px";
      rm.style.right = "-6px";
      rm.style.borderRadius = "50%";
      rm.style.lineHeight = "1";
      rm.innerHTML = '<i class="bi bi-x"></i>';
      rm.setAttribute("data-index", String(i));

      wrap.appendChild(img);
      wrap.appendChild(rm);
      row.appendChild(wrap);
    });
  }

  function initProofUpload() {
    var input = document.getElementById("paymentProofInput");
    if (!input) return;
    window.__paymentProofs = window.__paymentProofs || [];

    input.addEventListener("change", function () {
      var files = Array.prototype.slice.call(input.files || []);
      var remaining = 5 - window.__paymentProofs.length;
      if (files.length > remaining) {
        CRUD.toast("error", "A maximum of 5 proof images is allowed.");
        files = files.slice(0, remaining);
      }
      files.forEach(function (file) {
        if (!/^image\//.test(file.type)) return;
        var reader = new FileReader();
        reader.onload = function () {
          if (window.__paymentProofs.length >= 5) return;
          window.__paymentProofs.push({ data: reader.result, name: file.name });
          renderProofPreviews();
        };
        reader.readAsDataURL(file);
      });
      input.value = "";
    });

    $(document).off("click", ".btn-remove-proof").on("click", ".btn-remove-proof", function () {
      var idx = parseInt($(this).attr("data-index"), 10);
      window.__paymentProofs.splice(idx, 1);
      renderProofPreviews();
    });
  }

  function initSubscriberPicker() {
    var subscriberId = document.getElementById("paymentSubscriberId");
    var display = document.getElementById("paymentSubscriberDisplay");
    var planBox = document.getElementById("paymentPlan");
    var amount = document.getElementById("paymentAmount");
    var pickerSearch = document.getElementById("subscriberPickerSearch");
    var pickerTable = document.getElementById("subscriberPickerTable");
    var searchBtn = document.getElementById("btnSearchSubscriber");
    if (!subscriberId || !pickerTable || !pickerSearch || !searchBtn) return;

    var selected = null;
    var timer = null;
    var dt = null;

    function ensureTable() {
      if (dt) return dt;
      if (typeof $.fn.DataTable === "undefined") return null;
      dt = $(pickerTable).DataTable({
        pageLength: 10,
        lengthChange: false,
        searching: false,
        info: false,
        order: [],
        columnDefs: [
          { targets: 0, orderable: false },
          { targets: -1, orderable: false }
        ],
        drawCallback: function () {
          var api = this.api();
          api.column(0, { order: "index" })
            .nodes()
            .each(function (cell, i) {
              cell.innerHTML = api.page.info().start + i + 1;
            });
        },
        language: {
          emptyTable: "No subscribers found."
        }
      });
      return dt;
    }

    function render(list) {
      var table = ensureTable();
      if (!table) return;
      table.clear();
      list.forEach(function (s) {
        var fee = Number(s.plan_fee || 0);
        var duration = Number(s.plan_duration_days || 0);
        var prepaid = !!s.prepaid;
        var planCell = CRUD.escHtml(s.plan_name || "No plan");
        if (prepaid) {
          planCell += ' <span class="badge bg-info text-dark">Prepaid &middot; ' + duration + ' day(s)</span>';
        }
        var btn = $("<button>")
          .addClass("btn btn-sm btn-primary btn-pick-subscriber")
          .attr("data-id", s.id)
          .attr("data-name", s.name || "")
          .attr("data-account", s.account_id || "")
          .attr("data-plan", (s.plan_name || "No plan") + " - PHP " + fee.toFixed(2))
          .attr("data-fee", fee.toFixed(2))
          .attr("data-category", prepaid ? "Prepaid" : "")
          .attr("data-duration", duration)
          .attr("data-expiration", s.expiration_date || "")
          .html('<i class="bi bi-check-lg me-1"></i>Select');
        table.row.add([
          "",
          '<div class="fw-semibold small">' + CRUD.escHtml(s.name) +
            ' <span class="text-muted-c small">' + CRUD.escHtml(s.account_id || "") + "</span></div>",
          planCell,
          "PHP " + fee.toFixed(2),
          s.expiration_date
            ? '<span class="small text-muted-c text-nowrap">' + CRUD.escHtml(s.expiration_date) + "</span>"
            : '<span class="text-muted-c">—</span>',
          btn.prop("outerHTML")
        ]);
      });
      table.draw();
    }

    function load(term) {
      $.getJSON(window.NX_PAYMENT_SEARCH_URL, { term: term || "", limit: 200, csrf_token: window.NX_CSRF || "" })
        .done(function (res) { render((res && res.subscribers) || []); })
        .fail(function () { render([]); });
    }

    searchBtn.addEventListener("click", function () {
      $("#subscriberPickerModal").modal("show");
      pickerSearch.value = "";
      load("");
    });

    pickerSearch.addEventListener("input", function () {
      var term = pickerSearch.value.trim();
      clearTimeout(timer);
      timer = setTimeout(function () { load(term); }, 300);
    });

    function addDays(dateStr, days) {
      var base = String(dateStr || "").replace(/^(\d{4}-\d{2}-\d{2}).*$/, "$1");
      var d = new Date(base + "T00:00:00");
      d.setDate(d.getDate() + days);
      var m = String(d.getMonth() + 1).padStart(2, "0");
      var day = String(d.getDate()).padStart(2, "0");
      return d.getFullYear() + "-" + m + "-" + day;
    }

    function todayStr() {
      var d = new Date();
      var m = String(d.getMonth() + 1).padStart(2, "0");
      var day = String(d.getDate()).padStart(2, "0");
      return d.getFullYear() + "-" + m + "-" + day;
    }

    function updatePrepaidHint() {
      var hint = document.getElementById("paymentPrepaidHint");
      if (!hint) return;
      if (!selected || selected.category !== "Prepaid" || selected.duration < 1) {
        hint.classList.add("d-none");
        hint.innerHTML = "";
        return;
      }
      var base = selected.expiration && selected.expiration >= todayStr() ? selected.expiration : todayStr();
      var to = addDays(base, selected.duration);
      hint.className = "mb-3 mt-2 alert alert-info py-2";
      hint.innerHTML = '<i class="bi bi-calendar-plus me-1"></i>Prepaid ' + selected.duration +
        ' day(s): this payment will move the account expiration to <strong>' + CRUD.escHtml(to) +
        "</strong>.";
    }

    $(document).off("click", ".btn-pick-subscriber").on("click", ".btn-pick-subscriber", function () {
      var btn = $(this);
      selected = {
        id: btn.data("id"),
        name: btn.data("name"),
        account_id: btn.data("account"),
        plan_name: btn.data("plan"),
        plan_fee: Number(btn.data("fee") || 0),
        category: btn.data("category") || "",
        duration: Number(btn.data("duration") || 0),
        expiration: btn.data("expiration") || ""
      };
      subscriberId.value = selected.id;
      display.value = selected.name + " (" + selected.account_id + ")";
      planBox.value = selected.plan_name;
      amount.value = selected.plan_fee.toFixed(2);
      updatePrepaidHint();
      $("#subscriberPickerModal").modal("hide");
      CRUD.toast("success", "Subscriber selected.");
    });

    return { getSelected: function () { return selected; } };
  }

  function initPaymentForm() {
    var form = document.getElementById("paymentForm");
    if (!form) return;
    var picker = initSubscriberPicker();

    $("#addPaymentBtn").off("click").on("click", function () {
      form.reset();
      document.getElementById("paymentSubscriberId").value = "";
      document.getElementById("paymentSubscriberDisplay").value = "";
      document.getElementById("paymentSignatureData").value = "";
      document.getElementById("paymentPlan").value = "";
      var hint = document.getElementById("paymentPrepaidHint");
      if (hint) {
        hint.classList.add("d-none");
        hint.innerHTML = "";
      }
      window.__paymentProofs = [];
      renderProofPreviews();
      var canvas = document.getElementById("signatureCanvas");
      if (canvas) canvas.getContext("2d").clearRect(0, 0, canvas.width, canvas.height);
      $("#paymentModal").modal("show");
    });

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var btn = document.getElementById("paymentSaveBtn");
      var subscriber = picker.getSelected();
      var subscriberId = document.getElementById("paymentSubscriberId").value;
      var amount = document.getElementById("paymentAmount").value.trim();
      var signature = document.getElementById("paymentSignatureData").value;
      var notes = document.getElementById("paymentNotes").value;

      if (!subscriber || !subscriberId) {
        CRUD.toast("error", "Please search and select a subscriber.");
        return;
      }
      if (amount === "" || isNaN(parseFloat(amount)) || parseFloat(amount) <= 0) {
        CRUD.toast("error", "Enter a valid amount.");
        return;
      }
      if (!signature) {
        CRUD.toast("error", "Have the client sign the pad first.");
        return;
      }

      if (btn) btn.disabled = true;

      var data = {
        csrf_token: window.NX_CSRF || "",
        subscriber_id: subscriberId,
        amount: amount,
        notes: notes,
        signature_data: signature,
        proof_images: (window.__paymentProofs || []).map(function (p) { return p.data; })
      };

      $.ajax({
        url: window.NX_PAYMENT_SAVE_URL,
        method: "POST",
        data: data,
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Payment recorded!");
            setTimeout(function () { window.location.reload(); }, 900);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to record payment.");
            if (btn) btn.disabled = false;
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to record payment.");
          if (btn) btn.disabled = false;
        });
    });
  }

  function initProofViewer() {
    var signatureImg = document.getElementById("proofSignature");
    if (!signatureImg) return;

    $(document).off("click", ".btn-view-proof").on("click", ".btn-view-proof", function () {
      var btn = $(this);
      $("#proofSubscriber").text(btn.data("subscriber") || "");
      try {
        signatureImg.src = atob(btn.data("signature") || "");
      } catch (e) {
        signatureImg.removeAttribute("src");
      }
      $("#proofImagesRow").empty();
      $("#proofModal").modal("show");

      var paymentId = btn.data("payment-id");
      $.getJSON(window.NX_PROOFS_URL, { payment_id: paymentId, csrf_token: window.NX_CSRF || "" })
        .done(function (res) {
          if (!res || !res.success) return;
          var row = $("#proofImagesRow");
          (res.proofs || []).forEach(function (proof) {
            $("<img>")
              .attr("src", proof.image_data)
              .addClass("proof-view-img img-fluid border rounded")
              .attr("style", "max-height: 200px;")
              .appendTo(row);
          });
          if (!(res.proofs || []).length) {
            row.html('<span class="text-muted-c small">No additional proof images.</span>');
          }
        });
    });
  }

  function initPayments() {
    var tableEl = document.getElementById("techPaymentsTable");
    if (!tableEl) return;

    if (typeof CRUD !== "undefined" && CRUD.initTable) {
      CRUD.initTable("#techPaymentsTable", { order: [[3, "desc"]] });
    }

    initSignaturePad();
    initProofUpload();
    initPaymentForm();
    initProofViewer();
  }

  global.Tech.initPayments = initPayments;
})(window);
