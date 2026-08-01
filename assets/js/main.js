(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    initTheme();
    initScrollSpy();
    initNavbarClose();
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

    var toggles = document.querySelectorAll("[data-theme-toggle]");
    toggles.forEach(function (toggle) {
      toggle.addEventListener("click", function () {
        var next = root.getAttribute("data-bs-theme") === "dark" ? "light" : "dark";
        root.setAttribute("data-bs-theme", next);
        localStorage.setItem("nx-theme", next);
        updateThemeIcon();
      });
    });
  }

  function updateThemeIcon() {
    var isDark = document.documentElement.getAttribute("data-bs-theme") === "dark";
    var icons = document.querySelectorAll("[data-theme-icon]");
    icons.forEach(function (el) {
      el.classList.toggle("bi-sun-fill", isDark);
      el.classList.toggle("bi-moon-stars-fill", !isDark);
    });
  }

  function initScrollSpy() {
    var sections = document.querySelectorAll("section[id]");
    var navLinks = document.querySelectorAll(".navbar .nav-link");

    if (!sections.length || !navLinks.length) return;

    window.addEventListener("scroll", function () {
      var pos = window.scrollY + 120;
      var current = null;

      sections.forEach(function (sec) {
        if (pos >= sec.offsetTop) {
          current = sec.getAttribute("id");
        }
      });

      navLinks.forEach(function (link) {
        link.classList.remove("active");
        var href = link.getAttribute("href");
        if (current && href === "#" + current) {
          link.classList.add("active");
        }
      });
    });
  }

  function initNavbarClose() {
    var navCollapse = document.getElementById("mainNavbar");
    if (!navCollapse) return;

    navCollapse.querySelectorAll(".nav-link").forEach(function (link) {
      link.addEventListener("click", function () {
        if (navCollapse.classList.contains("show")) {
          bootstrap.Collapse.getInstance(navCollapse).hide();
        }
      });
    });
  }
})();
