@php
  $faqs = \App\Support\StudioComputerMenu::migrationFaqs();
  $faqLd = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
  foreach ($faqs as $faq) {
      $faqLd['mainEntity'][] = [
          '@type' => 'Question',
          'name' => $faq['q'],
          'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
      ];
  }
  $steps = [
      ['انتخاب فایل', 'نرم‌افزار مبدأ را انتخاب می‌کنیم (یا خودکار تشخیص داده می‌شود) و فایل ‎.bak‎ را می‌دهیم.'],
      ['تشخیص نسخهٔ SQL', 'فقط سربرگ فایل خوانده می‌شود. پشتیبان SQL Server 2008 به بعد مستقیم بازیابی می‌شود.'],
      ['بازیابی در پایگاه موقت', 'چند فایل در صف قرار می‌گیرد و هر کدام در یک پایگاه موقت جدا بازیابی می‌شود.'],
      ['تشخیص برنامهٔ مبدأ', 'برنامهٔ قبلی از «اثر انگشت» جدول‌ها و ستون‌ها شناخته می‌شود، فقط با خواندن.'],
      ['نگاشت', 'حساب‌ها، اشخاص و کالاهای قدیمی با نمونهٔ ۵ ردیف به حسابداری HDD Land نگاشت و در صورت نیاز اصلاح می‌شوند. نگاشت برای فایل بعدی همان برنامه ذخیره می‌شود.'],
      ['پیش‌نمایش و تطبیق', 'ورود کامل یک بار به‌صورت آزمایشی و بدون ثبت انجام می‌شود و مانده‌ها با برنامهٔ قبلی تطبیق داده می‌شوند.'],
      ['تأیید نهایی', 'فقط وقتی پیش‌نمایش بدون اختلاف باشد. پیش از ثبت از پایگاه مقصد پشتیبان گرفته می‌شود.'],
      ['گزارش و تحویل', 'گزارش ورود و پشتیبان تحویل به مشتری تهیه می‌شود؛ پشتیبان با رمز و آزمایش سلامت است.'],
  ];
  $moved = [
      ['حساب‌ها', 'گروه، کل و معین، با ماهیت حساب؛ به کدینگ حسابداری HDD Land'],
      ['اشخاص و تفصیلی‌ها', 'با همهٔ مشخصات و نقش‌ها (خریدار، فروشنده، کارمند، بازاریاب). مقداری که با فیلد هم‌نامش جور نباشد هم با برچسب در توضیحات شخص می‌ماند و چیزی گم نمی‌شود.'],
      ['بانک‌ها و دسته‌چک‌ها', 'با بازهٔ سریال دسته‌چک'],
      ['کالاها و گروه کالا', 'گروه درختی، واحد، بارکد، قیمت فروش و خرید، خدمت یا کالا'],
      ['انبارها', 'انبارهای برنامهٔ قبلی'],
      ['اسناد حسابداری', 'با افتتاحیه، اختتامیه و بستن حساب‌های موقت. شمارهٔ سند قبلی به‌عنوان شمارهٔ عطف می‌ماند.'],
      ['فاکتورها', 'فروش، خرید، برگشت‌ها و پیش‌فاکتور، با سررسید، بازاریاب و نحوهٔ تسویه'],
      ['اسناد انبار', 'رسید و حوالهٔ انبار'],
      ['چک‌ها', 'دریافتی و پرداختی، با سررسید؛ تاریخ‌های نامعتبر یا غیرعادی گزارش می‌شوند'],
  ];
