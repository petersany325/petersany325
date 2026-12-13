@extends('layouts.site')

@section('title', 'حساب من | پرزین')

@section('content')
<section class="auth-panel">
  <p class="eyebrow">مشتری</p>
  <h1>{{ auth()->user()->name }}</h1>
  <p>{{ auth()->user()->email }}</p>
  @if (auth()->user()->phone)
    <p dir="ltr">{{ auth()->user()->phone }}</p>
  @endif
  <a class="btn btn-primary" href="{{ url('/#quote') }}">سفارش و استعلام</a>
</section>
@endsection
