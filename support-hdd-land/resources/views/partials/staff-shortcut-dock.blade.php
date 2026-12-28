{{-- نوار میانبر شخصی (آیکونی) — سمت راست صفحه --}}
@php
    $dockUser = auth()->user();
    $dockEnabled = $dockUser->ui_shortcuts_enabled !== false;
    $dockHasSave = \Illuminate\Support\Facades\Route::has('profile.shortcuts');
    $dockItems = $dockHasSave ? \App\Support\StaffShortcutDock::forUser($dockUser) : [];
    $dockCatalog = $dockHasSave ? \App\Support\StaffShortcutDock::catalog($dockUser) : [];
    $dockIds = collect($dockItems)->pluck('id')->all();
    $dockSaveUrl = $dockHasSave ? route('profile.shortcuts') : '';
@endphp
@if($dockHasSave)
<aside class="sc-dock {{ $dockEnabled ? '' : 'is-off' }}" id="staff-shortcut-dock" aria-label="میانبرهای کارمند"
       data-sc-dock
       data-save-url="{{ $dockSaveUrl }}"
       data-max="{{ \App\Support\StaffShortcutDock::MAX }}"
       data-enabled="{{ $dockEnabled ? '1' : '0' }}"
       @if(! $dockEnabled) hidden @endif>
    <div class="sc-dock-rail" data-sc-rail>
        @foreach($dockItems as $item)
            <a href="{{ $item['url'] }}"
               class="sc-dock-btn tone-{{ $item['tone'] }} {{ !empty($item['active']) ? 'is-on' : '' }}"
               data-sc-id="{{ $item['id'] }}"
               title="{{ $item['label'] }}{{ $item['hint'] !== '' ? ' — '.$item['hint'] : '' }}">
                <span class="sc-dock-ico">{{ $item['mark'] }}</span>
                <span class="sc-dock-lbl">{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" class="sc-dock-btn sc-dock-edit" data-sc-open-editor title="افزودن / حذف / ویرایش میانبر">
            <span class="sc-dock-ico">＋</span>
            <span class="sc-dock-lbl">ویرایش</span>
        </button>
    </div>
</aside>

<div class="sc-dock-editor" id="staff-shortcut-editor" hidden data-sc-editor>
    <div class="sc-dock-editor-backdrop" data-sc-close-editor></div>
    <div class="sc-dock-editor-panel" role="dialog" aria-label="ویرایش میانبرها">
        <div class="sc-dock-editor-head">
            <div>
                <strong>میانبرهای من</strong>
                <div class="muted" style="font-size:11px;">
                    افزودن، حذف، تغییر نام و جابه‌جایی · حداکثر
                    <span data-sc-count>{{ count($dockIds) }}</span>/{{ \App\Support\StaffShortcutDock::MAX }}
                </div>
            </div>
            <button type="button" class="btn btn-ghost" data-sc-close-editor>بستن</button>
        </div>

        <div class="sc-dock-search-bar">
            <input type="search" class="sc-dock-search-input" data-sc-filter placeholder="جستجوی منو برای افزودن..." autocomplete="off">
        </div>

        <div class="sc-dock-editor-body">
            <div class="sc-dock-section-label">میانبرهای فعال — ویرایش نام، ترتیب و حذف</div>
            <div class="sc-dock-pinned" data-sc-pinned>
                @foreach($dockItems as $item)
                    <div class="sc-dock-pin-row"
                         data-sc-pin-row
                         data-sc-id="{{ $item['id'] }}"
                         data-default-label="{{ $item['default_label'] ?? $item['label'] }}"
                         data-mark="{{ $item['mark'] }}"
                         data-tone="{{ $item['tone'] }}">
                        <span class="sc-dock-ico tone-{{ $item['tone'] }}">{{ $item['mark'] }}</span>
                        <input type="text"
                               class="sc-dock-pin-label"
                               data-sc-label
                               maxlength="40"
                               value="{{ $item['label'] }}"
                               aria-label="نام میانبر {{ $item['default_label'] ?? $item['label'] }}">
                        <div class="sc-dock-pin-actions">
                            <button type="button" class="btn btn-ghost" data-sc-move="-1" title="بالا">↑</button>
                            <button type="button" class="btn btn-ghost" data-sc-move="1" title="پایین">↓</button>
                            <button type="button" class="btn btn-ghost" data-sc-remove title="حذف میانبر">حذف</button>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="muted sc-dock-empty" data-sc-empty @if(count($dockItems)) hidden @endif>هنوز میانبری ندارید. از فهرست پایین اضافه کنید.</div>

            <div class="sc-dock-section-label">افزودن از منوها</div>
            <div class="sc-dock-catalog" data-sc-catalog>
                @foreach($dockCatalog as $row)
                    @php $pinned = in_array($row['id'], $dockIds, true); @endphp
                    <label class="sc-dock-cat-item {{ $pinned ? 'is-on' : '' }}"
                           data-sc-row
                           data-sc-id="{{ $row['id'] }}"
                           data-default-label="{{ $row['label'] }}"
                           data-mark="{{ $row['mark'] }}"
                           data-tone="{{ $row['tone'] }}"
                           data-menu-label="{{ $row['label'] }} {{ $row['group'] }} {{ $row['hint'] }}">
                        <input type="checkbox"
                               class="sc-dock-row-check"
                               data-sc-pin
                               value="{{ $row['id'] }}"
                               {{ $pinned ? 'checked' : '' }}
                               aria-label="نمایش {{ $row['label'] }} در میانبر">
                        <span class="sc-dock-ico tone-{{ $row['tone'] }}">{{ $row['mark'] }}</span>
                        <span class="sc-dock-cat-text">
                            <strong>{{ $row['label'] }}</strong>
                            <small>{{ $row['group'] }}@if($row['hint'] !== '') — {{ $row['hint'] }}@endif</small>
                        </span>
                        <span class="sc-dock-row-switch" aria-hidden="true">
                            <span class="sc-dock-row-knob"></span>
                            <span class="sc-dock-row-on">ON</span>
                            <span class="sc-dock-row-off">OFF</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="sc-dock-editor-foot">
            <button type="button" class="btn btn-ghost" data-sc-reset>بازگشت به پیش‌فرض</button>
            <button type="button" class="btn btn-primary" data-sc-save>ذخیره میانبرها</button>
        </div>
    </div>
</div>
@endif
