@extends('layouts.site')

@section('title', ($mode === 'register' ? 'ثبت‌نام' : 'ورود').' | پرزین')

@section('content')
<section class="auth-panel">
  <p class="eyebrow">{{ $mode === 'register' ? 'حساب مشتری' : 'ورود مشتریان' }}</p>
  <h1>{{ $mode === 'register' ? 'ثبت‌نام' : 'ورود' }}</h1>

  @if ($errors->any())
    <p class="error">{{ $errors->first() }}</p>
  @endif

  @if ($mode === 'register')
    <form method="post" action="{{ route('register.store') }}" class="auth-form">
      @csrf
      <label class="auth-field">نام<input class="auth-input" type="text" name="name" required value="{{ old('name') }}" /></label>
      <label class="auth-field">ایمیل<input class="auth-input" type="email" name="email" required dir="ltr" value="{{ old('email') }}" /></label>
      <label class="auth-field">موبایل<input class="auth-input" type="tel" name="phone" dir="ltr" value="{{ old('phone') }}" /></label>
      <label class="auth-field">رمز عبور<input class="auth-input" type="password" name="password" required minlength="8" /></label>
      <label class="auth-field">تکرار رمز<input class="auth-input" type="password" name="password_confirmation" required minlength="8" /></label>
      <button class="auth-orb" type="submit">ثبت‌نام</button>
    </form>
    <p class="auth-switch">حساب دارید؟ <a href="{{ route('login') }}">ورود</a></p>
  @else
    <form method="post" action="{{ route('login.store') }}" class="auth-form">
      @csrf
      <label class="auth-field">ایمیل<input class="auth-input" type="email" name="email" required dir="ltr" value="{{ old('email') }}" /></label>
      <label class="auth-field">رمز عبور<input class="auth-input" type="password" name="password" required /></label>
      <button class="auth-orb" type="submit">ورود</button>
    </form>
    <p class="auth-switch">حساب ندارید؟ <a href="{{ route('register') }}">ثبت‌نام</a></p>
  @endif
</section>
@endsection
