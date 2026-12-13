@extends('layouts.site')
@section('title', 'بلاگ | '.($siteSettings['site_name'] ?? 'پرزین'))
@section('content')
<section class="section quote-page">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow">بلاگ</p>
      <h2>نکات فنی و خبرها</h2>
      <p>راهنمای انتخاب پروفیل، شیشه و اجرای سیستم‌های آلومینیومی پرزین.</p>
    </div>
    <div class="grid-3">
      @forelse ($posts as $post)
        <article class="plain-block">
          <h3><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h3>
          <p>{{ $post->excerpt }}</p>
        </article>
      @empty
        <p>هنوز مقاله‌ای منتشر نشده است.</p>
      @endforelse
    </div>
    <div style="margin-top:1.5rem">{{ $posts->links() }}</div>
  </div>
</section>
@endsection
