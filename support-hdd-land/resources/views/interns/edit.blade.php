@extends('layouts.app')
@section('title', 'ویرایش کارآموز | سرزمین هارد')
@section('page_title', 'ویرایش کارآموز')
@section('window_title', 'ویرایش دوره کارآموزی')

@section('content')
<div class="panel compact-panel">
    <div class="emp-cartable-hero" style="margin-bottom:10px;">
        <div>
            <h2 style="margin:0;font-size:15px;">ویرایش {{ $intern->name }}</h2>
            <p class="lead" style="margin:2px 0 0;">دوره: {{ jalali_date($intern->start_date) }} تا {{ jalali_date($intern->end_date) }}</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('interns.index') }}">بازگشت</a>
    </div>
    @if(($promotionReady ?? false) && ($intern->promotion_status ?? 'none') !== 'approved' && ($intern->promotion_status ?? 'none') !== 'pending')
        <form method="POST" action="{{ route('interns.promotion.request', $intern) }}" style="margin-bottom:10px;">
            @csrf
            <button class="btn btn-primary" type="submit">ارتقا به کارمند</button>
            <span class="muted">بعد از تأیید مدیر، نقش کارمند و درصد کار و حقوق فعال می‌شود.</span>
        </form>
    @elseif(($intern->promotion_status ?? 'none') === 'pending')
        <p class="lead">درخواست ارتقا منتظر تأیید مدیر است. <a href="{{ route('interns.promotions') }}">صفحه تأیید</a></p>
    @elseif(($intern->promotion_status ?? 'none') === 'approved')
        <p class="lead">این کارآموز کارمند شده است. درصد کار {{ (int) $intern->promotion_percent }}٪ و حقوق {{ number_format((int) $intern->promotion_salary) }} تومان فعال است.</p>
    @endif
    <form method="POST" action="{{ route('interns.update', $intern) }}">
        @csrf @method('PUT')
        @include('interns._form')
        <div class="sms-actions">
            <button class="btn btn-primary" type="submit">ذخیره تغییرات</button>
            <a class="btn btn-ghost" href="{{ route('interns.index') }}">انصراف</a>
        </div>
    </form>
    <form method="POST" action="{{ route('interns.welcome-sms', $intern) }}" style="margin-top:8px;">
        @csrf
        <button class="btn btn-secondary" type="submit">ارسال مجدد پیامک خوش‌آمدگویی</button>
    </form>
</div>
@endsection
