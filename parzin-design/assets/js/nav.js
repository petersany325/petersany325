(function () {
  var base = document.body.getAttribute("data-base") || "";
  window.PARZIN_NAV = [
    { href: base + "index.html#top", label: "خانه" },
    { href: base + "page.html?p=products", label: "محصولات" },
    { href: base + "page.html?p=services", label: "خدمات" },
    { href: base + "page.html?p=projects", label: "پروژه‌ها" },
    { href: base + "page.html?p=blog", label: "بلاگ" },
    { href: base + "index.html#quote", label: "سفارش و استعلام", cta: true },
    { href: base + "page.html?p=about", label: "درباره ما" },
    { href: base + "membership.html", label: "کارت آب" },
    { href: base + "login.html", label: "ورود" },
    { href: base + "register.html", label: "ثبت‌نام" }
  ];

  var nav = document.getElementById("navLinks");
  if (!nav) return;
  // Rebuild chip markup even when static fallback links exist.
  nav.innerHTML = window.PARZIN_NAV.map(function (item) {
    var cls = "nav-chip" + (item.cta ? " is-cta" : "");
    return '<a class="' + cls + '" href="' + item.href + '"><span class="nav-chip-glow" aria-hidden="true"></span><span class="nav-chip-label">' + item.label + "</span></a>";
  }).join("");
})();
