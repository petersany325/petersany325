<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <meta name="theme-color" content="#0e1014" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', $siteSettings['site_name'] ?? 'گروه تولیدی و بازرگانی پرزین')</title>
  <meta name="description" content="@yield('description', $siteSettings['hero_lead'] ?? 'سیستم‌های آلومینیومی پرزین')" />
  <link rel="preload" as="image" href="{{ asset('assets/img/hero-1280.webp') }}" fetchpriority="high" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/parzin.css') }}?v=12" />
  @stack('head')
</head>
<body>
  @php
    $brand = $siteSettings['site_name'] ?? 'گروه تولیدی و بازرگانی پرزین';
    $headerMenus = $headerMenus ?? collect();
    $footerMenus = $footerMenus ?? collect();
  @endphp

  <div class="brand-banner" id="brandBanner">
    <a class="banner-logo-plate" href="{{ url('/') }}" aria-label="پرزین">
      <img src="{{ asset('assets/img/logo-mark-nav.webp') }}" width="44" height="44" alt="لوگوی پرزین" />
      <span>
        <strong>PARZIN</strong>
        <em>Aluminium Systems</em>
      </span>
    </a>
    <p class="banner-tag">{{ $siteSettings['site_tagline'] ?? 'گروه تولیدی و بازرگانی پرزین' }}</p>
  </div>

  <header class="site-nav {{ request()->routeIs('home') ? '' : 'is-scrolled' }}" id="nav">
    <div class="container nav-inner">
      <div class="nav-right">
        <a href="{{ url('/') }}" class="brand" aria-label="پرزین — صفحه اصلی">
          <span class="brand-copy">
            <span class="brand-fa">پرزین</span>
            <span class="brand-en">PARZIN</span>
          </span>
        </a>
        <nav class="nav-links" id="navLinks" aria-label="منوی اصلی">
          @forelse ($headerMenus as $item)
            @php $kids = $item->relationLoaded('children') ? $item->children : collect(); @endphp
            @if ($kids->isNotEmpty())
              <div class="nav-branch">
                <div class="nav-branch-row">
                  <a class="nav-branch-link" href="{{ $item->resolvedUrl() }}">{{ $item->label }}</a>
                  <button class="nav-branch-toggle" type="button" data-tree-toggle aria-expanded="false" aria-label="زیرمنوی {{ $item->label }}">
                    <span class="nav-branch-caret" aria-hidden="true"></span>
                  </button>
                </div>
                <div class="nav-leaves" hidden>
                  @foreach ($kids as $child)
                    <a href="{{ $child->resolvedUrl() }}" @if ($child->open_in_new_tab) target="_blank" rel="noopener" @endif>{{ $child->label }}</a>
                  @endforeach
                </div>
              </div>
            @else
              <a
                href="{{ $item->resolvedUrl() }}"
                class="{{ $item->style === 'cta' ? 'nav-cta' : '' }}"
                @if ($item->open_in_new_tab) target="_blank" rel="noopener" @endif
              >{{ $item->label }}</a>
            @endif
          @empty
            <a href="{{ url('/') }}">خانه</a>
            <a href="{{ url('/p/products') }}">محصولات</a>
            <a href="{{ url('/p/services') }}">خدمات</a>
            <a href="{{ url('/p/projects') }}">پروژه‌ها</a>
            <a href="{{ url('/blog') }}">بلاگ</a>
            <a href="{{ route('quote') }}" class="nav-cta">سفارش و استعلام</a>
            <a href="{{ route('about') }}">درباره ما</a>
          @endforelse
          @auth
            <a class="nav-auth" href="{{ route('account') }}">حساب من</a>
            <form method="post" action="{{ route('logout') }}" style="display:contents">
              @csrf
              <button class="nav-auth" type="submit">خروج</button>
            </form>
          @else
            <a class="nav-auth" href="{{ route('login') }}">ورود</a>
            <a class="nav-auth nav-auth-solid" href="{{ route('register') }}">ثبت‌نام</a>
          @endauth
        </nav>
      </div>
      <button class="nav-toggle" id="navToggle" aria-label="منو" type="button" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </header>

  <main id="top">
    @yield('content')
  </main>

  <footer class="site-footer advanced-footer" id="footer">
    <div class="container footer-top">
      <div class="footer-col footer-about">
        <div class="footer-brand">
          <img src="{{ asset('assets/img/logo-mark-nav.webp') }}" width="40" height="40" alt="" loading="lazy" decoding="async" />
          <div>
            <strong>{{ $brand }}</strong>
            <span>{{ $siteSettings['site_tagline'] ?? 'PARZIN Aluminium Systems' }}</span>
          </div>
        </div>
        <p>{{ $siteSettings['footer_about'] ?? ($siteSettings['hero_lead'] ?? 'تولید و بازرگانی سیستم‌های آلومینیومی درب، پنجره و نما.') }}</p>
        <a class="btn btn-primary footer-cta" href="{{ route('quote') }}">سفارش و استعلام</a>
      </div>

      <div class="footer-col">
        <h3>دسترسی سریع</h3>
        <nav class="footer-links">
          @forelse ($footerMenus as $item)
            <a href="{{ $item->resolvedUrl() }}" @if ($item->open_in_new_tab) target="_blank" rel="noopener" @endif>{{ $item->label }}</a>
          @empty
            <a href="{{ url('/') }}">خانه</a>
            <a href="{{ url('/p/products') }}">محصولات</a>
            <a href="{{ url('/p/services') }}">خدمات</a>
            <a href="{{ url('/p/projects') }}">پروژه‌ها</a>
            <a href="{{ url('/blog') }}">بلاگ</a>
            <a href="{{ route('about') }}">درباره ما</a>
          @endforelse
        </nav>
      </div>

      <div class="footer-col">
        <h3>تماس با ما</h3>
        <ul class="footer-contact">
          @if (!empty($siteSettings['phone']))
            <li><span>تلفن</span><a href="tel:{{ preg_replace('/\s+/', '', $siteSettings['phone']) }}" dir="ltr">{{ $siteSettings['phone'] }}</a></li>
          @endif
          @if (!empty($siteSettings['mobile']))
            <li><span>موبایل</span><a href="tel:{{ preg_replace('/\s+/', '', $siteSettings['mobile']) }}" dir="ltr">{{ $siteSettings['mobile'] }}</a></li>
          @endif
          @if (!empty($siteSettings['email']))
            <li><span>ایمیل</span><a href="mailto:{{ $siteSettings['email'] }}" dir="ltr">{{ $siteSettings['email'] }}</a></li>
          @endif
          @if (!empty($siteSettings['address']))
            <li><span>آدرس</span><em>{{ $siteSettings['address'] }}</em></li>
          @endif
          @if (!empty($siteSettings['hours']))
            <li><span>ساعات کاری</span><em>{{ $siteSettings['hours'] }}</em></li>
          @endif
        </ul>
      </div>

      <div class="footer-col">
        <h3>شبکه‌های اجتماعی</h3>
        <div class="footer-social">
          @if (!empty($siteSettings['social_whatsapp']))
            <a href="{{ $siteSettings['social_whatsapp'] }}" target="_blank" rel="noopener">واتساپ</a>
          @endif
          @if (!empty($siteSettings['social_instagram']))
            <a href="{{ $siteSettings['social_instagram'] }}" target="_blank" rel="noopener">اینستاگرام</a>
          @endif
          @if (!empty($siteSettings['social_telegram']))
            <a href="{{ $siteSettings['social_telegram'] }}" target="_blank" rel="noopener">تلگرام</a>
          @endif
          @if (!empty($siteSettings['social_linkedin']))
            <a href="{{ $siteSettings['social_linkedin'] }}" target="_blank" rel="noopener">لینکدین</a>
          @endif
          @if (
            empty($siteSettings['social_whatsapp'])
            && empty($siteSettings['social_instagram'])
            && empty($siteSettings['social_telegram'])
            && empty($siteSettings['social_linkedin'])
          )
            <p class="footer-note">لینک شبکه‌ها را از پنل تنظیمات اضافه کنید.</p>
          @endif
        </div>
        <div class="footer-auth">
          @auth
            <a href="{{ route('account') }}">حساب من</a>
          @else
            <a href="{{ route('login') }}">ورود</a>
            <a href="{{ route('register') }}">ثبت‌نام</a>
          @endauth
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>{{ $siteSettings['footer_copyright'] ?? ('© '.date('Y').' '.$brand.' — تمامی حقوق محفوظ است.') }}</p>
        <p>{{ $siteSettings['footer_disclaimer'] ?? 'محتوای سایت جنبه معرفی محصول و خدمات دارد.' }}</p>
      </div>
    </div>
  </footer>

  <div class="chat-plugin" id="chatPlugin">
    <button class="chat-fab" id="chatFab" type="button" aria-expanded="false" aria-controls="chatDock">چت آنلاین</button>
    <section class="chat-dock" id="chatDock" hidden>
      <header class="chat-dock-head">
        <strong>چت هوشمند پرزین</strong>
        <button type="button" id="chatClose" aria-label="بستن">×</button>
      </header>
      <div class="chat-log" id="chatLog"></div>
      <form class="chat-form" id="chatForm">
        <span class="box-3d"><input class="chat-name input-3d" id="chatName" type="text" name="name" maxlength="80" placeholder="نام" autocomplete="name" /></span>
        <span class="box-3d"><textarea class="input-3d" id="chatInput" name="message" rows="2" required minlength="2" maxlength="1000" placeholder="پیام خود را بنویسید"></textarea></span>
        <button class="btn btn-primary" type="submit">ارسال</button>
      </form>
    </section>
  </div>

  <script>document.documentElement.classList.add('js');</script>
  <script src="{{ asset('js/parzin.js') }}?v=9" defer></script>
  @stack('scripts')
</body>
</html>
