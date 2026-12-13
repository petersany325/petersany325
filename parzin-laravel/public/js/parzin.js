(function () {
  const nav = document.getElementById("nav");
  const toggle = document.getElementById("navToggle");
  const links = document.getElementById("navLinks");
  const form = document.getElementById("quoteForm");
  const formNote = document.getElementById("formNote");
  const mobileQuery = window.matchMedia("(max-width: 768px)");

  function onScroll() {
    if (!nav) return;
    nav.classList.toggle("is-scrolled", window.scrollY > 24);
  }

  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  function setMobileNavTabbable(open) {
    if (!links) return;
    const anchors = links.querySelectorAll("a");
    const hide = mobileQuery.matches && !open;
    anchors.forEach(function (anchor) {
      if (hide) {
        anchor.setAttribute("tabindex", "-1");
      } else {
        anchor.removeAttribute("tabindex");
      }
    });
    if (hide) {
      links.setAttribute("inert", "");
    } else {
      links.removeAttribute("inert");
    }
  }

  function syncMobileNav() {
    const open = !!(links && links.classList.contains("is-open"));
    setMobileNavTabbable(open);
  }

  function closeMobileNav() {
    if (!links || !toggle) return;
    links.classList.remove("is-open");
    toggle.setAttribute("aria-expanded", "false");
    links.scrollTop = 0;
    setMobileNavTabbable(false);
  }

  if (toggle && links) {
    toggle.addEventListener("click", function () {
      const open = links.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      if (open) {
        links.scrollTop = 0;
      } else {
        links.scrollTop = 0;
      }
      setMobileNavTabbable(open);
    });

    links.querySelectorAll("a").forEach(function (anchor) {
      anchor.addEventListener("click", function () {
        closeMobileNav();
      });
    });

    if (typeof mobileQuery.addEventListener === "function") {
      mobileQuery.addEventListener("change", syncMobileNav);
    } else if (typeof mobileQuery.addListener === "function") {
      mobileQuery.addListener(syncMobileNav);
    }
    syncMobileNav();
  }

  const reveals = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: "0px 0px -40px 0px" }
    );
    reveals.forEach(function (el) {
      io.observe(el);
    });
  } else {
    reveals.forEach(function (el) {
      el.classList.add("is-visible");
    });
  }

  if (form && formNote) {
    form.addEventListener("submit", function (event) {
      event.preventDefault();
      formNote.hidden = false;
      form.reset();
    });
  }
})();
