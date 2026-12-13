@extends('layouts.site')

@section('title', 'سفارش و استعلام | پرزین')
@section('description', 'ثبت سفارش و استعلام قیمت سیستم‌های آلومینیومی پرزین')

@section('content')
<section class="section quote quote-page" id="quote">
  <div class="container quote-grid">
    <div class="quote-copy reveal">
      <p class="eyebrow">سفارش و استعلام</p>
      <h2>سفارش و استعلام قیمت</h2>
      <p>نوع پروژه، متراژ تقریبی و شهر را بنویسید؛ تیم پرزین تماس می‌گیرد.</p>
      @if (session('success'))
        <p style="color:#7ddea0;margin-top:1rem">{{ session('success') }}</p>
      @endif
      @if ($errors->any())
        <p class="error">{{ $errors->first() }}</p>
      @endif
    </div>
    <form class="quote-form reveal" action="{{ route('orders.store') }}" method="post">
      @csrf
      <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hp-field" aria-hidden="true" />
      <label>نام و نام خانوادگی<span class="box-3d"><input class="input-3d" type="text" name="name" required value="{{ old('name') }}" /></span></label>
      <label>شماره تماس<span class="box-3d"><input class="input-3d" type="tel" name="phone" required dir="ltr" value="{{ old('phone') }}" /></span></label>
      <label>نوع درخواست
        <span class="box-3d">
          <select class="input-3d" name="type" required>
            <option value="">انتخاب کنید</option>
            <option @selected(old('type')==='پنجره آلومینیومی')>پنجره آلومینیومی</option>
            <option @selected(old('type')==='درب آلومینیومی')>درب آلومینیومی</option>
            <option @selected(old('type')==='کرتین‌وال / نما')>کرتین‌وال / نما</option>
            <option @selected(old('type')==='شیشه ساختمانی')>شیشه ساختمانی</option>
            <option @selected(old('type')==='سایر')>سایر</option>
          </select>
        </span>
      </label>
      <label>توضیح پروژه<span class="box-3d"><textarea class="input-3d" name="message" rows="4">{{ old('message') }}</textarea></span></label>
      <button class="btn btn-primary btn-block" type="submit">ارسال درخواست</button>
    </form>
  </div>
</section>
@endsection
