@extends('studio::layout')
@section('title', ($title ?? 'کارتابل نماینده').' | فراز نت آمل')
@section('content')
@php
  $tab = $tab ?? 'home';
  $menu = $menu ?? [];
  $path = '/'.ltrim(request()->path(), '/');
@endphp
<section class="ag-page sd">
  <div class="ag-wrap">
    <p class="ag-kicker">کارتابل نمایندگان شهرستان</p>
    <h1>{{ $title ?? 'میز کار' }}</h1>
    <p class="ag-lead">قیمت را مدیر می‌گذارد. درصد پیش‌فرض مال همان نرم‌افزار است. اگر برای شخص درصد جدا باشد، سهم از درصد شخص حساب می‌شود و روی فاکتور قفل می‌ماند.</p>
    <div class="sd-rule">سهم = قیمت فروش × درصد ÷ ۱۰۰. قیمت خالی یعنی سهم صفر تا وقتی قیمت ثبت شود.</div>
    @if(auth()->user() && method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin())
      <p><a class="ag-btn ag-btn--on" href="{{ url('/admin') }}">پنل مدیریت کامل</a></p>
    @endif
    @if(session('success'))<div class="ag-note">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="ag-note ag-note--err">{{ session('error') }}</div>@endif
    <p class="sd-bal">سهم ثبت‌شده در حساب شما: <b>{{ number_format((int)($balance ?? 0)) }} تومان</b></p>

    <nav class="sd-nav" aria-label="منوی کارتابل دسکتاپ">
      @foreach($menu as $item)
        @php $on = rtrim($path, '/') === rtrim((string) $item['url'], '/'); @endphp
        <a class="{{ $on ? 'is-on' : '' }}" href="{{ url($item['url']) }}">{{ $item['label'] }}</a>
      @endforeach
    </nav>

    @if($tab === 'home')
      <div class="ag-cards ag-cards--dense">
        <a class="ag-card" href="{{ url('/staff/desk/buy') }}"><div><b>خرید</b><p>نرم‌افزار حسابداری و بقیه نسخه‌ها را ببینید.</p></div></a>
        <a class="ag-card" href="{{ url('/staff/desk/sell') }}"><div><b>فروش</b><p>فروش بزنید؛ فاکتور و سهم ثبت می‌شود.</p></div></a>
        <a class="ag-card" href="{{ url('/staff/desk/tickets') }}"><div><b>تیکت‌ها</b><p>تیکت باز است و به پیامک وصل است.</p></div></a>
        <a class="ag-card" href="{{ url('/staff/desk/users') }}"><div><b>جستجوی کاربر</b><p>نام، موبایل یا ایمیل؛ پروفایل و تیکت‌ها.</p></div></a>
        <a class="ag-card" href="{{ url('/staff/desk/prices') }}"><div><b>قیمت‌های فروش</b><p>قیمت و درصد سهم هر نرم‌افزار.</p></div></a>
      </div>
    @endif

    @if($tab === 'users')
      <form class="ag-auth-form" method="get" action="{{ url('/staff/desk/users') }}" style="margin-bottom:1rem">
        <label>جستجو با نام، موبایل یا ایمیل
          <input type="search" name="q" value="{{ $userQuery ?? '' }}" required minlength="2" maxlength="80" placeholder="مثلاً علی احمدی یا ۰۹۱…">
        </label>
        <button class="ag-btn ag-btn--on" type="submit">جستجو</button>
      </form>
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>نام</th><th>موبایل</th><th>ایمیل</th><th>پروفایل</th></tr></thead>
          <tbody>
            @forelse(($userHits ?? []) as $hit)
              <tr>
                <td>{{ $hit['name'] ?: '—' }}</td>
                <td dir="ltr">{{ $hit['phone'] ?: '—' }}</td>
                <td dir="ltr">{{ $hit['email'] ?: '—' }}</td>
                <td><a href="{{ url('/staff/desk/users/'.(int)$hit['id']) }}">باز کردن</a></td>
              </tr>
            @empty
              <tr><td colspan="4">{{ ($userQuery ?? '') !== '' ? 'نتیجه‌ای پیدا نشد.' : 'حداقل دو حرف بنویسید و جستجو کنید.' }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if($tab === 'user' && !empty($profile))
      <p class="ag-lead">تنظیمات کاربری و همه تیکت‌های این مشتری.</p>
      <div class="sd-table-wrap">
        <table class="sd-table">
          <tbody>
            <tr><th>نام</th><td>{{ $profile['name'] ?: '—' }}</td></tr>
            <tr><th>موبایل</th><td dir="ltr">{{ $profile['phone'] ?: '—' }}</td></tr>
            <tr><th>ایمیل</th><td dir="ltr">{{ $profile['email'] ?: '—' }}</td></tr>
            <tr><th>شهر</th><td>{{ $profile['city'] ?: '—' }}</td></tr>
            <tr><th>آدرس</th><td>{{ $profile['address'] ?: '—' }}</td></tr>
            <tr><th>تاریخ ثبت</th><td>{{ $profile['created_at'] ?: '—' }}</td></tr>
          </tbody>
        </table>
      </div>
      <h2>تیکت‌های این کاربر</h2>
      @include('studio::ticket-list', ['tickets' => $profileTickets ?? [], 'base' => '/staff/desk/tickets', 'showOwner' => false])
      <h2>خریدها</h2>
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>شناسه</th><th>محصول</th><th>وضعیت</th><th>مبلغ</th></tr></thead>
          <tbody>
            @forelse(($profilePurchases ?? []) as $row)
              <tr>
                <td>{{ $row['id'] ?? '' }}</td>
                <td>{{ $row['title'] ?? '' }}</td>
                <td>{{ $row['status'] ?? '' }}</td>
                <td>{{ number_format((int)($row['amount'] ?? 0)) }}</td>
              </tr>
            @empty
              <tr><td colspan="4">خریدی ثبت نشده.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <h2>لایسنس‌ها</h2>
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>شناسه</th><th>وضعیت</th><th>فایل</th></tr></thead>
          <tbody>
            @forelse(($profileLicenses ?? []) as $row)
              <tr>
                <td>{{ $row['id'] ?? '' }}</td>
                <td>{{ $row['status'] ?? '' }}</td>
                <td>{{ !empty($row['install_file']) ? 'نصب آماده' : (!empty($row['request_file']) ? 'درخواست رسیده' : '—') }}</td>
              </tr>
            @empty
              <tr><td colspan="3">درخواست لایسنسی نیست.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <p><a class="ag-btn ag-btn--line" href="{{ url('/staff/desk/users') }}">بازگشت به جستجو</a></p>
    @endif

    @if(in_array($tab, ['buy','sell','prices'], true))
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>نرم‌افزار</th><th>قیمت</th><th>درصد سهم</th><th>لینک</th></tr></thead>
          <tbody>
            @foreach(($offers ?? []) as $row)
              <tr>
                <td>{{ $row['title'] }}</td>
                <td>{{ $row['price_label'] }}</td>
                <td>
                  {{ rtrim(rtrim(number_format((float)($row['quote']['rate'] ?? $row['commission']), 1, '.', ''), '0'), '.') }}٪
                  <small>{{ ($row['quote']['source'] ?? '') === 'person' ? 'شخص' : 'نرم‌افزار' }}</small>
                </td>
                <td>
                  <a href="{{ url($row['url']) }}">معرفی</a>
                  @if($tab === 'sell')
                    · <a href="{{ url($row['sell_url']) }}">فروش</a>
                  @elseif($tab === 'buy')
                    · <a href="{{ url($row['sell_url']) }}">خرید / پرداخت</a>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @if($tab === 'sell')
        <form class="ag-auth-form" method="post" action="{{ url('/staff/desk/sell') }}" style="margin-top:1rem">
          @csrf
          <label>نرم‌افزار
            <select name="sku" id="sdSku" required>
              @foreach(($offers ?? []) as $row)
                <option value="{{ $row['sku'] }}" @selected(($selected ?? '') === $row['sku']) data-price="{{ (int)($row['quote']['price'] ?? 0) }}" data-rate="{{ (float)($row['quote']['rate'] ?? 0) }}" data-share="{{ (int)($row['quote']['share'] ?? 0) }}" data-source="{{ $row['quote']['source'] ?? 'software' }}">{{ $row['title'] }}</option>
              @endforeach
            </select>
          </label>
          <label>نام خریدار
            <input name="buyer" required maxlength="120">
          </label>
          <label>درگاه
            <select name="gateway">
              <option value="zarinpal">زرین‌پال</option>
              <option value="melli">بانک ملی</option>
            </select>
          </label>
          <button class="ag-btn ag-btn--on" type="submit">ثبت فروش و فاکتور</button>
        </form>
        <p class="sd-calc" id="sdCalc"></p>
      @endif
      @if($tab === 'prices' && !empty($isAdmin))
        <form class="ag-auth-form" method="post" action="{{ url('/staff/desk/prices') }}" style="margin-top:1rem">
          @csrf
          <label>نرم‌افزار
            <select name="sku" required>
              @foreach(($offers ?? []) as $row)
                <option value="{{ $row['sku'] }}">{{ $row['title'] }}</option>
              @endforeach
            </select>
          </label>
          <label>قیمت فروش به تومان، خالی یعنی اعلام نشده
            <input name="price" inputmode="numeric" maxlength="12" placeholder="خالی">
          </label>
          <label>درصد سهم این نرم‌افزار، خالی یعنی درصد فعلی بماند
            <input name="commission" inputmode="decimal" maxlength="5" placeholder="مثلاً ۸">
          </label>
          <button class="ag-btn ag-btn--on" type="submit">ذخیره قیمت و درصد</button>
        </form>
      @endif
    @endif

    @if(in_array($tab, ['sales','invoices'], true))
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>فاکتور</th><th>محصول</th><th>قیمت</th><th>درصد</th><th>سهم</th><th>درگاه</th></tr></thead>
          <tbody>
            @forelse(($sales ?? []) as $row)
              <tr>
                <td>{{ $row['id'] }}</td>
                <td><a href="{{ url($row['url'] ?? '/') }}">{{ $row['title'] }}</a>
                  @if(!empty($row['lines']) && is_array($row['lines']))
                    <div style="color:#64748b;font-size:.68rem">{{ implode('، ', array_map(fn ($line) => (string) ($line['title'] ?? ''), $row['lines'])) }}</div>
                  @endif
                </td>
                <td>{{ $row['price_label'] ?? '' }}</td>
                <td>{{ $row['commission'] ?? 0 }}٪</td>
                <td>{{ number_format((int)($row['share'] ?? 0)) }}</td>
                <td>{{ $row['gateway'] === 'melli' ? 'بانک ملی' : 'زرین‌پال' }}</td>
              </tr>
            @empty
              <tr><td colspan="6">هنوز فروشی ثبت نشده.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if($tab === 'reps')
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>نماینده</th><th>نقش</th><th>درصد پیش‌فرض</th><th>سهم ثبت‌شده</th></tr></thead>
          <tbody>
            @forelse(($reps ?? []) as $row)
              <tr>
                <td>{{ $row['name'] }}</td>
                <td>{{ $row['role'] }}</td>
                <td>{{ $row['commission'] }}٪</td>
                <td>{{ number_format((int)$row['balance']) }} تومان</td>
              </tr>
            @empty
              <tr><td colspan="4">لیست نمایندگان از پنل کارمندان خوانده می‌شود. اگر خالی است، کارمند را از ادمین بسازید.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if($tab === 'tickets')
      <h2>{{ !empty($isAdmin) ? 'همه تیکت‌ها' : 'تیکت‌های مشتریان' }}</h2>
      <p class="ag-lead">پاسخ شما برای مشتری پیامک می‌شود. پاسخ مشتری هم برای پشتیبان پیامک می‌شود.</p>
      @include('studio::ticket-list', ['tickets' => $tickets ?? [], 'base' => '/staff/desk/tickets', 'showOwner' => true])
    @endif

    @if($tab === 'sms')
      <p class="ag-lead">پیامک ورود، تیکت و فاکتور به همین درگاه نیازپرداز وصل است.</p>
      <p>وضعیت درگاه: <b>{{ !empty($sms['ready']) ? 'آماده ارسال' : 'منتظر مشخصات پیامک' }}</b></p>
      <a class="ag-btn ag-btn--line" href="{{ url('/admin/studio-sms') }}">تنظیم پیامک</a>
    @endif
  </div>
</section>

<nav class="sd-tabbar" aria-label="منوی موبایل کارتابل">
  @foreach(($mobileMenu ?? $menu) as $item)
    @php $on = rtrim($path, '/') === rtrim((string) $item['url'], '/'); @endphp
    <a class="{{ $on ? 'is-on' : '' }}" href="{{ url($item['url']) }}"><span>{{ $item['icon'] }}</span>{{ $item['label'] }}</a>
  @endforeach
</nav>
<style>
.sd-rule{margin:.4rem 0 1rem;color:#c9d2ea;font-size:.86rem}
.sd-calc{margin-top:.8rem;padding:.75rem .9rem;border-radius:14px;background:#101628;color:#eef2ff}
.sd-table small{display:block;color:#9aa3b8;font-weight:600}
.sd-tabbar{display:none}
@media(max-width:760px){
  .sd{padding-bottom:5rem}
  .sd-nav{display:none}
  .sd-table-wrap{overflow:auto;-webkit-overflow-scrolling:touch}
  .sd-tabbar{display:grid !important;grid-template-columns:repeat(5,1fr);position:fixed;left:0;right:0;bottom:0;z-index:40;background:#0c1020;border-top:1px solid rgba(255,255,255,.08);padding:.35rem .15rem calc(.4rem + env(safe-area-inset-bottom))}
  .sd-tabbar a{display:flex;flex-direction:column;align-items:center;gap:.1rem;color:#c9d2ea;text-decoration:none;font-size:.62rem;font-weight:750}
  .sd-tabbar a span{font-size:.9rem}
  .sd-tabbar a.is-on{color:#fff}
  .ag-auth-form label,.ag-auth-form input,.ag-auth-form select,.ag-auth-form textarea,.ag-auth-form button{font-size:.86rem}
}
</style>
<script>
(function(){
  var sel=document.getElementById('sdSku');
  var box=document.getElementById('sdCalc');
  if(!sel||!box) return;
  function paint(){
    var o=sel.options[sel.selectedIndex];
    if(!o) return;
    var price=parseInt(o.dataset.price||'0',10);
    var rate=parseFloat(o.dataset.rate||'0');
    var share=parseInt(o.dataset.share||'0',10);
    var who=o.dataset.source==='person' ? 'درصد شخص' : 'درصد نرم‌افزار';
    box.textContent = price>0
      ? (price.toLocaleString('fa-IR')+' × '+rate+'٪ ('+who+') = '+share.toLocaleString('fa-IR')+' تومان سهم')
      : 'قیمت این نرم‌افزار خالی است. سهم تا ثبت قیمت صفر می‌ماند. درصد فعلی '+rate+'٪ است.';
  }
  sel.addEventListener('change', paint);
  paint();
})();
</script>
@endsection
