@extends('layouts.admin')
@section('title', 'نمایندگان سایت')
@section('content')
@php
  $state = $state ?? ['items' => [], 'apply_enabled' => true, 'apply_note' => ''];
  $edit = is_array($edit ?? null) ? $edit : null;
@endphp
<style>
.ag-adm-agents h1{margin:0 0 .35rem;font-size:1.2rem}
.ag-adm-agents .hint{color:#64748b;font-size:.86rem;margin:0 0 1rem;line-height:1.7}
.ag-adm-agents .card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:.9rem;margin-bottom:.75rem}
.ag-adm-agents .card h2{margin:0 0 .65rem;font-size:.95rem}
.ag-adm-agents label{display:grid;gap:.25rem;font-size:.78rem;font-weight:700;color:#0f172a;margin-bottom:.55rem}
.ag-adm-agents input,.ag-adm-agents textarea{width:100%;border:1px solid #dbe3ef;border-radius:8px;padding:.45rem .6rem;font:inherit;background:#f8fafc}
.ag-adm-agents .row{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.55rem}
.ag-adm-agents table{width:100%;border-collapse:collapse;font-size:.82rem}
.ag-adm-agents th,.ag-adm-agents td{border-bottom:1px solid #e2e8f0;padding:.45rem .3rem;text-align:right;vertical-align:top}
.ag-adm-agents .actions{display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.55rem}
.ag-adm-agents .chk{display:flex;align-items:center;gap:.4rem;font-size:.82rem;font-weight:700}
.ag-adm-agents .id{font-size:.72rem;color:#64748b;dir:ltr}
</style>
<div class="ag-adm-agents">
  <h1>نمایندگان صفحه اول</h1>
  <p class="hint">لیست عمومی در <a href="{{ url('/agents') }}" target="_blank" rel="noopener">/agents</a> و منوی «نمایندگان» نمایش داده می‌شود. رنگ صفحه با پالت تیره استودیو است.</p>

  @if(session('success'))
    <div class="alert alert-success" style="margin-bottom:.8rem">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom:.8rem">{{ session('error') }}</div>
  @endif

  <div class="card">
    <h2>نمایندگان فعال</h2>
    <div style="overflow:auto">
      <table>
        <thead><tr><th>نام</th><th>محل</th><th>تماس</th><th>حوزه</th><th></th></tr></thead>
        <tbody>
          @forelse($state['items'] as $row)
            <tr>
              <td>
                <b>{{ $row['name'] }}</b>
                <div class="id">{{ $row['id'] }}</div>
                @unless(!empty($row['active'])) <span style="color:#be123c">· مخفی</span> @endunless
              </td>
              <td>{{ trim(($row['province'] ?? '').' / '.($row['city'] ?? ''), ' /') }}</td>
              <td dir="ltr">{{ $row['phone'] }}@if(!empty($row['whatsapp']))<br>{{ $row['whatsapp'] }}@endif</td>
              <td>{{ implode('، ', $row['scopes'] ?? []) }}</td>
              <td>
                <a class="btn" href="{{ url('/admin/studio-agents?edit='.$row['id']) }}">ویرایش</a>
                <form method="post" action="{{ url('/admin/studio-agents') }}" style="display:inline">
                  @csrf
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="{{ $row['id'] }}">
                  <button class="btn" type="submit" onclick="return confirm('حذف شود؟')">حذف</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="5">لیست خالی است. نماینده جدید اضافه کنید.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <form class="card" method="post" action="{{ url('/admin/studio-agents') }}" id="agentForm">
    @csrf
    <input type="hidden" name="action" value="upsert">
    <h2>{{ $edit ? 'ویرایش نماینده' : 'افزودن نماینده' }}</h2>
    @if($edit)
      <p class="hint">در حال ویرایش <code>{{ $edit['id'] }}</code> — <a href="{{ url('/admin/studio-agents') }}">انصراف و فرم جدید</a></p>
    @endif
    <div class="row">
      <label>شناسه
        <input name="id" value="{{ old('id', $edit['id'] ?? '') }}" {{ $edit ? 'readonly' : '' }} placeholder="خالی = شناسه خودکار">
      </label>
      <label>نام *
        <input name="name" required maxlength="120" value="{{ old('name', $edit['name'] ?? '') }}">
      </label>
      <label>استان
        <input name="province" maxlength="60" value="{{ old('province', $edit['province'] ?? '') }}">
      </label>
      <label>شهر
        <input name="city" maxlength="60" value="{{ old('city', $edit['city'] ?? '') }}">
      </label>
      <label>تلفن
        <input name="phone" maxlength="40" dir="ltr" value="{{ old('phone', $edit['phone'] ?? '') }}">
      </label>
      <label>واتساپ
        <input name="whatsapp" maxlength="40" dir="ltr" value="{{ old('whatsapp', $edit['whatsapp'] ?? '') }}">
      </label>
      <label>ترتیب
        <input name="sort" type="number" value="{{ old('sort', $edit['sort'] ?? 10) }}">
      </label>
    </div>
    <label>حوزه‌ها (با ویرگول)
      <input name="scopes" placeholder="حسابداری، لایسنس، طراحی سایت" value="{{ old('scopes', isset($edit['scopes']) ? implode('، ', $edit['scopes']) : '') }}">
    </label>
    @php
      $activeChecked = old('active_present') !== null
        ? (string) old('active', '0') === '1'
        : (bool) ($edit['active'] ?? true);
    @endphp
    <input type="hidden" name="active_present" value="1">
    <label class="chk"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($activeChecked)> نمایش در سایت</label>
    <div class="actions">
      <button class="btn btn-primary" type="submit">{{ $edit ? 'ذخیره تغییرات' : 'افزودن نماینده' }}</button>
      <a class="btn" href="{{ url('/agents') }}" target="_blank" rel="noopener">مشاهده صفحه عمومی</a>
    </div>
  </form>

  <form class="card" method="post" action="{{ url('/admin/studio-agents') }}">
    @csrf
    <input type="hidden" name="action" value="save_meta">
    <h2>تنظیمات صفحه</h2>
    <label class="chk"><input type="checkbox" name="apply_enabled" value="1" @checked(!empty($state['apply_enabled']))> نمایش فرم درخواست نمایندگی</label>
    <label>متن معرفی درخواست
      <textarea name="apply_note" rows="3" maxlength="400">{{ $state['apply_note'] ?? '' }}</textarea>
    </label>
    <div class="actions">
      <button class="btn btn-primary" type="submit">ذخیره تنظیمات</button>
    </div>
  </form>
</div>
@endsection
