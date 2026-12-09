@php
  $agents = $agents ?? [];
  $provinces = $provinces ?? [];
  $applyEnabled = $applyEnabled ?? true;
  $applyNote = $applyNote ?? '';
  $filterProvince = trim((string) request('province', ''));
  $q = trim((string) request('q', ''));
  $filtered = [];
  foreach ($agents as $row) {
      if ($filterProvince !== '' && ($row['province'] ?? '') !== $filterProvince) {
          continue;
      }
      if ($q !== '') {
          $hay = mb_strtolower(($row['name'] ?? '').' '.($row['city'] ?? '').' '.($row['province'] ?? ''));
          if (! str_contains($hay, mb_strtolower($q))) {
              continue;
          }
      }
      $filtered[] = $row;
  }
  usort($filtered, fn ($a, $b) => ((int) ($a['sort'] ?? 0)) <=> ((int) ($b['sort'] ?? 0)) ?: strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')));
@endphp
<link rel="stylesheet" href="{{ asset('css/studio-agency.css') }}?v=69">
<link rel="stylesheet" href="{{ asset('css/studio-agents.css') }}?v=1">
<section class="ag-agents" aria-label="نمایندگان">
  <div class="ag-wrap">
    <div class="ag-agents__hero">
      <div>
        <p class="ag-kicker">شبکه فروش و پشتیبانی استانی</p>
        <h1>نمایندگان HDD Land</h1>
        <p class="ag-lead">نماینده نزدیک خود را پیدا کنید؛ فروش، نصب لایسنس و پشتیبانی محلی با شماره تماس و واتساپ مستقیم.</p>
      </div>
      <aside class="ag-agents__cta" aria-label="درخواست نمایندگی">
        <div>
          <strong>نماینده رسمی فراز نت آمل</strong>
          <p>{{ $applyNote !== '' ? $applyNote : 'برای اخذ نمایندگی یا پیدا کردن نماینده شهر خود، از لیست و فرم همین صفحه استفاده کنید.' }}</p>
        </div>
        <div class="row">
          <a class="ag-btn ag-btn--on" href="#agentsList">مشاهده لیست<i>←</i></a>
          @if($applyEnabled)
            <a class="ag-btn ag-btn--line" href="#agentsApply">درخواست نمایندگی<i>←</i></a>
          @endif
        </div>
      </aside>
    </div>

    <form class="ag-agents__tools" method="get" action="{{ url('/agents') }}" role="search" aria-label="فیلتر نمایندگان">
      <label>استان
        <select name="province">
          <option value="">همه استان‌ها</option>
          @foreach($provinces as $p)
            <option value="{{ $p }}" @selected($filterProvince === $p)>{{ $p }}</option>
          @endforeach
        </select>
      </label>
      <label>جستجو
        <input type="search" name="q" value="{{ $q }}" placeholder="نام نماینده یا شهر" autocomplete="off">
      </label>
      <label aria-hidden="true">&nbsp;
        <button class="ag-btn ag-btn--on" type="submit" style="width:100%;justify-content:center">اعمال فیلتر</button>
      </label>
    </form>

    <div class="ag-agents__list" id="agentsList">
      @forelse($filtered as $row)
        @php
          $phoneRaw = (string) ($row['phone'] ?? '');
          $waRaw = (string) (($row['whatsapp'] ?? '') !== '' ? $row['whatsapp'] : $row['phone'] ?? '');
          $phone = class_exists(\App\Support\StudioAgents::class) ? \App\Support\StudioAgents::linkDigits($phoneRaw, false) : preg_replace('/\D+/', '', $phoneRaw);
          $wa = class_exists(\App\Support\StudioAgents::class) ? \App\Support\StudioAgents::linkDigits($waRaw, true) : preg_replace('/\D+/', '', $waRaw);
          $initial = mb_substr((string) ($row['name'] ?? 'ن'), 0, 1);
        @endphp
        <article class="ag-agents__card">
          <div class="ag-agents__av" aria-hidden="true">{{ $initial }}</div>
          <div>
            <h2>{{ $row['name'] }}</h2>
            <p class="ag-agents__meta">
              {{ trim(($row['province'] ?? '').' · '.($row['city'] ?? ''), ' ·') }}
              @if($phoneRaw !== '')
                · <span dir="ltr">{{ $phoneRaw }}</span>
              @endif
            </p>
            @if(!empty($row['scopes']))
              <div class="ag-agents__tags">
                @foreach($row['scopes'] as $tag)
                  <span class="ag-agents__tag">{{ $tag }}</span>
                @endforeach
              </div>
            @endif
          </div>
          <div class="ag-agents__acts">
            @if($phone !== '')
              <a class="ag-btn ag-btn--on" href="tel:{{ $phone }}">تماس</a>
            @endif
            @if($wa !== '')
              <a class="ag-btn ag-btn--line" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">واتساپ</a>
            @endif
          </div>
        </article>
      @empty
        <div class="ag-agents__empty">نماینده‌ای با این فیلتر پیدا نشد. استان را عوض کنید یا با دفتر مرکزی تماس بگیرید.</div>
      @endforelse
    </div>

    @if($applyEnabled)
      <div class="ag-agents__apply" id="agentsApply">
        <h2>درخواست نمایندگی</h2>
        <p>{{ $applyNote }}</p>
        @if(session('agents_ok'))
          <p class="ag-lead" style="color:#2ecc8f;margin-bottom:.8rem">{{ session('agents_ok') }}</p>
        @endif
        @if(session('error'))
          <p class="ag-lead" style="color:#ff5d6c;margin-bottom:.8rem">{{ session('error') }}</p>
        @endif
        <form class="ag-agents__form" method="post" action="{{ url('/agents/apply') }}">
          @csrf
          <input type="text" name="ag_hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;opacity:0">
          <label>نام و نام خانوادگی
            <input name="name" required maxlength="120" value="{{ old('name') }}">
          </label>
          <label>موبایل
            <input name="phone" required maxlength="40" dir="ltr" inputmode="tel" value="{{ old('phone') }}">
          </label>
          <label>استان
            <input name="province" maxlength="60" value="{{ old('province') }}">
          </label>
          <label>شهر
            <input name="city" maxlength="60" value="{{ old('city') }}">
          </label>
          <label class="full">توضیح کوتاه
            <textarea name="note" rows="3" maxlength="500">{{ old('note') }}</textarea>
          </label>
          <div class="actions">
            <button class="ag-btn ag-btn--on" type="submit">ارسال درخواست<i>←</i></button>
            <a class="ag-btn ag-btn--line" href="{{ url('/contact') }}">تماس با فروش</a>
          </div>
        </form>
      </div>
    @endif
  </div>
</section>
