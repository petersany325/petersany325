@extends('layouts.site')
@section('title', $page->title.' | پرزین')
@section('description', $page->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($page->body), 140))

@section('content')
<section class="section builder-page">
  <div class="container builder-wrap">
    <p class="eyebrow">صفحه‌ساز پرزین</p>
    <h1>{{ $page->title }}</h1>
    @if ($page->excerpt)
      <p class="builder-lead">{{ $page->excerpt }}</p>
    @endif

    <div class="builder-blocks">
      @forelse ($page->blocksList() as $block)
        @php
          $type = \App\Support\PageBlocks::type($block);
          $data = \App\Support\PageBlocks::data($block);
        @endphp
        @switch($type)
          @case('heading')
            <h2 class="builder-heading">{{ $data['text'] ?? '' }}</h2>
            @break
          @case('image')
            <figure class="builder-figure">
              <img src="{{ str_starts_with((string) ($data['src'] ?? ''), 'http') ? $data['src'] : asset(ltrim((string) ($data['src'] ?? ''), '/')) }}" alt="{{ $data['alt'] ?? '' }}" loading="lazy" />
              @if (!empty($data['alt']))
                <figcaption>{{ $data['alt'] }}</figcaption>
              @endif
            </figure>
            @break
          @case('video')
            <figure class="builder-figure builder-video">
              @php
                $src = (string) ($data['src'] ?? '');
                $youtube = \App\Support\PageBlocks::youtubeEmbedUrl($src);
              @endphp
              @if ($youtube)
                <iframe src="{{ $youtube }}" title="{{ $data['caption'] ?? 'ویدیو' }}" loading="lazy" allowfullscreen></iframe>
              @elseif (\App\Support\PageBlocks::isDirectVideo($src))
                <video src="{{ str_starts_with($src, 'http') ? $src : asset(ltrim($src, '/')) }}" controls preload="metadata"></video>
              @else
                <img src="{{ str_starts_with($src, 'http') ? $src : asset(ltrim($src, '/')) }}" alt="{{ $data['caption'] ?? '' }}" loading="lazy" />
              @endif
              @if (!empty($data['caption']))
                <figcaption>{{ $data['caption'] }}</figcaption>
              @endif
            </figure>
            @break
          @case('contact')
            <aside class="builder-contact">
              <h2>تماس با ما</h2>
              @if (!empty($data['phone']))
                <p><span>تلفن</span> <a href="tel:{{ preg_replace('/\s+/', '', $data['phone']) }}" dir="ltr">{{ $data['phone'] }}</a></p>
              @endif
              @if (!empty($data['email']))
                <p><span>ایمیل</span> <a href="mailto:{{ $data['email'] }}" dir="ltr">{{ $data['email'] }}</a></p>
              @endif
              @if (!empty($data['address']))
                <p><span>آدرس</span> {{ $data['address'] }}</p>
              @endif
              @if (!empty($data['hours']))
                <p><span>ساعات کاری</span> {{ $data['hours'] }}</p>
              @endif
              @if (!empty($data['note']))
                <p>{{ $data['note'] }}</p>
              @endif
            </aside>
            @break
          @default
            <p>{{ $data['text'] ?? '' }}</p>
        @endswitch
      @empty
        <div class="prose">{!! nl2br(e($page->body)) !!}</div>
      @endforelse
    </div>
  </div>
</section>
@endsection
