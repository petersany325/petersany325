@extends('studio::layout')
@section('title', 'تیکت '.($ticket['id'] ?? '').' | فراز نت آمل')
@section('content')
@php
  $ticket = $ticket ?? [];
  $mode = $mode ?? 'customer';
  $statuses = \App\Support\StudioStaffDesk::ticketStatuses();
  $departments = \App\Support\StudioStaffDesk::ticketDepartments();
  $priorities = \App\Support\StudioStaffDesk::ticketPriorities();
  $status = (string) ($ticket['status'] ?? 'open');
  $replies = is_array($ticket['replies'] ?? null) ? $ticket['replies'] : [];
@endphp
<section class="ag-page tk">
  <div class="ag-wrap">
    <p class="ag-crumb"><a href="{{ $listUrl }}">بازگشت به تیکت‌ها</a></p>
    <p class="ag-kicker">تیکت {{ $departments[$ticket['department'] ?? 'support'] ?? 'پشتیبانی' }}</p>
    <h1>{{ $ticket['subject'] ?? 'تیکت' }}</h1>
    <p class="tk-meta">
      <b dir="ltr">{{ $ticket['id'] ?? '' }}</b>
      <span class="tk-st tk-st--{{ $status }}">{{ $statuses[$status] ?? $status }}</span>
      <span>{{ $priorities[$ticket['priority'] ?? 'normal'] ?? 'معمولی' }}</span>
      @if($mode === 'staff')<span>{{ $ticket['name'] ?? '' }}</span>@endif
    </p>
    @if(session('success'))<div class="ag-note">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="ag-note ag-note--err">{{ session('error') }}</div>@endif

    <article class="tk-msg">
      <header><b>{{ $ticket['name'] ?? 'مشتری' }}</b><time>{{ $ticket['created_at'] ?? '' }}</time></header>
      <p>{{ $ticket['body'] ?? '' }}</p>
    </article>
    @foreach($replies as $reply)
      @continue(!empty($reply['private']) && $mode !== 'staff')
      <article class="tk-msg {{ !empty($reply['staff']) ? 'is-staff' : '' }} {{ !empty($reply['private']) ? 'is-note' : '' }}">
        <header>
          <b>
            @if(!empty($reply['private']))
              یادداشت داخلی — {{ $reply['name'] ?? '' }}
            @elseif(!empty($reply['staff']))
              پشتیبان — {{ $reply['name'] ?? '' }}
            @else
              مشتری — {{ $reply['name'] ?? '' }}
            @endif
          </b>
          <time>{{ $reply['at'] ?? '' }}</time>
        </header>
        <p>{{ $reply['body'] ?? '' }}</p>
      </article>
    @endforeach

    @if($status === 'closed' && $mode === 'customer')
      <p class="ag-lead">این تیکت بسته است. اگر پاسخ بنویسید دوباره باز می‌شود و پیامک می‌رود.</p>
    @endif
    <form class="ag-auth-form" method="post" action="{{ $replyUrl }}" enctype="multipart/form-data" style="margin-top:1rem">
      @csrf
      <label>{{ $mode === 'staff' ? 'پاسخ یا یادداشت' : 'پاسخ' }}<textarea name="body" required rows="4" maxlength="4000"></textarea></label>
      <label>پیوست سند<input type="file" name="attachment"></label>
      @if($mode === 'staff')
        <label class="tk-private"><input type="checkbox" name="private" value="1"> یادداشت داخلی (فقط کارمندان؛ بدون پیامک و بدون نمایش به مشتری)</label>
      @endif
      <button class="ag-btn ag-btn--on" type="submit">{{ $mode === 'staff' ? 'ثبت پاسخ' : 'ارسال پاسخ و پیامک' }}</button>
    </form>

    @if($mode === 'staff')
      <form class="tk-status" method="post" action="{{ $statusUrl }}">
        @csrf
        <label>وضعیت
          <select name="status">
            @foreach($statuses as $key => $label)
              <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </label>
        <button class="ag-btn ag-btn--line" type="submit">ذخیره وضعیت</button>
      </form>
    @endif
  </div>
</section>
<style>
.tk-meta{display:flex;flex-wrap:wrap;gap:.45rem;align-items:center;color:#c9d2ea}
.tk-st{border-radius:999px;padding:.15rem .55rem;font-size:.78rem;background:#1e293b}
.tk-st--open{background:#7c5cff;color:#fff}
.tk-st--answered{background:#047857;color:#fff}
.tk-st--customer-reply{background:#b45309;color:#fff}
.tk-st--closed{background:#334155;color:#e2e8f0}
.tk-msg{margin:.8rem 0;padding:.85rem 1rem;border-radius:16px;background:#101628;border:1px solid rgba(255,255,255,.08)}
.tk-msg header{display:flex;justify-content:space-between;gap:.6rem;color:#9aa3c7;font-size:.8rem;margin-bottom:.4rem}
.tk-msg p{margin:0;white-space:pre-wrap;line-height:1.8}
.tk-msg.is-staff{border-color:rgba(124,92,255,.45);background:rgba(124,92,255,.12)}
.tk-msg.is-note{border-color:rgba(245,158,11,.55);background:rgba(245,158,11,.12)}
.tk-private{display:flex;gap:.45rem;align-items:center;color:#c9d2ea;font-size:.86rem}
.tk-status{display:flex;gap:.6rem;align-items:end;margin-top:1rem}
.tk-status select,.tk-msg textarea{font:inherit}
.tk-status select{border-radius:10px;padding:.45rem .6rem;background:#0c1224;color:#fff;border:1px solid rgba(255,255,255,.12)}
</style>
@endsection
