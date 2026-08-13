(function (global) {
  "use strict";

  // Field Leader portal: install-prompt + online/offline awareness helper.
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

  function initRoster() {
    var btn = document.getElementById("rosterSaveBtn");
    if (!btn || typeof $ === "undefined") return;

    var leaderEl = document.getElementById("leader_id");
    var memberBoxes = document.querySelectorAll('input[name="member_ids[]"]');

    btn.addEventListener("click", function () {
      var leader = leaderEl ? leaderEl.value : "";
      var members = [];
      memberBoxes.forEach(function (cb) {
        if (cb.checked) members.push(cb.value);
      });

      if (!leader && members.length === 0) {
        Swal.fire({
          icon: "warning",
          title: "Nothing selected",
          text: "Save anyway to clear the roster?",
          showCancelButton: true,
          confirmButtonText: "Yes, clear it"
        }).then(function (result) {
          if (result.value) {
            submitRoster(btn, leader, members);
          }
        });
        return;
      }

      submitRoster(btn, leader, members);
    });
  }

  function submitRoster(btn, leader, members) {
    var payload = ["csrf_token=" + encodeURIComponent(window.NX_CSRF || "")];
    if (leader) {
      payload.push("leader_id=" + encodeURIComponent(leader));
    }
    members.forEach(function (m) {
      if (String(m) !== String(leader)) {
        payload.push("member_ids[]=" + encodeURIComponent(m));
      }
    });

    $(btn).prop("disabled", true);
    $.ajax({
      url: window.NX_ROSTER_URL,
      method: "POST",
      data: payload.join("&"),
      dataType: "json"
    })
      .done(function (res) {
        if (res && res.success) {
          Swal.fire({ icon: "success", title: res.message || "Composition updated.", timer: 2000, showConfirmButton: false });
          setTimeout(function () {
            window.location.reload();
          }, 1200);
        } else {
          Swal.fire({ icon: "error", title: (res && res.message) || "Failed to update composition." });
        }
      })
      .fail(function () {
        Swal.fire({ icon: "error", title: "Failed to update composition." });
      })
      .always(function () {
        $(btn).prop("disabled", false);
      });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initInstallPrompt();
    initNetworkState();
    initRoster();
  });
})(window);