@extends('layouts.app')
@section('title', 'ارتقا کارآموز به کارمند | سرزمین هارد')
@section('page_title', 'ارتقا کارآموز به کارمند')
@section('window_title', 'ارتقا کارآموز به کارمند')

@section('content')
<div class="emp-cartable">
    <div class="emp-cartable-hero">
        <div>
            <h2>ارتقا کارآموز به کارمند</h2>
            <p class="lead">درخواست ثبت می‌شود. نقش کارمند، درصد کار و حقوق فقط بعد از تأیید مدیر فعال می‌شوند.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('interns.index') }}">کارتابل کارآموز</a>
    </div>

    @unless($ready)
        <div class="alert alert-error">ستون‌های ارتقا هنوز روی پایگاه داده نیستند. به‌روزرسانی را اجرا کنید تا این صفحه خطا ندهد.</div>
    @endunless

    <div class="panel" style="margin-bottom:12px;">
        <h3 style="margin-top:0;">منتظر تأیید مدیر</h3>
        @forelse($pending as $intern)
            <article class="emp-card" style="margin-bottom:10px;">
                <header class="emp-card-head">
                    <div>
                        <strong>{{ $intern->name }}</strong>
                        <div class="emp-duty">{{ $intern->department ?: 'کارآموز' }} · {{ $intern->promotionLabel() }}</div>
                    </div>
                    <span class="emp-phone" dir="ltr">{{ $intern->phone }}</span>
                </header>
                @if($isAdmin)
                    @php
                        $reuseOld = (string) old('promotion_intern_id') === (string) $intern->id;
                        $roleValue = $reuseOld ? old('promotion_role', $intern->promotion_role ?: 'employee') : ($intern->promotion_role ?: 'employee');
                        $percentValue = $reuseOld ? old('promotion_percent', $intern->promotion_percent ?? 0) : ($intern->promotion_percent ?? 0);
                        $salaryValue = $reuseOld ? old('promotion_salary', $intern->promotion_salary ?? 0) : ($intern->promotion_salary ?? 0);
                    @endphp
                    <form method="POST" action="{{ route('interns.promotion.approve', $intern) }}" class="form-grid" style="grid-template-columns:1fr 1fr 1fr auto;align-items:end;margin-top:8px;">
                        @csrf
                        <input type="hidden" name="promotion_intern_id" value="{{ $intern->id }}">
                        <div>
                            <label>نقش</label>
                            <select name="promotion_role" required>
                                <option value="employee" @selected($roleValue === 'employee')>کارمند</option>
                                <option value="technician" @selected($roleValue === 'technician')>تعمیرکار</option>
                            </select>
                        </div>
                        <div>
                            <label>درصد کار</label>
                            <input type="number" name="promotion_percent" min="0" max="100" required value="{{ $percentValue }}">
                        </div>
                        <div>
                            <label>حقوق ماهانه (تومان)</label>
                            <input type="number" name="promotion_salary" min="0" required value="{{ $salaryValue }}">
                        </div>
                        <div class="actions" style="margin:0;">
                            <button class="btn btn-primary" type="submit">تأیید مدیر</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('interns.promotion.reject', $intern) }}" style="margin-top:6px;">
                        @csrf
                        <button class="btn btn-ghost" type="submit">رد درخواست</button>
                    </form>
                @else
                    <p class="muted">منتظر تأیید مدیر. درصد و حقوق هنوز فعال نیست.</p>
                @endif
            </article>
        @empty
            <p class="muted">درخواست بازی نیست.</p>
        @endforelse
    </div>

    <div class="panel">
        <h3 style="margin-top:0;">سایر کارآموزان</h3>
        <div class="table-wrap">
            <table class="compact-table">
                <thead>
                <tr><th>نام</th><th>وضعیت</th><th>درصد</th><th>حقوق</th><th></th></tr>
                </thead>
                <tbody>
                @forelse($others as $intern)
                    <tr>
                        <td>{{ $intern->name }}</td>
                        <td>{{ $intern->promotionLabel() }}</td>
                        <td>{{ ($intern->promotion_status ?? '') === 'approved' ? ($intern->promotion_percent.'٪') : '—' }}</td>
                        <td>{{ ($intern->promotion_status ?? '') === 'approved' ? number_format((int) $intern->promotion_salary) : '—' }}</td>
                        <td>
                            @if($ready && ($intern->promotion_status ?? 'none') !== 'pending' && ($intern->promotion_status ?? 'none') !== 'approved')
                                <form method="POST" action="{{ route('interns.promotion.request', $intern) }}">
                                    @csrf
                                    <button class="btn btn-secondary" type="submit">درخواست ارتقا</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">کارآموزی نیست.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
