(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    initTheme();
    initSidebar();
    initNavGroups();
    initCharts();
    initOnlineTable();
    initClock();
  });

  function initTheme() {
    var stored = localStorage.getItem("nx-theme");
    var root = document.documentElement;

    if (stored) {
      root.setAttribute("data-bs-theme", stored);
    } else if (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) {
      root.setAttribute("data-bs-theme", "dark");
    }

    updateThemeIcon();

    var toggle = document.getElementById("themeToggle");
    if (toggle) {
      toggle.addEventListener("click", function () {
        var next = root.getAttribute("data-bs-theme") === "dark" ? "light" : "dark";
        root.setAttribute("data-bs-theme", next);
        localStorage.setItem("nx-theme", next);
        updateThemeIcon();
      });
    }
  }

  function updateThemeIcon() {
    var isDark = document.documentElement.getAttribute("data-bs-theme") === "dark";
    var toggle = document.getElementById("themeToggle");
    if (toggle) {
      toggle.innerHTML = isDark
        ? '<i class="bi bi-sun-fill"></i>'
        : '<i class="bi bi-moon-stars-fill"></i>';
    }
  }

  function initSidebar() {
    var sidebar = document.getElementById("appSidebar");
    var backdrop = document.getElementById("sidebarBackdrop");
    var toggle = document.getElementById("sidebarToggle");

    if (toggle && sidebar && backdrop) {
      toggle.addEventListener("click", function () {
        sidebar.classList.toggle("open");
        backdrop.classList.toggle("show");
      });
      backdrop.addEventListener("click", function () {
        sidebar.classList.remove("open");
        backdrop.classList.remove("show");
      });
    }
  }

  function initNavGroups() {
    document.querySelectorAll("[data-group-toggle]").forEach(function (btn) {
      var group = btn.closest("[data-group]");
      if (!group) return;

      var key = "nx-nav-" + group.getAttribute("data-group");
      var stored = localStorage.getItem(key);
      if (stored === "1") {
        group.classList.add("open");
      } else if (stored === "0") {
        group.classList.remove("open");
      }

      btn.addEventListener("click", function () {
        var isOpen = group.classList.toggle("open");
        localStorage.setItem(key, isOpen ? "1" : "0");
      });
    });
  }

  function initClock() {
    var el = document.getElementById("topbarClock");
    if (!el) return;

    function tick() {
      var now = new Date();
      var h = String(now.getHours()).padStart(2, "0");
      var m = String(now.getMinutes()).padStart(2, "0");
      var s = String(now.getSeconds()).padStart(2, "0");
      el.textContent = h + ":" + m + ":" + s;
    }

    tick();
    setInterval(tick, 1000);
  }

  function initCharts() {
    if (typeof Chart === "undefined") return;

    Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
    Chart.defaults.borderColor = "rgba(139,147,167,0.2)";
    Chart.defaults.color = getComputedStyle(document.documentElement)
      .getPropertyValue("--nx-muted")
      .trim() || "#6b7280";

    var bandwidth = document.getElementById("chartBandwidth");
    if (bandwidth) {
      new Chart(bandwidth.getContext("2d"), {
        type: "line",
        data: {
          labels: ["00:00", "02:00", "04:00", "06:00", "08:00", "10:00", "12:00", "14:00", "16:00", "18:00", "20:00", "22:00"],
          datasets: [
            {
              label: "Download (Mbps)",
              data: [320, 260, 180, 210, 410, 560, 620, 680, 590, 470, 540, 610],
              borderColor: "#2563eb",
              backgroundColor: "rgba(37, 99, 235, 0.1)",
              fill: true,
              tension: 0.35,
              borderWidth: 2,
              pointRadius: 0,
              pointHitRadius: 12
            },
            {
              label: "Upload (Mbps)",
              data: [120, 90, 70, 85, 150, 200, 230, 250, 220, 180, 200, 235],
              borderColor: "#16a34a",
              backgroundColor: "rgba(22, 163, 74, 0.08)",
              fill: true,
              tension: 0.35,
              borderWidth: 2,
              pointRadius: 0,
              pointHitRadius: 12
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: "index", intersect: false },
          plugins: {
            legend: { position: "top", labels: { usePointStyle: true, boxWidth: 8 } }
          },
          scales: {
            y: { beginAtZero: true, grid: { color: "rgba(139,147,167,0.12)" } },
            x: { grid: { display: false } }
          }
        }
      });
    }

    var planChart = document.getElementById("chartPlans");
    if (planChart) {
      new Chart(planChart.getContext("2d"), {
        type: "doughnut",
        data: {
          labels: ["Fiber 50 Mbps", "Fiber 100 Mbps", "Fiber 200 Mbps", "Business 500 Mbps"],
          datasets: [
            {
              data: [520, 410, 290, 64],
              backgroundColor: ["#2563eb", "#16a34a", "#d97706", "#0891b2"],
              borderWidth: 2,
              borderColor: "#121826"
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: "62%",
          plugins: {
            legend: { position: "bottom", labels: { usePointStyle: true, boxWidth: 8, padding: 14 } }
          }
        }
      });
    }

    var authChart = document.getElementById("chartAuth");
    if (authChart && window.NX_AUTH_CHART && window.NX_AUTH_CHART.labels) {
      var ac = window.NX_AUTH_CHART;
      new Chart(authChart.getContext("2d"), {
        type: "bar",
        data: {
          labels: ac.labels,
          datasets: [
            {
              label: "Authenticated sessions",
              data: ac.accepted,
              backgroundColor: "#16a34a",
              borderRadius: 4,
              maxBarThickness: 42
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: "index", intersect: false },
          plugins: {
            legend: { position: "top", labels: { usePointStyle: true, boxWidth: 8 } }
          },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: "rgba(139,147,167,0.12)" } },
            x: { grid: { display: false } }
          }
        }
      });
    }
  }

  function initOnlineTable() {
    var table = document.getElementById("onlineTable");
    if (!table) return;

    if (typeof $.fn.DataTable === "undefined") return;

    $(table).DataTable({
      pageLength: 8,
      lengthChange: false,
      order: [[1, "asc"]],
      language: {
        search: "Search:",
        info: "Showing _START_ to _END_ of _TOTAL_ sessions",
        infoEmpty: "Showing 0 to 0 of 0 sessions",
        infoFiltered: "(filtered from _MAX_ total sessions)"
      },
      columnDefs: [{ orderable: false, targets: [0, 9] }],
      drawCallback: function () {
        var api = this.api();
        api.column(0, { order: "index" })
          .nodes()
          .each(function (cell, i) {
            cell.innerHTML = api.page.info().start + i + 1;
          });
      }
    });
  }
})();
