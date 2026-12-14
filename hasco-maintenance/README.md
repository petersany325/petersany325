# صفحه موقت تعمیر — هلدینگ هاسکو

صفحهٔ تمام‌صفحه با ویدیوی برند HASCO و متن:

> سایت هلدینگ هاسکو در حال تعمیر میباشد

## بهینه‌سازی سرعت

| فایل | اندازه تقریبی |
| --- | --- |
| `assets/hero.mp4` | ~212 KB (دسکتاپ) |
| `assets/hero.webm` | ~266 KB |
| `assets/hero-mobile.mp4` | ~168 KB |
| `assets/hero-mobile.webm` | ~172 KB |
| `assets/poster.jpg` | ~21 KB |

روی موبایل نسخهٔ سبک‌تر لود می‌شود. فریم ویدیو `16:9` با `object-fit: contain` است تا لوگو برش نخورد.

## استقرار روی هاست

فایل‌ها باید در `public_html/maintenance/` قرار گیرند و قوانین `htaccess-maintenance.snippet` در ابتدای `.htaccess` ریشه اضافه شوند (ادمین وردپرس باز می‌ماند).
