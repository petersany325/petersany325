@php
  $guide = $guide ?? 'web';
  $catalog = \App\Support\StudioSiteContent::catalog();
  $editions = \App\Support\StudioSiteContent::editions();
@endphp
<section class="ag-page">
  <div class="ag-wrap">
    <p class="ag-crumb">
      <a href="{{ url('/computer-accounting') }}">حسابداری کامپیوتر</a>
      <span>/</span>
      <span>{{ $guideTitle ?? '' }}</span>
    </p>
    <p class="ag-kicker">حسابداری HDD Land</p>
    <h1>{{ $guideTitle ?? '' }}</h1>
    <p class="ag-lead ag-lead--wide">{{ $guideLead ?? '' }}</p>
    <div class="ag-actions">
      <a class="ag-btn ag-btn--on" href="{{ url('/contact') }}">درخواست تست رایگان ۱۵ روزه<i>←</i></a>
      <a class="ag-btn ag-btn--line" href="tel:01144447220">تماس</a>
    </div>
  </div>
</section>

@if($guide === 'web')
<section class="ag-sec">
  <div class="ag-wrap">
    <div class="ag-cards ag-cards--dense">
      @foreach(($catalog['web']['points'] ?? []) as $row)
        <article class="ag-card"><div><b>{{ $row['title'] ?? '' }}</b><p>{{ $row['text'] ?? '' }}</p></div></article>
      @endforeach
    </div>
    <h2>نیازمندی‌ها</h2>
    <ul class="ag-list">
      @foreach(($catalog['web']['requirements'] ?? []) as $line)
        <li>{{ $line }}</li>
      @endforeach
    </ul>
    <h2>نسخهٔ وب هر برنامه</h2>
    <div class="ag-cards ag-cards--dense">
      @foreach($editions as $row)
        <article class="ag-card">
          <div>
            <b><a href="{{ url($row['url']) }}">{{ $row['title'] }}</a></b>
            <p>{{ !empty($row['web']['available']) ? ($row['web']['text'] ?? '') : ($row['web']['text'] ?? 'نسخهٔ وب ندارد.') }}</p>
          </div>
        </article>
      @endforeach
    </div>
    <p class="ag-note">قبض آنلاین تعمیرگاه و کارتابل مشتری جداست و در <a href="{{ url('/accounting') }}">حسابداری وب تعمیرگاه</a> می‌ماند.</p>
  </div>
</section>
@endif

