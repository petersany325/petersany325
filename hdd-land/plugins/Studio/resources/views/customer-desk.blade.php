@extends('studio::layout')
@section('title', ($title ?? 'کارتابل مشتری').' | فراز نت آمل')
@section('content')
@php
  $tab = $tab ?? 'home';
  $menu = $menu ?? [];
  $path = '/'.ltrim(request()->path(), '/');
@endphp
<section class="ag-page sd">
  <div class="ag-wrap">
    <p class="ag-kicker">کارتابل مشتری</p>
    <h1>{{ $title ?? 'میز کار' }}</h1>
    <p class="ag-lead">تیکت، خرید، فروش، فاکتور و پشتیبانی همین‌جا به افزونه‌ها وصل است.</p>
    @if(session('success'))<div class="ag-note">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="ag-note ag-note--err">{{ session('error') }}</div>@endif

    <nav class="sd-nav" aria-label="منوی کارتابل مشتری">
      @foreach($menu as $item)
        @php $on = rtrim($path, '/') === rtrim((string) $item['url'], '/'); @endphp
        <a class="{{ $on ? 'is-on' : '' }}" href="{{ url($item['url']) }}">{{ $item['label'] }}</a>
      @endforeach
    </nav>

    @if($tab === 'home')
      <div class="ag-cards ag-cards--dense">
        <a class="ag-card" href="{{ url('/account/buy') }}"><div><b>خرید</b><p>نرم‌افزار، طراحی سایت و محصولات فروشگاه.</p></div></a>
        <a class="ag-card" href="{{ url('/account/sell') }}"><div><b>فروش / سفارش</b><p>ثبت سفارش و وصل به درگاه زرین‌پال یا ملی.</p></div></a>
        <a class="ag-card" href="{{ url('/account/tickets') }}"><div><b>تیکت</b><p>{{ !empty($ticketsReady) ? 'افزونه تیکت وصل است.' : 'تیکت داخلی فعال است.' }}</p></div></a>
        <a class="ag-card" href="{{ url('/account/support') }}"><div><b>پشتیبانی</b><p>فرم پیام و راه‌های تماس.</p></div></a>
        <a class="ag-card" href="{{ url($cartUrl ?? '/computer-accounting/cart') }}"><div><b>سبد خرید</b><p>{{ (int)($cartCount ?? 0) }} قلم — پرداخت با زرین‌پال یا بانک ملی</p></div></a>
        <a class="ag-card" href="{{ url('/account/invoices') }}"><div><b>فاکتورها</b><p>فاکتور هر خرید با پیامک.</p></div></a>
        <a class="ag-card" href="{{ url('/account') }}#license"><div><b>لایسنس</b><p>فایل درخواست برای شرکت و دریافت فایل نصب.</p></div></a>
      </div>
      <div class="ag-actions" id="session">
        <form method="post" action="{{ url('/auth/logout') }}">@csrf<button class="ag-btn ag-btn--line" type="submit">خروج از نشست</button></form>
        <a class="ag-btn ag-btn--line" href="{{ url('/account/buy') }}">درخواست خرید</a>
        <a class="ag-btn ag-btn--line" href="{{ url('/account/tickets') }}">تیکت جدید</a>
        <a class="ag-btn ag-btn--on" href="{{ url('/account') }}#license">تأیید سریع / لایسنس</a>
      </div>
      <p class="ag-lead">{{ !empty($gatewayReady) ? 'درگاه بانک وصل است. خرید به پرداخت می‌رود.' : 'درگاه بانک تنظیم نشده. خرید تا تأیید مدیر جلو نمی‌رود.' }}</p>
      <h2 id="license">درخواست لایسنس</h2>
      <form class="ag-auth-form" method="post" action="{{ url('/account/license') }}" enctype="multipart/form-data">
        @csrf
        <label>فایل درخواست لایسنس<input type="file" name="request_file" required></label>
        <button class="ag-btn ag-btn--on" type="submit">ارسال فایل به شرکت</button>
      </form>
      <ul class="ag-list">
        @forelse(($licenses ?? []) as $row)
          <li>
            <b>{{ $row['id'] }}</b> — {{ ($row['status'] ?? '') === 'install_ready' ? 'فایل نصب آماده است' : 'منتظر فایل نصب' }}
            @if(($row['status'] ?? '') === 'install_ready')
              · <a href="{{ url('/account/files?license='.urlencode($row['id']).'&file=install') }}">دانلود فایل نصب</a>
            @endif
          </li>
        @empty
          <li>درخواست لایسنسی نیست.</li>
        @endforelse
      </ul>
      @if(($purchases ?? []) !== [])
        <h2>درخواست‌های خرید</h2>
        <ul class="ag-list">
          @foreach($purchases as $row)
            <li><b>{{ $row['id'] }}</b> — {{ $row['title'] ?? '' }} — {{ ($row['status'] ?? '') === 'pending_approval' ? 'منتظر تأیید مدیر' : ($row['status'] ?? '') }}</li>
          @endforeach
        </ul>
      @endif
    @endif

    @if(in_array($tab, ['buy','sell','prices'], true))
      @php
        $accOffers = array_values(array_filter($offers ?? [], fn ($r) => in_array(($r['kind'] ?? ''), ['accounting', 'bundle', 'medical', 'accounting-web', 'repair'], true)));
        $otherOffers = array_values(array_filter($offers ?? [], fn ($r) => ! in_array(($r['kind'] ?? ''), ['accounting', 'bundle', 'medical', 'accounting-web', 'repair'], true)));
      @endphp
      <h2>قیمت حسابداری‌ها</h2>
      <p class="ag-lead">نسخه‌های حسابداری کامپیوتر و پزشکی با قیمت منتشرشده (میلیون تومان).</p>
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>عنوان</th><th>قیمت</th><th>عمل</th></tr></thead>
          <tbody>
            @forelse($accOffers as $row)
              <tr>
                <td>{{ $row['title'] }}</td>
                <td>{{ $row['price_label'] }}</td>
                <td>
                  <a href="{{ url($row['url']) }}">معرفی</a>
                  @if(!empty($row['sell_url']))
                    · <a href="{{ url($row['sell_url']) }}">خرید / پرداخت</a>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="3">هنوز قیمت حسابداری ثبت نشده.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if($otherOffers !== [])
        <h2 style="margin-top:1.2rem">طراحی سایت و خدمات</h2>
        <div class="sd-table-wrap">
          <table class="sd-table">
            <thead><tr><th>عنوان</th><th>قیمت</th><th>عمل</th></tr></thead>
            <tbody>
              @foreach($otherOffers as $row)
                <tr>
                  <td>{{ $row['title'] }}</td>
                  <td>{{ $row['price_label'] }}</td>
                  <td>
                    <a href="{{ url($row['url']) }}">معرفی</a>
                    @if(!empty($row['sell_url']))
                      · <a href="{{ url($row['sell_url']) }}">خرید / پرداخت</a>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
      @if(($addonOffers ?? []) !== [])
        <h2 style="margin-top:1.2rem">قیمت افزونه‌ها</h2>
        <p class="ag-lead">تایید مدیر ورود/خروج، برنامه اندروید، پیام‌ها و تیکت‌ها و بقیه افزونه‌ها.</p>
        <div class="sd-table-wrap">
          <table class="sd-table">
            <thead><tr><th>افزونه</th><th>قیمت</th><th>عمل</th></tr></thead>
            <tbody>
              @foreach($addonOffers as $row)
                <tr>
                  <td>{{ $row['title'] }}</td>
                  <td>{{ $row['price_label'] }}</td>
                  <td>
                    <a href="{{ url($row['url']) }}">جدول قیمت</a>
                    · <a href="{{ url($row['sell_url']) }}">خرید / پرداخت</a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
      @if(($shopOffers ?? []) !== [])
        <h2 style="margin-top:1.2rem">محصولات فروشگاه</h2>
        <div class="sd-table-wrap">
          <table class="sd-table">
            <thead><tr><th>محصول</th><th>قیمت</th><th>عمل</th></tr></thead>
            <tbody>
              @foreach($shopOffers as $row)
                <tr>
                  <td>{{ $row['title'] }}</td>
                  <td>{{ $row['price_label'] }}</td>
                  <td><a href="{{ url($row['sell_url']) }}">خرید</a></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
      @if($tab === 'sell')
        <form class="ag-auth-form" method="post" action="{{ url('/account/sell') }}" style="margin-top:1rem">
          @csrf
          <label>مورد
            <select name="sku" required>
              @foreach(($offers ?? []) as $row)
                <option value="{{ $row['sku'] }}">{{ $row['title'] }}</option>
              @endforeach
              @foreach(($addonOffers ?? []) as $row)
                <option value="{{ $row['sku'] }}">{{ $row['title'] }} — {{ $row['price_label'] }}</option>
              @endforeach
              @foreach(($shopOffers ?? []) as $row)
                <option value="{{ $row['sku'] }}">{{ $row['title'] }}</option>
              @endforeach
            </select>
          </label>
          <label>نام<input name="buyer" value="{{ $user->name ?? '' }}" required></label>
          <label>درگاه
            <select name="gateway">
              <option value="zarinpal">زرین‌پال</option>
              <option value="melli">بانک ملی</option>
            </select>
          </label>
          <button class="ag-btn ag-btn--on" type="submit">ثبت سفارش و فاکتور</button>
        </form>
      @endif
    @endif

    @if($tab === 'orders')
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>شماره</th><th>عنوان</th><th>مبلغ</th><th>وضعیت</th></tr></thead>
          <tbody>
            @forelse(($orders ?? []) as $row)
              <tr>
                <td>{{ $row['number'] }}</td>
                <td>{{ $row['title'] }}</td>
                <td>{{ number_format((int)$row['total']) }}</td>
                <td>{{ $row['status'] }}</td>
              </tr>
            @empty
              <tr><td colspan="4">سفارشی نیست. از خرید یا فروش ثبت کنید.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if($tab === 'invoices')
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>فاکتور</th><th>عنوان</th><th>مبلغ</th><th>درگاه</th></tr></thead>
          <tbody>
            @forelse(($invoices ?? []) as $row)
              <tr>
                <td>{{ $row['id'] ?? '' }}</td>
                <td>{{ $row['title'] ?? '' }}</td>
                <td>{{ $row['price_label'] ?? '' }}</td>
                <td>{{ ($row['gateway'] ?? '') === 'melli' ? 'بانک ملی' : (($row['gateway'] ?? '') === 'zarinpal' ? 'زرین‌پال' : ($row['status'] ?? '')) }}</td>
              </tr>
            @empty
              <tr><td colspan="4">فاکتوری نیست.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if(in_array($tab, ['tickets','support'], true))
      <h2>تیکت‌های من</h2>
      <p class="ag-lead">ثبت، پاسخ و بستن تیکت پیامک می‌شود. فقط تیکت‌های همین حساب اینجاست.</p>
      @if($tab === 'support')
        <div class="ag-actions">
          <a class="ag-btn ag-btn--on" href="{{ url('/account/license') }}">درخواست اکتیو لایسنس</a>
          <a class="ag-btn ag-btn--line" href="{{ url('/support') }}">صفحه پشتیبانی</a>
          <a class="ag-btn ag-btn--line" href="{{ url('/contact') }}">تماس</a>
        </div>
        <div class="ag-note" style="margin:1rem 0">
          برای فعال‌سازی نرم‌افزار، از «درخواست اکتیو لایسنس» فایل درخواست را بفرستید؛ بعد از بررسی شرکت، فایل نصب همین‌جا می‌آید.
        </div>
        <form class="ag-auth-form" method="post" action="{{ url('/account/tickets') }}" style="margin-top:.6rem">
          @csrf
          <input type="hidden" name="department" value="license">
          <input type="hidden" name="priority" value="high">
          <label>موضوع درخواست اکتیو
            <input name="subject" required maxlength="160" value="درخواست اکتیو لایسنس">
          </label>
          <label>توضیح / مشخصات سیستم
            <textarea name="body" required rows="3" maxlength="4000" placeholder="نام نرم‌افزار، نسخه، و مشخصات سیستم را بنویسید."></textarea>
          </label>
          <button class="ag-btn ag-btn--on" type="submit">ثبت درخواست اکتیو و پیامک</button>
        </form>
      @endif
      @include('studio::ticket-list', ['tickets' => $tickets ?? [], 'base' => '/account/tickets', 'showOwner' => false])
      <form class="ag-auth-form" method="post" action="{{ url('/account/tickets') }}" style="margin-top:1rem">
        @csrf
        <label>دپارتمان
          <select name="department">
            @foreach(\App\Support\StudioStaffDesk::ticketDepartments() as $key => $label)
              <option value="{{ $key }}" @selected($tab === 'support' && $key === 'support')>{{ $label }}</option>
            @endforeach
          </select>
        </label>
        <label>اولویت
          <select name="priority">
            @foreach(\App\Support\StudioStaffDesk::ticketPriorities() as $key => $label)
              <option value="{{ $key }}" @selected($key === 'normal')>{{ $label }}</option>
            @endforeach
          </select>
        </label>
        <label>موضوع<input name="subject" required maxlength="160"></label>
        <label>متن<textarea name="body" required rows="4" maxlength="4000"></textarea></label>
        <button class="ag-btn ag-btn--on" type="submit">ثبت تیکت و ارسال پیامک</button>
      </form>
    @endif

    @if($tab === 'license')
      <h2>درخواست اکتیو لایسنس</h2>
      <p class="ag-lead">فایل درخواست را بفرستید. بعد از تأیید شرکت، فایل نصب برای دانلود همین‌جا می‌آید.</p>
      <form class="ag-auth-form" method="post" action="{{ url('/account/license') }}" enctype="multipart/form-data">
        @csrf
        <label>فایل درخواست لایسنس<input type="file" name="request_file" required></label>
        <button class="ag-btn ag-btn--on" type="submit">ارسال درخواست اکتیو</button>
      </form>
      <ul class="ag-list" style="margin-top:1rem">
        @forelse(($licenses ?? []) as $row)
          <li>
            <b>{{ $row['id'] }}</b> — {{ ($row['status'] ?? '') === 'install_ready' ? 'فایل نصب آماده است' : 'منتظر فایل نصب' }}
            @if(($row['status'] ?? '') === 'install_ready')
              · <a href="{{ url('/account/files?license='.urlencode($row['id']).'&file=install') }}">دانلود فایل نصب</a>
            @endif
          </li>
        @empty
          <li>هنوز درخواست اکتیوی ندارید.</li>
        @endforelse
      </ul>
      <p><a class="ag-btn ag-btn--line" href="{{ url('/account/support') }}">بازگشت به پشتیبانی</a></p>
    @endif

    @if($tab === 'wallet')
      <p>موجودی کیف پول: <b>{{ number_format((int)($wallet['balance'] ?? 0)) }} تومان</b></p>
      <p class="ag-lead">{{ !empty($wallet['ready']) ? 'افزونه کیف پول وصل است.' : 'جدول کیف پول هنوز خالی است؛ مبلغ بعد از اتصال افزونه می‌آید.' }}</p>
    @endif

    @if($tab === 'serials')
      <ul class="ag-list">
        @forelse(($serials ?? []) as $row)
          <li><b>{{ $row['serial'] }}</b> — {{ $row['title'] }} ({{ $row['status'] }})</li>
        @empty
          <li>سریالی برای این حساب ثبت نشده. استعلام: <a href="{{ url('/serial-check') }}">گارانتی</a></li>
        @endforelse
      </ul>
    @endif
  </div>
</section>
<nav class="sd-tabbar" aria-label="منوی موبایل کارتابل مشتری">
  @foreach(($mobileMenu ?? $menu) as $item)
    @php $on = rtrim($path, '/') === rtrim((string) $item['url'], '/'); @endphp
    <a class="{{ $on ? 'is-on' : '' }}" href="{{ url($item['url']) }}"><span>{{ $item['icon'] }}</span>{{ $item['label'] }}</a>
  @endforeach
</nav>
<style>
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
@endsection
