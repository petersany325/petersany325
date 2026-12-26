@php
  $webGroups = $webGroups ?? (class_exists(\App\Support\StudioProductMenus::class) ? \App\Support\StudioProductMenus::webAccountingNav() : []);
@endphp
<section class="ag-page">
  <div class="ag-wrap">
    <p class="ag-kicker">حسابداری وب · تعمیرگاه</p>
    <h1>حسابداری وب و مدیریت تعمیرگاه</h1>
    <p class="ag-lead ag-lead--wide">این صفحه دفتر تحت وب تعمیرگاه است: پذیرش، ارجاع، قبض، انبار و کارتابل مشتری. حسابداری HDD Land برای ۱۱ برنامه نسخهٔ وب جدا دارد و همان دفتر ویندوزی را در مرورگر نشان می‌دهد.</p>
    <div class="ag-actions">
      <a class="ag-btn ag-btn--on" href="{{ url('/repair-shop') }}">ورود به تعمیرگاه<i>←</i></a>
      <a class="ag-btn ag-btn--line" href="{{ url('/computer-accounting/web') }}">حسابداری تحت وب همهٔ نسخه‌ها</a>
    </div>
    <p class="ag-note">قبض آنلاین تعمیرگاه جدا از نسخهٔ وب حسابداری HDD Land است. دادهٔ این دو با هم قاطی نمی‌شود.</p>
  </div>
</section>

<section class="ag-sec" id="ai">
  <div class="ag-wrap">
    <p class="ag-kicker">هوش مصنوعی داخل نرم‌افزار</p>
    <h2>تحلیل قبض و گفتگو آفلاین</h2>
    <p class="ag-lead ag-lead--wide">{{ \App\Support\StudioAccountingCopy::aiNote() }}</p>
    <div class="ag-cards ag-cards--dense">
      @foreach(\App\Support\StudioAccountingCopy::aiMenus() as $row)
        <article class="ag-card">
          <div>
            <b>{{ $row['title'] }}</b>
            <p>{{ $row['text'] }}</p>
          </div>
        </article>
      @endforeach
    </div>
    @if(class_exists(\App\Support\StudioAccountingEditions::class))
      <h2 class="ag-sec-title">منوی تعمیرکاران — الان فعال است</h2>
      <div class="ag-cards ag-cards--dense">
        @foreach(\App\Support\StudioAccountingEditions::technicianMenus() as $row)
          <article class="ag-card">
            <div>
              <b>{{ $row['title'] }}</b>
              <p>{{ $row['text'] }}</p>
            </div>
          </article>
        @endforeach
      </div>
    @endif
  </div>
</section>

@foreach($webGroups as $group)
<section class="ag-sec" id="{{ \Illuminate\Support\Str::slug($group['label'] ?? 'web') }}">
  <div class="ag-wrap">
    <p class="ag-kicker">منوی وب</p>
    <h2>{{ $group['label'] }}</h2>
    <div class="ag-cards ag-cards--dense">
      @foreach(($group['children'] ?? []) as $row)
        <a class="ag-card" href="{{ url($row['url']) }}">
          <div>
            <b>{{ $row['label'] }}</b>
            <p>{{ $row['short'] ?? 'بخش حسابداری وب و تعمیرگاه' }}</p>
            <small>باز کردن منو ←</small>
          </div>
        </a>
      @endforeach
    </div>
  </div>
</section>
@endforeach

<section class="ag-sec ag-sec--last">
  <div class="ag-wrap">
    <p class="ag-kicker">سایر حسابداری‌ها</p>
    <h2>صنوف دیگر روی حسابداری کامپیوتر</h2>
    <p class="ag-lead ag-lead--wide">شرکتی، فروشگاهی، سوپرمارکت، پخش، کافی‌شاپ، رستوران، پیمانکاری، تولیدی، خدماتی و اتوماسیون داخلی در منوی حسابداری کامپیوتر با SQL Server 2022 هستند.</p>
    <div class="ag-actions">
      <a class="ag-btn ag-btn--on" href="{{ url('/computer-accounting') }}">مشاهده حسابداری کامپیوتر<i>←</i></a>
      <a class="ag-btn ag-btn--line" href="{{ url('/contact') }}">تماس و استقرار</a>
    </div>
  </div>
</section>
