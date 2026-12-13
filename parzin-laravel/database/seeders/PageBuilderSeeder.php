<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageBuilderSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $row) {
            Page::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'title' => $row['title'],
                    'excerpt' => $row['excerpt'],
                    'body' => $row['body'],
                    'blocks' => $row['blocks'],
                    'is_published' => true,
                    'sort_order' => $row['sort_order'],
                ]
            );
        }

        $this->syncMenus();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pages(): array
    {
        return [
            [
                'slug' => 'products',
                'title' => 'محصولات پرزین',
                'excerpt' => 'نمونه صفحه ساز محصولات — متن، تصویر و فیلم قابل ویرایش در پنل.',
                'body' => 'این صفحه با صفحه‌ساز پرزین ساخته شده و از پنل مدیریت قابل ویرایش است.',
                'sort_order' => 10,
                'blocks' => [
                    $this->heading('سیستم‌های آلومینیومی پرزین'),
                    $this->text('نمونه محتوا: پروفیل، شیشه و یراق برای ساختمان مسکونی، اداری و پروژه‌های تجاری. این متن را از «صفحه‌ساز» در پنل ادمین عوض کنید.'),
                    $this->image('/assets/img/project-window-800.webp', 'نمونه پنجره ترمال‌بریک'),
                    $this->text('برای هر محصول می‌توانید بلوک متن، عکس یا ویدیو اضافه کنید.'),
                    $this->video('/assets/img/project-curtain-800.webp', 'نمونه ویدیو / پوستر نما'),
                ],
            ],
            [
                'slug' => 'windows',
                'title' => 'پنجره آلومینیومی',
                'excerpt' => 'نمونه زیرمنوی محصولات.',
                'body' => 'صفحه نمونه پنجره.',
                'sort_order' => 11,
                'blocks' => [
                    $this->heading('پنجره ترمال‌بریک و معمولی'),
                    $this->text('نمونه توضیح: انتخاب سیستم پنجره به عایق حرارتی، ابعاد و نوع بازشو بستگی دارد.'),
                    $this->image('/assets/img/project-window-800.webp', 'نمونه پنجره'),
                ],
            ],
            [
                'slug' => 'doors',
                'title' => 'درب آلومینیومی',
                'excerpt' => 'نمونه زیرمنوی محصولات.',
                'body' => 'صفحه نمونه درب.',
                'sort_order' => 12,
                'blocks' => [
                    $this->heading('درب ورودی و لابی'),
                    $this->text('نمونه توضیح: درب‌های آلومینیومی برای ورودی، لابی و فضاهای داخلی.'),
                    $this->image('/assets/img/project-door-800.webp', 'نمونه درب'),
                ],
            ],
            [
                'slug' => 'curtain-wall',
                'title' => 'کرتین‌وال و نما',
                'excerpt' => 'نمونه زیرمنوی محصولات.',
                'body' => 'صفحه نمونه نما.',
                'sort_order' => 13,
                'blocks' => [
                    $this->heading('نمای شیشه‌ای پیوسته'),
                    $this->text('نمونه توضیح: کرتین‌وال برای نمای ساختمان‌های اداری و تجاری.'),
                    $this->image('/assets/img/project-curtain-800.webp', 'نمونه کرتین‌وال'),
                ],
            ],
            [
                'slug' => 'services',
                'title' => 'خدمات پرزین',
                'excerpt' => 'نمونه صفحه ساز خدمات.',
                'body' => 'خدمات مهندسی، ساخت و نصب.',
                'sort_order' => 20,
                'blocks' => [
                    $this->heading('از طراحی تا نصب'),
                    $this->text('نمونه محتوا: مشاوره، اندازه‌گیری، تولید و نصب سیستم‌های آلومینیومی.'),
                    $this->image('/assets/img/about-1200.webp', 'تولید پرزین'),
                    $this->text('بلوک‌های این صفحه از پنل «صفحه‌ساز» ویرایش می‌شوند.'),
                ],
            ],
            [
                'slug' => 'consulting',
                'title' => 'مشاوره و اندازه‌گیری',
                'excerpt' => 'نمونه زیرمنوی خدمات.',
                'body' => 'صفحه نمونه مشاوره.',
                'sort_order' => 21,
                'blocks' => [
                    $this->heading('مشاوره فنی پروژه'),
                    $this->text('نمونه: بررسی نقشه، ابعاد بازشو و نیاز عایق‌بندی قبل از تولید.'),
                ],
            ],
            [
                'slug' => 'install',
                'title' => 'نصب و تحویل',
                'excerpt' => 'نمونه زیرمنوی خدمات.',
                'body' => 'صفحه نمونه نصب.',
                'sort_order' => 22,
                'blocks' => [
                    $this->heading('نصب در محل'),
                    $this->text('نمونه: نصب، رگلاژ و تحویل نهایی پروژه در محل کارفرما.'),
                ],
            ],
            [
                'slug' => 'projects',
                'title' => 'پروژه‌ها و گالری',
                'excerpt' => 'نمونه صفحه ساز پروژه‌ها.',
                'body' => 'نمونه‌کارها.',
                'sort_order' => 30,
                'blocks' => [
                    $this->heading('نمونه‌کارهای پرزین'),
                    $this->text('این صفحه نمونه گالری است. عکس و فیلم را از صفحه‌ساز اضافه یا عوض کنید.'),
                    $this->image('/assets/img/project-curtain-800.webp', 'نما'),
                    $this->image('/assets/img/project-window-800.webp', 'پنجره'),
                    $this->image('/assets/img/project-door-800.webp', 'درب'),
                ],
            ],
            [
                'slug' => 'about',
                'title' => 'درباره ما و تماس',
                'excerpt' => 'معرفی شرکت، تماس و ساعات کاری — قابل ویرایش در صفحه‌ساز.',
                'body' => 'گروه تولیدی و بازرگانی پرزین.',
                'sort_order' => 40,
                'blocks' => [
                    $this->heading('گروه تولیدی و بازرگانی پرزین'),
                    $this->text('پرزین روی سیستم‌های آلومینیومی متمرکز است؛ از انتخاب پروفیل تا شیشه، یراق و اجرای نما. این متن نمونه است و از پنل صفحه‌ساز ویرایش می‌شود.'),
                    $this->image('/assets/img/about-1200.webp', 'مجموعه پرزین'),
                    $this->heading('تماس با ما'),
                    $this->contact(
                        'info@parzin.ir',
                        'ایران',
                        'شنبه تا پنج‌شنبه · ۸ تا ۱۷',
                        'برای استعلام دقیق نوع پروژه، متراژ تقریبی و شهر را از صفحه سفارش ارسال کنید.'
                    ),
                    $this->text('شماره تلفن و شبکه‌های اجتماعی را از تنظیمات سایت یا همین بلوک تماس به‌روز کنید.'),
                ],
            ],
        ];
    }

    private function syncMenus(): void
    {
        $headerMap = [
            'خانه' => '/',
            'محصولات' => '/p/products',
            'خدمات' => '/p/services',
            'پروژه‌ها' => '/p/projects',
            'بلاگ' => '/blog',
            'سفارش و استعلام' => '/quote',
            'درباره ما' => '/about',
        ];

        foreach ($headerMap as $label => $url) {
            Menu::query()->where('location', 'header')->where('label', $label)->whereNull('parent_id')->update(['url' => $url]);
            Menu::query()->where('location', 'footer')->where('label', $label)->update(['url' => $url]);
        }

        Menu::query()->where('url', '/#about')->update(['url' => '/about']);
        Menu::query()->where('url', '/#products')->update(['url' => '/p/products']);
        Menu::query()->where('url', '/#services')->update(['url' => '/p/services']);
        Menu::query()->where('url', '/#projects')->update(['url' => '/p/projects']);

        $products = Menu::query()->where('location', 'header')->where('label', 'محصولات')->whereNull('parent_id')->first();
        $services = Menu::query()->where('location', 'header')->where('label', 'خدمات')->whereNull('parent_id')->first();

        if ($products) {
            $this->child($products, 'پنجره آلومینیومی', '/p/windows', 1);
            $this->child($products, 'درب آلومینیومی', '/p/doors', 2);
            $this->child($products, 'کرتین‌وال و نما', '/p/curtain-wall', 3);
        }

        if ($services) {
            $this->child($services, 'مشاوره و اندازه‌گیری', '/p/consulting', 1);
            $this->child($services, 'نصب و تحویل', '/p/install', 2);
        }
    }

    private function child(Menu $parent, string $label, string $url, int $order): void
    {
        Menu::query()->updateOrCreate(
            [
                'location' => $parent->location,
                'parent_id' => $parent->id,
                'label' => $label,
            ],
            [
                'url' => $url,
                'style' => 'regular',
                'sort_order' => $order,
                'is_active' => true,
                'open_in_new_tab' => false,
            ]
        );
    }

    /**
     * @return array{type: string, data: array<string, mixed>}
     */
    private function heading(string $text): array
    {
        return ['type' => 'heading', 'data' => ['text' => $text]];
    }

    /**
     * @return array{type: string, data: array<string, mixed>}
     */
    private function text(string $text): array
    {
        return ['type' => 'text', 'data' => ['text' => $text]];
    }

    /**
     * @return array{type: string, data: array<string, mixed>}
     */
    private function image(string $src, string $alt): array
    {
        return ['type' => 'image', 'data' => ['src' => $src, 'alt' => $alt]];
    }

    /**
     * @return array{type: string, data: array<string, mixed>}
     */
    private function video(string $src, string $caption): array
    {
        return ['type' => 'video', 'data' => ['src' => $src, 'caption' => $caption]];
    }

    /**
     * @return array{type: string, data: array<string, mixed>}
     */
    private function contact(string $email, string $address, string $hours, string $note): array
    {
        return [
            'type' => 'contact',
            'data' => [
                'email' => $email,
                'address' => $address,
                'hours' => $hours,
                'note' => $note,
            ],
        ];
    }
}