@if($guide === 'network')
<section class="ag-sec">
  <div class="ag-wrap">
    <div class="ag-cards ag-cards--dense">
      @foreach(($catalog['network']['points'] ?? []) as $row)
        <article class="ag-card"><div><b>{{ $row['title'] ?? '' }}</b><p>{{ $row['text'] ?? '' }}</p></div></article>
      @endforeach
    </div>
    <h2>کلاینت ویندوزی یا وب شبکه؟</h2>
    <div class="ag-table-wrap">
      <table class="ag-cmp ag-cmp--two">
        <thead><tr><th>موضوع</th><th>کلاینت ویندوزی</th><th>وب داخل شبکه</th></tr></thead>
        <tbody>
          @foreach(($catalog['network']['table'] ?? []) as $row)
            <tr>
              <th>{{ $row['topic'] ?? '' }}</th>
              <td>{{ $row['client'] ?? '' }}</td>
              <td>{{ $row['networkWeb'] ?? '' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>
@endif

@if($guide === 'compare')
<section class="ag-sec">
  <div class="ag-wrap">
    <div class="ag-table-wrap">
      <table class="ag-cmp">
        <thead>
          <tr>
            <th>امکان</th>
            @foreach($editions as $row)
              <th>{{ $row['title'] }}</th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @foreach(($catalog['matrix']['rows'] ?? []) as $row)
            <tr>
              <th>{{ $row['title'] ?? '' }}</th>
              @foreach(($row['values'] ?? []) as $on)
                <td>{{ $on ? 'دارد' : 'ندارد' }}</td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if(!empty($catalog['matrix']['note']))
      <p class="ag-note">{{ $catalog['matrix']['note'] }}</p>
    @endif
    <h2>مجوز جداگانه</h2>
    <ul class="ag-list">
      @foreach(($catalog['separateLicense'] ?? []) as $line)
        <li>{{ $line }}</li>
      @endforeach
    </ul>
  </div>
</section>
@endif

@if($guide === 'web-vs-desktop')
<section class="ag-sec">
  <div class="ag-wrap">
    <div class="ag-table-wrap">
      <table class="ag-cmp ag-cmp--two">
        <thead><tr><th>موضوع</th><th>برنامهٔ ویندوزی</th><th>نسخهٔ وب</th></tr></thead>
        <tbody>
          @foreach(($catalog['webVsDesktop'] ?? []) as $row)
            <tr>
              <th>{{ $row['topic'] ?? '' }}</th>
              <td>{{ $row['desktop'] ?? '' }}</td>
              <td>{{ $row['web'] ?? '' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>
@endif

@if($guide === 'android')
<section class="ag-sec">
  <div class="ag-wrap">
    <p class="ag-note"><span class="src-badge">نسخهٔ آزمایشی</span> {{ $catalog['android']['status'] ?? '' }}</p>
    <ul class="ag-list">
      @foreach(($catalog['android']['points'] ?? []) as $row)
        <li><b>{{ $row['title'] ?? '' }}:</b> {{ $row['text'] ?? '' }}</li>
      @endforeach
    </ul>
    <h2>نیازمندی‌ها</h2>
    <ul class="ag-list">
      @foreach(($catalog['android']['requirements'] ?? []) as $line)
        <li>{{ $line }}</li>
      @endforeach
    </ul>
    <h2>امکانات گوشی در هر نسخه</h2>
    <div class="ag-cards ag-cards--dense">
      @foreach($editions as $row)
        <article class="ag-card">
          <div>
            <b>{{ $row['title'] }}</b>
            @if(($row['android']['status'] ?? 'none') === 'none')
              <p>فعلاً ندارد</p>
            @else
              <ul class="ag-list">
                @foreach(($row['android']['items'] ?? []) as $line)
                  <li>{{ $line }}</li>
                @endforeach
              </ul>
            @endif
          </div>
        </article>
      @endforeach
    </div>
    <div class="ag-actions">
      <a class="ag-btn ag-btn--on" href="{{ url('/contact') }}">درخواست تست</a>
    </div>
  </div>
</section>
@endif

@if($guide === 'faq')
<section class="ag-sec">
  <div class="ag-wrap">
    <ul class="ag-steps" style="grid-template-columns:1fr">
      @foreach(($catalog['faq'] ?? []) as $row)
        <li><b>{{ $row['question'] ?? '' }}</b><p>{{ $row['answer'] ?? '' }}</p></li>
      @endforeach
    </ul>
    <h2>پیش از خرید هر نرم‌افزار بپرسید</h2>
    <div class="ag-table-wrap">
      <table class="ag-cmp ag-cmp--two">
        <thead><tr><th>پرسش</th><th>پاسخ</th></tr></thead>
        <tbody>
          @foreach(($catalog['askBeforeBuying'] ?? []) as $row)
            <tr><th>{{ $row['question'] ?? '' }}</th><td>{{ $row['answer'] ?? '' }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>
@php
  $faqLd = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
  foreach (($catalog['faq'] ?? []) as $row) {
      $faqLd['mainEntity'][] = [
          '@type' => 'Question',
          'name' => $row['question'] ?? '',
          'acceptedAnswer' => ['@type' => 'Answer', 'text' => $row['answer'] ?? ''],
      ];
  }
@endphp
<script type="application/ld+json">{!! json_encode($faqLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endif

<section class="ag-sec ag-sec--last">
  <div class="ag-wrap">
    <div class="ag-actions">
      <a class="ag-btn ag-btn--on" href="{{ url('/contact') }}">تماس<i>←</i></a>
      <a class="ag-btn ag-btn--line" href="{{ url('/computer-accounting') }}">همهٔ حسابداری‌ها</a>
    </div>
  </div>
</section>
