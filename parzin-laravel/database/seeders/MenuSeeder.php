<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $header = [
            ['label' => 'خانه', 'url' => '/', 'style' => 'regular', 'sort_order' => 1],
            ['label' => 'محصولات', 'url' => '/p/products', 'style' => 'regular', 'sort_order' => 2],
            ['label' => 'خدمات', 'url' => '/p/services', 'style' => 'regular', 'sort_order' => 3],
            ['label' => 'پروژه‌ها', 'url' => '/p/projects', 'style' => 'regular', 'sort_order' => 4],
            ['label' => 'بلاگ', 'url' => '/blog', 'style' => 'fancy', 'sort_order' => 5],
            ['label' => 'سفارش و استعلام', 'url' => '/quote', 'style' => 'cta', 'sort_order' => 6],
            ['label' => 'درباره ما', 'url' => '/about', 'style' => 'regular', 'sort_order' => 7],
        ];

        $footer = [
            ['label' => 'محصولات', 'url' => '/p/products', 'style' => 'regular', 'sort_order' => 1],
            ['label' => 'خدمات', 'url' => '/p/services', 'style' => 'regular', 'sort_order' => 2],
            ['label' => 'پروژه‌ها', 'url' => '/p/projects', 'style' => 'regular', 'sort_order' => 3],
            ['label' => 'بلاگ', 'url' => '/blog', 'style' => 'regular', 'sort_order' => 4],
            ['label' => 'سفارش و استعلام', 'url' => '/quote', 'style' => 'cta', 'sort_order' => 5],
            ['label' => 'درباره ما', 'url' => '/about', 'style' => 'regular', 'sort_order' => 6],
            ['label' => 'حریم خصوصی', 'url' => '/p/privacy', 'style' => 'regular', 'sort_order' => 7],
            ['label' => 'شرایط استفاده', 'url' => '/p/terms', 'style' => 'regular', 'sort_order' => 8],
        ];

        if (Menu::query()->count() === 0) {
            foreach ($header as $row) {
                Menu::query()->create($row + ['location' => 'header', 'is_active' => true]);
            }
            foreach ($footer as $row) {
                Menu::query()->create($row + ['location' => 'footer', 'is_active' => true]);
            }
        }

        Menu::query()->where('url', '/#quote')->update(['url' => '/quote']);

        Setting::many([
            'footer_about' => Setting::get('footer_about') ?: 'گروه تولیدی و بازرگانی پرزین؛ تولید و تأمین محصولات آلومینیومی با کیفیت برای پروژه‌های ساختمانی و صنعتی.',
            'footer_copyright' => Setting::get('footer_copyright') ?: '© گروه تولیدی و بازرگانی پرزین — تمامی حقوق محفوظ است.',
            'footer_disclaimer' => Setting::get('footer_disclaimer') ?: 'اطلاعات محصولات و قیمت‌ها به‌روزرسانی می‌شوند؛ برای استعلام دقیق با ما تماس بگیرید.',
            'cta_text' => Setting::get('cta_text') ?: 'سفارش و استعلام',
            'show_phone_in_header' => Setting::get('show_phone_in_header') ?: '1',
            'whatsapp' => Setting::get('whatsapp') ?: '',
            'instagram' => Setting::get('instagram') ?: '',
            'telegram' => Setting::get('telegram') ?: '',
            'linkedin' => Setting::get('linkedin') ?: '',
            'mobile' => Setting::get('mobile') ?: '',
            'phone' => Setting::get('phone') ?: '',
            'email' => Setting::get('email') ?: 'info@parzin.ir',
        ]);
    }
}
