@extends('layouts.admin')
@section('title', 'حسابداری و مدیریت')
@section('content')
@php
  $report = $report ?? ['sold_count' => 0, 'sold_total' => 0, 'unsold_count' => 0, 'unsold_total' => 0];
  $money = fn ($n) => number_format((int) $n).' تومان';
@endphp
<div class="ag-sms">
  <h1>حسابداری و مدیریت سیستم</h1>
  <p class="hint">فروش انجام‌شده و فروش انجام‌نشده، تأیید دستی وقتی درگاه بانک نیست، فایل لایسنس، و کارمندان.</p>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

  <div class="card">
    <h2>گزارش فروش</h2>
    <p>فروش‌رفته: <b>{{ $report['sold_count'] }}</b> مورد — {{ $money($report['sold_total']) }}</p>
    <p>فروش‌نرفته (منتظر تأیید یا رد شده): <b>{{ $report['unsold_count'] }}</b> مورد — {{ $money($report['unsold_total']) }}</p>
  </div>

  <div class="card">
    <h2>درگاه بانک</h2>
    @foreach(($gateways ?? []) as $gw)
      <p>{{ $gw['label'] }} — {{ !empty($gw['ready']) ? 'وصل است' : 'کلید ندارد؛ خرید نیاز به تأیید مدیر دارد' }}</p>
    @endforeach
    <a class="btn" href="{{ url('/admin/studio-sms') }}">تنظیم پیامک تیکت</a>
  </div>

  <div class="card">
    <h2>تأیید سریع خرید</h2>
    @forelse(($purchases ?? []) as $row)
      @if(($row['status'] ?? '') === 'pending_approval')
        <form method="post" action="{{ url('/admin/studio-ops/approve') }}" style="margin-bottom:.6rem">
          @csrf
          <input type="hidden" name="id" value="{{ $row['id'] }}">
          <b>{{ $row['id'] }}</b> {{ $row['title'] ?? '' }} — {{ $row['name'] ?? '' }}
          <button class="btn btn-primary" name="status" value="approved" type="submit">تأیید</button>
          <button class="btn" name="status" value="rejected" type="submit">رد</button>
        </form>
      @endif
    @empty
      <p>درخواست معلقی نیست.</p>
    @endforelse
  </div>

  <div class="card">
    <h2>فایل لایسنس و نصب</h2>
    @forelse(($licenses ?? []) as $row)
      <form method="post" action="{{ url('/admin/studio-ops/install') }}" enctype="multipart/form-data" style="margin-bottom:.7rem">
        @csrf
        <input type="hidden" name="id" value="{{ $row['id'] }}">
        <b>{{ $row['id'] }}</b> {{ $row['name'] ?? '' }} — {{ ($row['status'] ?? '') === 'install_ready' ? 'نصب آماده است' : 'فایل درخواست رسیده' }}
        @if(!empty($row['request_file']))
          <a href="{{ url('/account/files?license='.urlencode($row['id']).'&file=request') }}">دانلود درخواست</a>
        @endif
        <input type="file" name="install_file">
        <button class="btn btn-primary" type="submit">گذاشتن فایل نصب و پیامک</button>
      </form>
    @empty
      <p>درخواست لایسنسی نیست.</p>
    @endforelse
  </div>

  <div class="card">
    <h2>کارمندان مدیر</h2>
    <p>فعال: {{ (int) ($staffCount ?? 0) }} از {{ (int) ($staffCap ?? 20) }}. تا بیست کارمند می‌توانند تیکت، فروش و حسابداری را مدیریت کنند.</p>
    <a class="btn" href="{{ url('/admin/staff') }}">بخش مدیریت کارمندان</a>
    <ul>
      @foreach(($staff ?? []) as $member)
        <li>{{ $member->name ?? '' }} — {{ $member->role ?? '' }} — {{ !empty($member->is_active) ? 'فعال' : 'خاموش' }}</li>
      @endforeach
    </ul>
  </div>
</div>
@endsection
