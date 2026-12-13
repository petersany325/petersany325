<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        Setting::many([
            'site_name' => Setting::get('site_name') ?: 'گروه تولیدی و بازرگانی پرزین',
            'site_tagline' => Setting::get('site_tagline') ?: 'آلومینیوم · تولید · بازرگانی',
            'phone' => Setting::get('phone') ?: '',
            'address' => Setting::get('address') ?: 'ایران',
            'hours' => Setting::get('hours') ?: 'شنبه تا پنج‌شنبه · ۸ تا ۱۷',
            'about_title' => Setting::get('about_title') ?: 'پرزین؛ تولید و تأمین آلومینیوم با استاندارد صنعتی',
            'about_text' => Setting::get('about_text') ?: 'گروه تولیدی و بازرگانی پرزین با تمرکز بر محصولات آلومینیومی، از طراحی و تولید تا تأمین و پشتیبانی پروژه، همراه کسب‌وکارها و پروژه‌های ساختمانی است.',
            'hero_lead' => Setting::get('hero_lead') ?: 'تولید و بازرگانی محصولات آلومینیومی برای صنعت، ساختمان و پروژه‌های تخصصی — با کیفیت پایدار و پاسخگویی سریع.',
        ]);

        if (Service::query()->count() === 0) {
            foreach ([
                ['sort_order' => 1, 'title' => 'پروفیل آلومینیوم', 'description' => 'تولید و تأمین پروفیل‌های آلومینیومی استاندارد و سفارشی برای ساختمان و صنعت.'],
                ['sort_order' => 2, 'title' => 'ورق و صفحه آلومینیوم', 'description' => 'ورق، صفحه و کویل آلومینیومی در آلیاژها و ضخامت‌های متنوع.'],
                ['sort_order' => 3, 'title' => 'مقاطع صنعتی', 'description' => 'مقاطع و قطعات آلومینیومی برای خطوط تولید، ماشین‌سازی و سازه‌های سبک.'],
                ['sort_order' => 4, 'title' => 'نما و درب و پنجره', 'description' => 'سیستم‌های نما، درب و پنجره آلومینیومی با تمرکز بر دوام و زیبایی.'],
                ['sort_order' => 5, 'title' => 'خدمات برش و ماشین‌کاری', 'description' => 'برش، سوراخ‌کاری و آماده‌سازی قطعات آلومینیومی مطابق نقشه پروژه.'],
                ['sort_order' => 6, 'title' => 'مشاوره و استعلام پروژه', 'description' => 'مشاوره فنی، برآورد مقدار و استعلام قیمت برای پروژه‌های ساختمانی و صنعتی.'],
            ] as $row) {
                Service::query()->create($row + ['is_active' => true]);
            }
        }

        if (TeamMember::query()->count() === 0) {
            foreach ([
                ['name' => 'واحد فروش', 'role' => 'فروش و استعلام', 'bio' => 'پاسخگویی به سفارش‌ها و استعلام قیمت محصولات آلومینیومی.'],
                ['name' => 'واحد فنی', 'role' => 'مشاوره فنی', 'bio' => 'راهنمایی انتخاب آلیاژ، مقطع و مشخصات فنی پروژه.'],
                ['name' => 'واحد تولید', 'role' => 'تولید و کنترل کیفیت', 'bio' => 'نظارت بر تولید و تطبیق با استانداردهای کیفی پرزین.'],
            ] as $i => $row) {
                TeamMember::query()->create($row + ['sort_order' => $i + 1, 'is_active' => true]);
            }
        }

        if (Faq::query()->count() === 0) {
            foreach ([
                ['question' => 'چطور استعلام قیمت بگیرم؟', 'answer' => 'از بخش سفارش و استعلام مشخصات محصول یا پروژه را ارسال کنید؛ تیم فروش در کوتاه‌ترین زمان پاسخ می‌دهد.', 'category' => 'عمومی'],
                ['question' => 'آیا تولید سفارشی انجام می‌دهید؟', 'answer' => 'بله، برای مقاطع و پروفیل‌های سفارشی پس از بررسی نقشه و تیراژ امکان‌سنجی می‌شود.', 'category' => 'تولید'],
                ['question' => 'حداقل سفارش چقدر است؟', 'answer' => 'بسته به نوع محصول متفاوت است؛ در استعلام، حداقل مقدار و زمان تحویل اعلام می‌شود.', 'category' => 'سفارش'],
                ['question' => 'ارسال به شهرستان دارید؟', 'answer' => 'بله، ارسال به سراسر کشور با هماهنگی واحد لجستیک انجام می‌شود.', 'category' => 'عمومی'],
            ] as $i => $row) {
                Faq::query()->create($row + ['sort_order' => $i + 1, 'is_active' => true]);
            }
        }

        if (Testimonial::query()->count() === 0) {
            foreach ([
                ['client_name' => 'شرکت ساختمانی آریا', 'client_role' => 'پروژه نما', 'content' => 'تأمین پروفیل و هماهنگی تحویل دقیق و حرفه‌ای بود.', 'rating' => 5],
                ['client_name' => 'کارخانه صنعتی پارس', 'client_role' => 'مقاطع صنعتی', 'content' => 'کیفیت مقاطع و پاسخگویی فنی پرزین قابل اتکا بود.', 'rating' => 5],
                ['client_name' => 'مجتمع تجاری نور', 'client_role' => 'درب و پنجره', 'content' => 'از استعلام تا نصب، پشتیبانی منظم داشتیم.', 'rating' => 5],
            ] as $i => $row) {
                Testimonial::query()->create($row + ['sort_order' => $i + 1, 'is_active' => true]);
            }
        }

        if (Post::query()->count() === 0) {
            foreach ([
                ['title' => 'چطور پروفیل آلومینیوم مناسب پروژه را انتخاب کنیم؟', 'excerpt' => 'نکات کوتاه درباره آلیاژ، مقطع و کاربرد ساختمانی و صنعتی.', 'body' => "انتخاب پروفیل به بار، شرایط محیطی و نوع اتصال بستگی دارد.\n\nمشخصات فنی را قبل از سفارش با واحد فنی مرور کنید."],
                ['title' => 'مزایای ورق آلومینیوم در نمای ساختمان', 'excerpt' => 'سبکی، دوام و ظاهر مدرن برای نماهای امروزی.', 'body' => "ورق آلومینیوم وزن سازه را کم می‌کند و در برابر خوردگی مقاوم است.\n\nپرداخت سطح و پوشش مناسب عمر مفید را افزایش می‌دهد."],
                ['title' => 'راهنمای استعلام و سفارش از پرزین', 'excerpt' => 'چه اطلاعاتی برای برآورد دقیق لازم است.', 'body' => "نوع محصول، ابعاد، تیراژ و محل تحویل را در استعلام ذکر کنید.\n\nهرچه مشخصات کامل‌تر باشد، پاسخ قیمت دقیق‌تر خواهد بود."],
            ] as $i => $row) {
                Post::query()->create($row + [
                    'slug' => 'post-'.($i + 1),
                    'is_published' => true,
                    'published_at' => now()->subDays(3 - $i),
                ]);
            }
        }

        if (Page::query()->count() === 0) {
            Page::query()->create([
                'title' => 'حریم خصوصی',
                'slug' => 'privacy',
                'body' => 'اطلاعات تماس و سفارش شما محرمانه نگهداری می‌شود و فقط برای ارائه خدمات پرزین استفاده خواهد شد.',
                'is_published' => true,
                'sort_order' => 1,
            ]);
            Page::query()->create([
                'title' => 'شرایط استفاده',
                'slug' => 'terms',
                'body' => 'محتوای سایت جنبه اطلاع‌رسانی دارد؛ مشخصات نهایی محصولات در استعلام و قرارداد تأیید می‌شود.',
                'is_published' => true,
                'sort_order' => 2,
            ]);
        }
    }
}