@endphp
<section class="ag-page">
  <div class="ag-wrap">
    <p class="ag-crumb">
      <a href="{{ url('/computer-accounting') }}">حسابداری کامپیوتر</a>
      <span>/</span>
      <span>مهاجرت داده</span>
    </p>
    <p class="ag-kicker">خدمات حسابداری HDD Land · مهاجرت داده</p>
    <h1>{{ \App\Support\StudioSiteContent::editionForSite('data-migration')['title'] }}؛ {{ \App\Support\StudioSiteContent::editionForSite('data-migration')['tagline'] }}</h1>
    <p class="ag-lead ag-lead--wide">{{ \App\Support\StudioSiteContent::editionForSite('data-migration')['intro'] }}</p>
    <div class="ag-actions">
      <a class="ag-btn ag-btn--on" href="{{ url('/contact') }}">درخواست مهاجرت<i>←</i></a>
      <a class="ag-btn ag-btn--line" href="#steps">مراحل مهاجرت</a>
    </div>
    <p class="ag-note">پایگاه قدیمی فقط خواندنی · تطبیق ریال به ریال · همه یا هیچ</p>
    <figure class="ag-shot-ph"><span>مهاجرت داده به حسابداری HDD Land</span></figure>
  </div>
</section>

<section class="ag-sec" id="safety">
  <div class="ag-wrap">
    <h2>سه قول ایمنی</h2>
    <div class="ag-cards">
      <article class="ag-card"><div><b>به پایگاه قدیمی دست نمی‌زنیم</b><p>فایل پشتیبان در یک پایگاه موقت جدا بازیابی می‌شود و فقط خوانده می‌شود.</p></div></article>
      <article class="ag-card"><div><b>شرکت تازه، جدا از پایگاه فعلی</b><p>داده همیشه در یک پایگاه شرکت تازه و جدا وارد می‌شود، هرگز در پایگاهی که الان با آن کار می‌کنید.</p></div></article>
      <article class="ag-card"><div><b>همه یا هیچ</b><p>اول پیش‌نمایش آزمایشی بدون ثبت انجام می‌شود. ثبت نهایی فقط با تطبیق بدون اختلاف و تأیید صریح انجام می‌شود. پیش از آن هم پشتیبان گرفته می‌شود. هر اختلاف یعنی همه‌چیز برمی‌گردد.</p></div></article>
    </div>
  </div>
</section>

<section class="ag-sec" id="steps">
  <div class="ag-wrap">
    <h2>هشت مرحلهٔ مهاجرت</h2>
    <ol class="dm-steps">
      @foreach($steps as $i => $step)
        <li><span class="dm-n">{{ ['۱','۲','۳','۴','۵','۶','۷','۸'][$i] }}</span><b>{{ $step[0] }}</b><p>{{ $step[1] }}</p></li>
      @endforeach
    </ol>
    <p class="ag-note">فایل SQL Server 2000 و 2005 اول روی یک سرور میانی بازیابی و دوباره پشتیبان‌گیری می‌شود.</p>
    <figure class="ag-shot-ph"><span>نگاشت اطلاعات نرم‌افزار قبلی</span></figure>
    <figure class="ag-shot-ph"><span>تطبیق مانده‌ها پس از مهاجرت</span></figure>
  </div>
</section>

<section class="ag-sec" id="sources">
  <div class="ag-wrap">
    <h2>از کدام نرم‌افزار؟</h2>
    <p class="ag-note">پشتیبانی از هر برنامهٔ قدیمی پیش از شروع بررسی می‌شود.</p>
    <p class="dm-label">آماده</p>
    <div class="dm-badges">
      <span class="is-ready">هلو</span>
      <span class="is-ready">آرتا</span>
      <span class="is-ready">پیو</span>
    </div>
    <p class="dm-label">پس از دریافت یک نمونه بکاپ</p>
    <div class="dm-badges">
      @foreach(['سپیدار','پیشگامان','محک','همکاران سیستم (راهکاران)','تدبیر','پارمیس','پارسیان','رافع','چرتکه','فرداد','معین','قیاس','آرپا','پیشران','دشت','شایگان','آسان','سایر نرم‌افزارها'] as $name)
        <span>{{ $name }}</span>
      @endforeach
    </div>
    <p class="ag-lead">برای نرم‌افزارهای گروه دوم، با دریافت یک نمونه فایل پشتیبان، ورودکنندهٔ آن ساخته می‌شود. «تشخیص خودکار» هم اگر ساختار پایگاه به یکی از برنامه‌های آماده شبیه باشد، آن را می‌شناسد. اگر نرم‌افزاری که انتخاب کرده‌اید با ساختار پایگاه جور نباشد، برنامه هشدار می‌دهد.</p>
  </div>
