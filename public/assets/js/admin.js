// ===== ADMIN JS — Kantin Digital =====
document.addEventListener("DOMContentLoaded", function () {

  // ===== SIDEBAR TOGGLE =====
  const toggle  = document.getElementById("sidebarToggle");
  const sidebar = document.getElementById("adminSidebar");
  const main    = document.getElementById("adminMain");

  // Create mobile overlay
  let overlay = document.getElementById("sidebarOverlay");
  if (!overlay) {
    overlay = document.createElement("div");
    overlay.id = "sidebarOverlay";
    overlay.className = "sidebar-overlay";
    document.body.appendChild(overlay);
  }

  function isMobile() { return window.innerWidth <= 768; }

  function openSidebar() {
    if (isMobile()) {
      sidebar.classList.add("open");
      overlay.classList.add("active");
      document.body.style.overflow = "hidden";
    } else {
      sidebar.classList.toggle("collapsed");
      document.body.classList.toggle("sidebar-collapsed");
    }
  }

  function closeSidebar() {
    sidebar.classList.remove("open");
    overlay.classList.remove("active");
    document.body.style.overflow = "";
  }

  if (toggle && sidebar) {
    toggle.addEventListener("click", openSidebar);
  }

  overlay.addEventListener("click", closeSidebar);

  // Close on resize to desktop
  window.addEventListener("resize", function () {
    if (!isMobile()) closeSidebar();
  });

  // ===== MODALS =====
  document.querySelectorAll(".modal-overlay").forEach(function (el) {
    el.addEventListener("click", function (e) {
      if (e.target === el) el.classList.remove("active");
    });
  });

  // Close modal with Escape key
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      document.querySelectorAll(".modal-overlay.active").forEach(function (m) {
        m.classList.remove("active");
      });
    }
  });

  // ===== AUTO-HIDE ALERTS =====
  document.querySelectorAll(".alert").forEach(function (el) {
    setTimeout(function () {
      el.style.transition = "opacity 0.4s ease, transform 0.4s ease";
      el.style.opacity    = "0";
      el.style.transform  = "translateY(-8px)";
      setTimeout(function () { el.remove(); }, 400);
    }, 5000);
  });

  // ===== ACTIVE NAV HIGHLIGHT =====
  const currentPath = window.location.pathname;
  document.querySelectorAll(".nav-item").forEach(function (link) {
    if (link.href && currentPath.includes(link.getAttribute("href"))) {
      link.classList.add("active");
    }
  });

  // ===== CONFIRM DELETE =====
  document.querySelectorAll("[data-confirm]").forEach(function (el) {
    el.addEventListener("click", function (e) {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  // ===== SELECT AUTO-SUBMIT =====
  document.querySelectorAll(".select-autosubmit").forEach(function (sel) {
    sel.addEventListener("change", function () {
      this.closest("form").submit();
    });
  });

});
