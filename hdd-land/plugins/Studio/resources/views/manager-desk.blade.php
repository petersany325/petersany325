@extends('studio::layout')
@section('title', ($title ?? 'کارتابل مدیر').' | فراز نت آمل')
@section('content')
@php
  $tab = $tab ?? 'home';
  $menu = $menu ?? [];
  $path = '/'.ltrim(request()->path(), '/');
  $money = fn ($n) => number_format((int) $n).' تومان';
@endphp
<section class="ag-page sd md">
  <div class="ag-wrap">
    <p class="ag-kicker">کارتابل مدیر عملیات — بدون دسترسی کامل ادمین سایت</p>
    <h1>{{ $title ?? 'میز کار مدیر' }}</h1>
    <p class="ag-lead">تیکت، سفارش خرید، لایسنس، پشتیبانی مشتری و چت آنلاین. تنظیمات ظاهر سایت و افزونه‌ها فقط برای ادمین سایت است.</p>
    @if(session('success'))<div class="ag-note">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="ag-note ag-note--err">{{ session('error') }}</div>@endif
    <p class="sd-bal">مدیران فعال: <b>{{ (int)($managerCount ?? 0) }}</b> از {{ (int)($managerCap ?? 10) }} · چت باز: <b>{{ (int)($openChats ?? 0) }}</b></p>

    <nav class="sd-nav" aria-label="منوی کارتابل مدیر">
      @foreach($menu as $item)
        @php
          $u = rtrim((string) $item['url'], '/');
          $on = $tab === 'chat-thread'
            ? str_starts_with($path, '/manager/desk/chat')
            : (rtrim($path, '/') === $u || ($u !== '/manager/desk' && str_starts_with($path, $u)));
        @endphp
        <a class="{{ $on ? 'is-on' : '' }}" href="{{ url($item['url']) }}">{{ $item['label'] }}</a>
      @endforeach
    </nav>

    @if($tab === 'home')
      <div class="ag-cards ag-cards--dense">
        <a class="ag-card" href="{{ url('/manager/desk/tickets') }}"><div><b>تیکت‌ها</b><p>پاسخ و بستن تیکت مشتری.</p></div></a>
        <a class="ag-card" href="{{ url('/manager/desk/orders') }}"><div><b>سفارش خرید</b><p>تأیید یا رد خرید دستی.</p></div></a>
        <a class="ag-card" href="{{ url('/manager/desk/licenses') }}"><div><b>لایسنس</b><p>ارسال فایل نصب اکتیو.</p></div></a>
        <a class="ag-card" href="{{ url('/manager/desk/support') }}"><div><b>پشتیبانی مشتری</b><p>جستجوی کاربر و پروفایل.</p></div></a>
        <a class="ag-card" href="{{ url('/manager/desk/chat') }}"><div><b>چت آنلاین</b><p>{{ (int)($openChats ?? 0) }} گفتگوی باز با مدیر.</p></div></a>
      </div>
      <div class="ag-note" style="margin-top:1rem">
        فروش‌رفته: <b>{{ (int)(($report['sold_count'] ?? 0)) }}</b> — {{ $money($report['sold_total'] ?? 0) }}
        · منتظر/رد: <b>{{ (int)(($report['unsold_count'] ?? 0)) }}</b> — {{ $money($report['unsold_total'] ?? 0) }}
      </div>
    @endif

    @if($tab === 'tickets')
      <h2>همه تیکت‌ها</h2>
      @include('studio::ticket-list', ['tickets' => $tickets ?? [], 'base' => '/manager/desk/tickets', 'showOwner' => true])
    @endif

    @if($tab === 'orders')
      <h2>تأیید سفارش خرید</h2>
      @foreach(($gateways ?? []) as $gw)
        <p class="ag-lead">{{ $gw['label'] ?? '' }} — {{ !empty($gw['ready']) ? 'وصل است' : 'کلید ندارد؛ خرید دستی نیاز به تأیید دارد' }}</p>
      @endforeach
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>کد</th><th>مشتری</th><th>محصول</th><th>مبلغ</th><th>وضعیت</th><th>عمل</th></tr></thead>
          <tbody>
            @forelse(($purchases ?? []) as $row)
              <tr>
                <td dir="ltr">{{ $row['id'] ?? '' }}</td>
                <td>{{ $row['name'] ?? '' }} <small dir="ltr">{{ $row['phone'] ?? '' }}</small></td>
                <td>{{ $row['title'] ?? '' }}</td>
                <td>{{ $money($row['amount'] ?? 0) }}</td>
                <td>{{ $row['status'] ?? '' }}</td>
                <td>
                  @if(($row['status'] ?? '') === 'pending_approval')
                    <form method="post" action="{{ url('/manager/desk/orders/approve') }}" style="display:inline">@csrf
                      <input type="hidden" name="id" value="{{ $row['id'] }}">
                      <button class="ag-btn ag-btn--on" name="status" value="approved" type="submit">تأیید</button>
                      <button class="ag-btn ag-btn--line" name="status" value="rejected" type="submit">رد</button>
                    </form>
                  @else
                    —
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="6">سفارشی نیست.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if($tab === 'licenses')
      <h2>درخواست اکتیو لایسنس</h2>
      <p class="ag-lead">فایل درخواست را بگیرید، فایل نصب را بگذارید؛ مشتری پیامک و لینک دانلود می‌گیرد.</p>
      @forelse(($licenses ?? []) as $row)
        <form class="ag-auth-form" method="post" action="{{ url('/manager/desk/licenses/install') }}" enctype="multipart/form-data" style="margin-bottom:1rem;padding:1rem;border:1px solid rgba(255,255,255,.08);border-radius:12px">
          @csrf
          <input type="hidden" name="id" value="{{ $row['id'] }}">
          <p><b dir="ltr">{{ $row['id'] }}</b> — {{ $row['name'] ?? '' }}
            · {{ ($row['status'] ?? '') === 'install_ready' ? 'نصب آماده است' : 'منتظر فایل نصب' }}
            @if(!empty($row['request_file']))
              · <a href="{{ url('/account/files?license='.urlencode($row['id']).'&file=request') }}">دانلود درخواست</a>
            @endif
          </p>
          <label>فایل نصب<input type="file" name="install_file" required></label>
          <button class="ag-btn ag-btn--on" type="submit">گذاشتن فایل نصب و پیامک</button>
        </form>
      @empty
        <p>درخواست لایسنسی نیست.</p>
      @endforelse
    @endif

    @if($tab === 'support')
      <h2>جستجوی مشتری</h2>
      <form class="ag-auth-form" method="get" action="{{ url('/manager/desk/support') }}" style="margin-bottom:1rem">
        <label>نام، موبایل یا ایمیل
          <input type="search" name="q" value="{{ $userQuery ?? '' }}" required minlength="2" maxlength="80" placeholder="مثلاً ۰۹۱…">
        </label>
        <button class="ag-btn ag-btn--on" type="submit">جستجو</button>
      </form>
      <div class="sd-table-wrap">
        <table class="sd-table">
          <thead><tr><th>نام</th><th>موبایل</th><th>ایمیل</th><th></th></tr></thead>
          <tbody>
            @forelse(($userHits ?? []) as $hit)
              <tr>
                <td>{{ $hit['name'] ?: '—' }}</td>
                <td dir="ltr">{{ $hit['phone'] ?: '—' }}</td>
                <td dir="ltr">{{ $hit['email'] ?: '—' }}</td>
                <td><a href="{{ url('/manager/desk/support/'.(int)$hit['id']) }}">پروفایل</a></td>
              </tr>
            @empty
              <tr><td colspan="4">{{ ($userQuery ?? '') !== '' ? 'نتیجه‌ای نیست.' : 'حداقل دو حرف بنویسید.' }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if($tab === 'user' && !empty($profile))
      <div class="sd-table-wrap">
        <table class="sd-table">
          <tbody>
            <tr><th>نام</th><td>{{ $profile['name'] ?: '—' }}</td></tr>
            <tr><th>موبایل</th><td dir="ltr">{{ $profile['phone'] ?: '—' }}</td></tr>
            <tr><th>ایمیل</th><td dir="ltr">{{ $profile['email'] ?: '—' }}</td></tr>
            <tr><th>شهر</th><td>{{ $profile['city'] ?: '—' }}</td></tr>
          </tbody>
        </table>
      </div>
      <h2>تیکت‌ها</h2>
      @include('studio::ticket-list', ['tickets' => $profileTickets ?? [], 'base' => '/manager/desk/tickets', 'showOwner' => false])
      <h2>خریدها</h2>
      <ul class="ag-list">
        @forelse(($profilePurchases ?? []) as $row)
          <li><b dir="ltr">{{ $row['id'] }}</b> — {{ $row['title'] ?? '' }} ({{ $row['status'] ?? '' }})</li>
        @empty
          <li>خریدی نیست.</li>
        @endforelse
      </ul>
      <h2>لایسنس‌ها</h2>
      <ul class="ag-list">
        @forelse(($profileLicenses ?? []) as $row)
          <li><b dir="ltr">{{ $row['id'] }}</b> — {{ ($row['status'] ?? '') === 'install_ready' ? 'نصب آماده' : 'منتظر نصب' }}</li>
        @empty
          <li>لایسنسی نیست.</li>
        @endforelse
      </ul>
      <p><a class="ag-btn ag-btn--line" href="{{ url('/manager/desk/support') }}">بازگشت</a></p>
    @endif

    @if($tab === 'chat' || $tab === 'chat-thread')
      <h2>چت آنلاین مخصوص مدیر</h2>
      <p class="ag-lead">مشتری از ویجت سایت «گفتگو با مدیر» را می‌زند؛ اینجا پاسخ می‌دهید.</p>
      <div class="md-chat-grid">
        <div class="md-chat-list">
          @forelse(($chatThreads ?? []) as $t)
            <a class="md-chat-item {{ (($thread['id'] ?? '') === ($t['id'] ?? '')) ? 'is-on' : '' }}" href="{{ url('/manager/desk/chat/'.rawurlencode($t['id'])) }}">
              <b>{{ $t['name'] ?? 'بازدیدکننده' }}</b>
              <small>{{ ($t['status'] ?? '') === 'closed' ? 'بسته' : 'باز' }} · {{ \Illuminate\Support\Str::limit($t['messages'][count($t['messages']??[])-1]['body'] ?? '', 48) }}</small>
            </a>
          @empty
            <p>هنوز گفتگویی نیست.</p>
          @endforelse
        </div>
        <div class="md-chat-pane">
          @if(!empty($thread))
            <div class="md-chat-log" id="mdChatLog">
              @foreach(($thread['messages'] ?? []) as $msg)
                <div class="md-bubble md-bubble--{{ ($msg['who'] ?? '') === 'manager' ? 'me' : 'them' }}">
                  <small>{{ $msg['name'] ?? '' }} · <span dir="ltr">{{ $msg['at'] ?? '' }}</span></small>
                  <p>{{ $msg['body'] ?? '' }}</p>
                </div>
              @endforeach
            </div>
            @if(($thread['status'] ?? '') !== 'closed')
              <form class="ag-auth-form" method="post" action="{{ url('/manager/desk/chat/'.rawurlencode($thread['id']).'/reply') }}">
                @csrf
                <label>پاسخ مدیر<textarea name="body" rows="3" required maxlength="1000" placeholder="پاسخ به مشتری…"></textarea></label>
                <button class="ag-btn ag-btn--on" type="submit">ارسال</button>
              </form>
              <form method="post" action="{{ url('/manager/desk/chat/'.rawurlencode($thread['id']).'/close') }}" style="margin-top:.5rem">@csrf
                <button class="ag-btn ag-btn--line" type="submit">بستن گفتگو</button>
              </form>
            @else
              <p class="ag-note">این گفتگو بسته شده است.</p>
            @endif
          @else
            <p>یک گفتگو از فهرست انتخاب کنید.</p>
          @endif
        </div>
      </div>
    @endif
  </div>
</section>
<nav class="sd-tabbar" aria-label="منوی موبایل کارتابل مدیر">
  @foreach(($mobileMenu ?? $menu) as $item)
    @php $on = rtrim($path, '/') === rtrim((string) $item['url'], '/') || ($item['match'] === 'manager/desk/chat' && str_starts_with($path, '/manager/desk/chat')); @endphp
    <a class="{{ $on ? 'is-on' : '' }}" href="{{ url($item['url']) }}"><span>{{ $item['icon'] }}</span>{{ $item['label'] }}</a>
  @endforeach
</nav>
<style>
.md .ag-kicker{color:#a5b4fc}
.md-chat-grid{display:grid;grid-template-columns:240px 1fr;gap:1rem;margin-top:1rem}
@media(max-width:760px){.md-chat-grid{grid-template-columns:1fr}.sd{padding-bottom:5rem}.sd-nav{display:none}.sd-tabbar{display:grid!important}}
.sd-tabbar{display:none;grid-template-columns:repeat(5,1fr);position:fixed;left:0;right:0;bottom:0;z-index:40;background:#0c1020;border-top:1px solid rgba(255,255,255,.08);padding:.35rem .15rem calc(.4rem + env(safe-area-inset-bottom))}
.sd-tabbar a{display:flex;flex-direction:column;align-items:center;gap:.1rem;color:#c9d2ea;text-decoration:none;font-size:.58rem;font-weight:750}
.sd-tabbar a span{font-size:.9rem}.sd-tabbar a.is-on{color:#fff}
.md-chat-list{border:1px solid rgba(255,255,255,.08);border-radius:12px;max-height:420px;overflow:auto}
.md-chat-item{display:block;padding:.65rem .75rem;border-bottom:1px solid rgba(255,255,255,.06);color:#e2e8f0;text-decoration:none}
.md-chat-item small{display:block;color:#94a3b8;margin-top:.2rem}
.md-chat-item.is-on,.md-chat-item:hover{background:rgba(124,92,255,.18)}
.md-chat-pane{border:1px solid rgba(255,255,255,.08);border-radius:12px;padding:.75rem;min-height:280px}
.md-chat-log{max-height:320px;overflow:auto;margin-bottom:.75rem}
.md-bubble{margin:.4rem 0;padding:.55rem .7rem;border-radius:10px;background:#12182a}
.md-bubble--me{background:rgba(124,92,255,.25)}
.md-bubble small{display:block;opacity:.7;font-size:.7rem;margin-bottom:.25rem}
.md-bubble p{margin:0;white-space:pre-wrap}
</style>
@endsection
