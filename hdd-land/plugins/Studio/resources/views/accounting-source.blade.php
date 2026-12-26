@php
  $siteSlug = $siteSlug ?? '';
  $src = $siteSlug !== '' ? \App\Support\StudioSiteContent::editionForSite($siteSlug) : null;
  $groups = $siteSlug !== '' ? \App\Support\StudioSiteContent::groupedFeatures($siteSlug) : [];
  $pack = $siteSlug !== '' ? \App\Support\StudioSiteContent::featuresForSite($siteSlug) : null;
  $catalog = \App\Support\StudioSiteContent::catalog();
  $featureTotal = (int) ($pack['count'] ?? 0);
@endphp
@if($src)
<style>
  .src-badge{display:inline-block;margin-inline-start:.35rem;padding:.05rem .45rem;border-radius:999px;border:1px solid rgba(196,181,253,.45);color:#c4b5fd;font-size:.72rem;font-weight:600;white-space:nowrap}
  .src-search{width:100%;max-width:420px;margin:.4rem 0 1rem;padding:.65rem .8rem;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:#101628;color:#eef2ff;font:inherit}
  .src-feat{border:1px solid rgba(255,255,255,.08);border-radius:14px;background:#101628;margin:.55rem 0;padding:.2rem .85rem}
  .src-feat>summary{cursor:pointer;padding:.7rem 0;color:#eef2ff;font-weight:700}
  .src-feat h3{margin:.8rem 0 .35rem;font-size:.95rem;color:#c4b5fd}
  .src-feat li{margin:.35rem 0;color:#d5dcf5}
  .src-feat li p{margin:.15rem 0 0;color:#9aa3c7;font-size:.88rem}
  .src-strength{border:1px solid rgba(124,92,255,.35);background:rgba(124,92,255,.08)}
  .src-count{color:#9aa3c7;font-size:.88rem}
</style>

<section class="ag-sec" id="audience">
  <div class="ag-wrap">
    <p class="ag-kicker">مخاطب</p>
    <h2>مناسب چه کسانی است</h2>
    <ul class="ag-list">
      @foreach(($src['audience'] ?? []) as $row)
        <li>{{ $row }}</li>
      @endforeach
    </ul>
  </div>
</section>

<section class="ag-sec" id="highlights">
  <div class="ag-wrap">
    <p class="ag-kicker">ویژهٔ این نسخه</p>
    <h2>امکانات ویژه</h2>
    <div class="ag-cards ag-cards--dense">
      @foreach(($src['highlights'] ?? []) as $row)
        <article class="ag-card"><div><b>{{ $row['title'] ?? '' }}</b><p>{{ $row['text'] ?? '' }}</p></div></article>
      @endforeach
    </div>
  </div>
</section>

<section class="ag-sec" id="modules">
  <div class="ag-wrap">
    <p class="ag-kicker">بخش‌ها</p>
    <h2>همهٔ بخش‌های این نسخه</h2>
    @foreach(($src['modules'] ?? []) as $mod)
      <details class="src-feat">
        <summary>{{ $mod['title'] ?? '' }}</summary>
        @if(!empty($mod['lead']))<p class="ag-lead">{{ $mod['lead'] }}</p>@endif
        <ul class="ag-list">
          @foreach(($mod['items'] ?? []) as $item)
            <li>{{ $item }}</li>
          @endforeach
        </ul>
      </details>
    @endforeach
  </div>
</section>

<section class="ag-sec" id="all-features">
  <div class="ag-wrap">
    <p class="ag-kicker">فهرست کامل</p>
    <h2>همهٔ امکانات</h2>
    <p class="src-count">{{ $featureTotal }} امکان در این نسخه. برای دیدن شرح هر مورد، بخش را باز کنید یا جست‌وجو کنید.</p>
    <label class="src-count" for="src-q-{{ $siteSlug }}">جست‌وجو در امکانات</label>
    <input class="src-search" id="src-q-{{ $siteSlug }}" type="search" placeholder="نام امکان یا شرح را بنویسید" data-src-search="{{ $siteSlug }}">
    <div data-src-list="{{ $siteSlug }}">
      @foreach($groups as $group)
        <details class="src-feat" data-src-group>
          <summary>{{ $group['group'] }}</summary>
          @foreach($group['sections'] as $section)
            @if($section['section'] !== '')
              <h3>{{ $section['section'] }}</h3>
            @endif
            <ul>
              @foreach($section['items'] as $item)
                <li data-src-item>
                  <b>{{ $item['title'] ?? '' }}</b>
                  @if(($item['license'] ?? '') === 'separate')
                    <span class="src-badge">مجوز جداگانه</span>
                  @endif
                  @if(array_key_exists('web', $item) && $item['web'] === false && $siteSlug !== 'data-migration')
                    <span class="src-badge">فقط ویندوز</span>
                  @endif
                  @if(!empty($item['description']))
                    <p>{{ $item['description'] }}</p>
                  @endif
                </li>
              @endforeach
            </ul>
          @endforeach
        </details>
      @endforeach
    </div>
  </div>
</section>

@if(!empty($src['ai']))
<section class="ag-sec" id="source-ai">
  <div class="ag-wrap">
    <p class="ag-kicker">هوش مصنوعی</p>
    <h2>هوش مصنوعی این نسخه</h2>
    <p class="ag-lead ag-lead--wide">{{ $src['ai']['lead'] ?? '' }}</p>
    @if(!empty($src['ai']['special']))
      <ul class="ag-list">
        @foreach($src['ai']['special'] as $line)
          <li>{{ $line }}</li>
        @endforeach
      </ul>
    @endif
    @if(!empty($src['ai']['sampleQuestions']))
      <h3>نمونه پرسش</h3>
      <ul class="ag-list">
        @foreach($src['ai']['sampleQuestions'] as $line)
          <li>{{ $line }}</li>
        @endforeach
      </ul>
    @endif
    <div class="ag-cards ag-cards--dense">
      @foreach(($src['ai']['common'] ?? []) as $row)
        <article class="ag-card"><div><b>{{ $row['title'] ?? '' }}</b><p>{{ $row['text'] ?? '' }}</p></div></article>
      @endforeach
    </div>
    <ul class="ag-list" style="margin-top:1rem">
      @foreach(($catalog['aiRules'] ?? []) as $rule)
        <li>{{ $rule }}</li>
      @endforeach
    </ul>
  </div>
</section>
@endif

<section class="ag-sec" id="source-web">
  <div class="ag-wrap">
    <p class="ag-kicker">وب</p>
    <h2>نسخهٔ وب</h2>
    @if(!empty($src['web']['available']))
      <p class="ag-lead ag-lead--wide">{{ $src['web']['text'] ?? '' }}</p>
      @if(!empty($src['web']['notInWeb']))
        <h3>در وب نیست</h3>
        <ul class="ag-list">
          @foreach($src['web']['notInWeb'] as $line)
            <li>{{ $line }}</li>
          @endforeach
        </ul>
      @endif
      <p class="ag-note"><a href="{{ url('/computer-accounting/web') }}">حسابداری تحت وب</a> · <a href="{{ url('/computer-accounting/web-vs-desktop') }}">تفاوت وب و کامپیوتر</a></p>
    @else
      <p class="ag-lead ag-lead--wide">{{ $src['web']['text'] ?? 'نسخهٔ وب ندارد.' }}</p>
    @endif
  </div>
</section>

@if(($src['android']['status'] ?? 'none') !== 'none')
<section class="ag-sec" id="source-android">
  <div class="ag-wrap">
    <p class="ag-kicker">اندروید <span class="src-badge">نسخهٔ آزمایشی</span></p>
    <h2>برنامهٔ اندروید</h2>
    <ul class="ag-list">
      @foreach(($src['android']['items'] ?? []) as $line)
        <li>{{ $line }}</li>
      @endforeach
    </ul>
    <div class="ag-actions">
      <a class="ag-btn ag-btn--line" href="{{ url('/contact') }}">درخواست تست</a>
    </div>
  </div>
</section>
@endif

<section class="ag-sec" id="strengths">
  <div class="ag-wrap">
    <p class="ag-kicker">قدرت ما</p>
    <h2>قدرت ما در این نسخه</h2>
    <div class="ag-cards ag-cards--dense">
      @foreach(($src['strengths'] ?? []) as $row)
        <article class="ag-card src-strength"><div><b>{{ $row['title'] ?? '' }}</b><p>{{ $row['text'] ?? '' }}</p></div></article>
      @endforeach
    </div>
  </div>
</section>

@if(\App\Support\StudioSiteContent::asksBeforeBuying($siteSlug))
<section class="ag-sec" id="ask-before">
  <div class="ag-wrap">
    <h2>پیش از خرید هر نرم‌افزار بپرسید</h2>
    <div class="ag-table-wrap">
      <table class="ag-cmp ag-cmp--two">
        <thead><tr><th>پرسش</th><th>پاسخ حسابداری HDD Land</th></tr></thead>
        <tbody>
          @foreach(($catalog['askBeforeBuying'] ?? []) as $row)
            <tr><th>{{ $row['question'] ?? '' }}</th><td>{{ $row['answer'] ?? '' }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>
@endif

@if(!empty($src['notIncluded']))
<section class="ag-sec" id="not-included">
  <div class="ag-wrap">
    <h2>این نسخه چه چیزی ندارد</h2>
    <ul class="ag-list">
      @foreach($src['notIncluded'] as $line)
        <li>{{ $line }}</li>
      @endforeach
    </ul>
    <p class="ag-note">
      <a href="{{ url('/computer-accounting/compare') }}">تفاوت نسخه‌ها</a>
      · <a href="{{ url('/computer-accounting/web') }}">نسخهٔ وب</a>
      · <a href="{{ url('/computer-accounting/network') }}">شبکه و کلاینت</a>
      · <a href="{{ url('/contact') }}">تماس</a>
    </p>
  </div>
</section>
@endif

<script>
(function(){
  var input = document.querySelector('[data-src-search="{{ $siteSlug }}"]');
  var root = document.querySelector('[data-src-list="{{ $siteSlug }}"]');
  if (!input || !root) return;
  input.addEventListener('input', function(){
    var q = (input.value || '').trim();
    root.querySelectorAll('[data-src-group]').forEach(function(group){
      var any = false;
      group.querySelectorAll('[data-src-item]').forEach(function(item){
        var show = q === '' || (item.textContent || '').indexOf(q) !== -1;
        item.hidden = !show;
        if (show) any = true;
      });
      group.hidden = q !== '' && !any;
      if (q !== '' && any) group.open = true;
    });
  });
})();
</script>
@endif
