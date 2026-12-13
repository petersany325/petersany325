@extends('layouts.site')

@section('title', ($settings['site_name'] ?? 'پرزین').' | PARZIN Aluminium Systems')
@section('description', $settings['hero_lead'] ?? 'سیستم‌های آلومینیومی دقیق برای درب، پنجره و نما')

@section('content')
<section class="hero">
  <div class="hero-media" aria-hidden="true">
    <img class="hero-img" src="{{ asset('assets/img/hero-1280.webp') }}"
      srcset="{{ asset('assets/img/hero-480.webp') }} 480w, {{ asset('assets/img/hero-768.webp') }} 768w, {{ asset('assets/img/hero-1280.webp') }} 1280w, {{ asset('assets/img/hero-1920.webp') }} 1920w"
      sizes="100vw" width="1920" height="1080" alt="" fetchpriority="high" decoding="async" />
    <div class="hero-shade"></div>
  </div>
  <div class="hero-content">
    <p class="hero-kicker">{{ $settings['site_name'] ?? 'گروه تولیدی و بازرگانی پرزین' }}</p>
    <h1 class="hero-brand">
      <span class="hero-brand-fa">پرزین</span>
      <span class="hero-brand-en">{{ $settings['site_tagline'] ?? 'PARZIN Aluminium Systems' }}</span>
    </h1>
    <p class="hero-lead">{{ $settings['hero_lead'] ?? 'سیستم‌های آلومینیومی دقیق برای درب، پنجره و نما — از تولید تا اجرا.' }}</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="{{ route('quote') }}">سفارش و استعلام</a>
      <a class="btn btn-ghost" href="#products">مشاهده محصولات</a>
    </div>
  </div>
</section>

<section class="section products" id="products">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow">محصولات</p>
      <h2>سیستم‌های آلومینیومی پرزین</h2>
      <p>پروفیل، شیشه و یراق برای ساختمان مسکونی، اداری و پروژه‌های تجاری.</p>
    </div>
    <ul class="product-list">
      @forelse ($services as $i => $service)
        <li class="product-item reveal">
          <span class="product-num">{{ str_pad((string)($i+1), 2, '0', STR_PAD_LEFT) }}</span>
          <div class="product-body">
            <h3>{{ $service->title }}</h3>
            <p>{{ $service->summary ?? $service->description }}</p>
          </div>
        </li>
      @empty
        <li class="product-item reveal"><span class="product-num">۰۱</span><div class="product-body"><h3>پنجره آلومینیومی</h3><p>ترمال‌بریک و معمولی.</p></div></li>
        <li class="product-item reveal"><span class="product-num">۰۲</span><div class="product-body"><h3>درب آلومینیومی</h3><p>ورودی، لابی و داخلی.</p></div></li>
        <li class="product-item reveal"><span class="product-num">۰۳</span><div class="product-body"><h3>کرتین‌وال و نما</h3><p>نمای شیشه‌ای پیوسته.</p></div></li>
        <li class="product-item reveal"><span class="product-num">۰۴</span><div class="product-body"><h3>شیشه ساختمانی</h3><p>سکوریت، لمینت، دوجداره.</p></div></li>
      @endforelse
    </ul>
  </div>
</section>

<section class="section services" id="services">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow">خدمات</p>
      <h2>از طراحی تا نصب</h2>
      <p>خدمات مهندسی، ساخت و اجرای سیستم‌های آلومینیومی پرزین.</p>
    </div>
    <ol class="process-steps">
      <li class="reveal"><span class="step-num">۰۱</span><h3>مشاوره و اندازه‌گیری</h3><p>بررسی نقشه، ابعاد و نیاز عایق‌بندی.</p></li>
      <li class="reveal"><span class="step-num">۰۲</span><h3>تولید و آماده‌سازی</h3><p>برش، مونتاژ و کنترل کیفیت.</p></li>
      <li class="reveal"><span class="step-num">۰۳</span><h3>نصب و تحویل</h3><p>نصب در محل و تحویل نهایی.</p></li>
    </ol>
  </div>
</section>

<section class="section projects" id="projects">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow">پروژه‌ها / گالری</p>
      <h2>نمونه‌کارها</h2>
    </div>
    <div class="project-strip">
      @php
        $gallery = $galleryItems ?? collect();
      @endphp
      @forelse ($gallery as $item)
        <article class="project reveal">
          <div class="project-frame">
            @if ($item->type === 'video')
              <video src="{{ $item->path }}" poster="{{ $item->poster }}" controls preload="metadata" style="width:100%;height:100%;object-fit:cover"></video>
            @else
              <img src="{{ str_starts_with($item->path, 'http') ? $item->path : asset($item->path) }}" alt="{{ $item->title }}" loading="lazy" decoding="async" />
            @endif
          </div>
          <h3>{{ $item->title }}</h3>
        </article>
      @empty
        <article class="project reveal"><div class="project-frame"><img src="{{ asset('assets/img/project-curtain-800.webp') }}" alt="" loading="lazy" /></div><h3>نما و کرتین‌وال</h3></article>
        <article class="project reveal"><div class="project-frame"><img src="{{ asset('assets/img/project-window-800.webp') }}" alt="" loading="lazy" /></div><h3>پنجره ترمال‌بریک</h3></article>
        <article class="project reveal"><div class="project-frame"><img src="{{ asset('assets/img/project-door-800.webp') }}" alt="" loading="lazy" /></div><h3>درب ورودی و لابی</h3></article>
      @endforelse
    </div>
  </div>
</section>

<section class="section blog" id="blog-home">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow">بلاگ</p>
      <h2>نکات فنی و خبرها</h2>
    </div>
    <div class="blog-strip">
      @forelse (($posts ?? collect()) as $post)
        <article class="blog-card reveal">
          <h3><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h3>
          <p>{{ \Illuminate\Support\Str::limit(strip_tags($post->excerpt ?? $post->body), 120) }}</p>
        </article>
      @empty
        <article class="blog-card reveal"><h3>تفاوت پنجره ترمال‌بریک و معمولی</h3><p>راهنمای انتخاب عایق حرارتی.</p></article>
        <article class="blog-card reveal"><h3>نکات آب‌بندی کرتین‌وال</h3><p>جزئیات اجرایی نمای شیشه‌ای.</p></article>
        <article class="blog-card reveal"><h3>انتخاب شیشه دوجداره</h3><p>نور، صدا و مصرف انرژی.</p></article>
      @endforelse
    </div>
    <p class="reveal" style="margin-top:1.5rem"><a class="btn btn-primary" href="{{ route('blog.index') }}">مشاهده بلاگ</a></p>
  </div>
</section>

<section class="section about" id="about">
  <div class="container about-grid">
    <div class="about-visual reveal">
      <img src="{{ asset('assets/img/about-1200.webp') }}" alt="تولیدی پرزین" loading="lazy" decoding="async" />
    </div>
    <div class="about-copy reveal">
      <p class="eyebrow">درباره ما</p>
      <h2>{{ $settings['about_title'] ?? 'گروه تولیدی و بازرگانی پرزین' }}</h2>
      <p>{{ $settings['about_text'] ?? 'پرزین روی سیستم‌های آلومینیومی متمرکز است؛ از انتخاب پروفیل تا شیشه، یراق و اجرای نما.' }}</p>
      <a class="btn btn-primary" href="{{ route('about') }}">درباره ما و تماس</a>
    </div>
  </div>
</section>
@endsection
