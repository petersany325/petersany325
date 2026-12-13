window.PARZIN_PAGES = [
  { id: "home", title: "خانه", url: "index.html" },
  { id: "products", title: "محصولات", url: "page.html?p=products" },
  { id: "services", title: "خدمات", url: "page.html?p=services" },
  { id: "projects", title: "پروژه‌ها", url: "page.html?p=projects" },
  { id: "blog", title: "بلاگ", url: "page.html?p=blog" },
  { id: "about", title: "درباره ما", url: "page.html?p=about" },
  { id: "quote", title: "سفارش و استعلام", url: "index.html#quote" },
  { id: "membership", title: "کارت آب", url: "membership.html" },
  { id: "login", title: "ورود", url: "login.html" },
  { id: "register", title: "ثبت‌نام", url: "register.html" }
];

window.PARZIN_DEFAULT_BLOCKS = {
  products: [
    { type: "banner", title: "سیستم‌های آلومینیومی پرزین", text: "پنجره، درب و کرتین‌وال — نمونه قابل ویرایش در صفحه‌ساز.", href: "index.html#quote", cta: "استعلام" },
    { type: "text", title: "محصولات", text: "مقاطع و یراق متناسب با پروژه ساختمانی و صنعتی." }
  ],
  services: [
    { type: "text", title: "خدمات", text: "مشاوره، تولید، نصب و پشتیبانی فنی پرزین." },
    { type: "button", label: "ثبت سفارش", href: "index.html#quote" }
  ],
  projects: [
    { type: "gallery", title: "نمونه پروژه‌ها" }
  ],
  blog: [
    { type: "text", title: "بلاگ", text: "نکات انتخاب پروفیل، شیشه و نما." }
  ],
  about: [
    { type: "text", title: "درباره پرزین", text: "گروه تولیدی و بازرگانی پرزین؛ سیستم‌های آلومینیومی از تولید تا اجرا." },
    { type: "button", label: "تماس و استعلام", href: "index.html#quote" }
  ]
};