</section>

<section class="ag-sec" id="moved">
  <div class="ag-wrap">
    <h2>چه چیزهایی منتقل می‌شود</h2>
    <div class="ag-table-wrap">
      <table class="ag-cmp ag-cmp--two">
        <thead><tr><th>داده</th><th>توضیح</th></tr></thead>
        <tbody>
          @foreach($moved as $row)
            <tr><th>{{ $row[0] }}</th><td>{{ $row[1] }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <p class="ag-lead">کدها و شماره‌ها طبق کدینگ حسابداری HDD Land از نو ساخته می‌شوند. کد و شمارهٔ برنامهٔ قبلی هم برای جست‌وجو نگه داشته می‌شود و اجرای دوباره چیزی را تکراری نمی‌کند.</p>
  </div>
</section>

<section class="ag-sec" id="after">
  <div class="ag-wrap">
    <h2>پس از مهاجرت</h2>
    <ul class="ag-list">
      <li><b>سوابق مهاجرت:</b> هر پیش‌نمایش، ورود نهایی و بازگردانی با جمع بدهکار، جمع بستانکار، اختلاف و پشتیبان پیش از ثبت ثبت می‌شود و گزارش متنی کامل دارد.</li>
      <li><b>بایگانی برنامهٔ قبلی:</b> جدول‌های برنامهٔ قبلی عیناً و فقط‌خواندنی در پایگاه شرکت می‌مانند. چیزی که در حسابداری HDD Land معادل ندارد را آنجا می‌بینید، جست‌وجو می‌کنید و خروجی Excel می‌گیرید.</li>
      <li><b>پشتیبان تحویل:</b> با رمز اختیاری (دست‌کم ۸ نویسه) و آزمایش سلامت پشتیبان (بازیابی آزمایشی و DBCC CHECKDB).</li>
      <li><b>کار با دفاتر:</b> هنگام ورود به برنامه، شرکت تازه را انتخاب می‌کنید و با هر نسخهٔ حسابداری HDD Land که انتخاب کرده‌اید ادامه می‌دهید.</li>
    </ul>
    <figure class="ag-shot-ph"><span>سوابق مهاجرت داده</span></figure>
    <figure class="ag-shot-ph"><span>بایگانی برنامهٔ حسابداری قبلی</span></figure>
  </div>
</section>

<section class="ag-sec" id="excel">
  <div class="ag-wrap">
    <h2>نرم‌افزار قبلی ندارید یا اطلاعاتتان در Excel است؟</h2>
    <p class="ag-lead ag-lead--wide">در همهٔ نسخه‌های حسابداری HDD Land می‌شود اشخاص و کالاها را از فایل CSV یک‌جا وارد کرد. سندهای حسابداری را هم می‌شود از Excel به‌صورت پیش‌نویس یا قطعی وارد کرد. هر سند جدا و همه یا هیچ ثبت می‌شود و سند ناتراز اصلاً وارد نمی‌شود.</p>
  </div>
</section>

<section class="ag-sec" id="faq">
  <div class="ag-wrap">
    <h2>پرسش‌های رایج</h2>
    <ul class="ag-steps" style="grid-template-columns:1fr">
      @foreach($faqs as $row)
        <li><b>{{ $row['q'] }}</b><p>{{ $row['a'] }}</p></li>
      @endforeach
    </ul>
  </div>
</section>
<script type="application/ld+json">{!! json_encode($faqLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

@include('studio::accounting-source', ['siteSlug' => 'data-migration'])

<section class="ag-sec ag-sec--last" id="demo">
  <div class="ag-wrap">
    <h2>فایل پشتیبان نرم‌افزار قبلی‌تان را بفرستید تا پیش‌نمایش تطبیق را ببینید.</h2>
    <div class="ag-actions">
      <a class="ag-btn ag-btn--on" href="{{ url('/contact') }}">درخواست مهاجرت<i>←</i></a>
      <a class="ag-btn ag-btn--line" href="{{ url('/computer-accounting') }}">انتخاب نسخهٔ حسابداری</a>
    </div>
  </div>
</section>
