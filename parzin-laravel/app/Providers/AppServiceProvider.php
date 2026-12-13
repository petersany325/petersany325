<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer(['layouts.site', 'site.*'], function ($view) {
            $keys = [
                'site_name', 'site_tagline', 'phone', 'mobile', 'email', 'address', 'hours',
                'about_title', 'about_text', 'hero_lead',
                'footer_about', 'footer_copyright', 'footer_disclaimer',
                'social_instagram', 'social_linkedin', 'social_whatsapp', 'social_telegram',
                'cta_text', 'show_phone_in_header',
            ];
            $siteSettings = [];
            try {
                foreach ($keys as $key) {
                    $siteSettings[$key] = \App\Models\Setting::get($key, '');
                }
            } catch (\Throwable) {
                $siteSettings = array_fill_keys($keys, '');
            }

            $headerMenus = collect();
            $footerMenus = collect();
            try {
                if (Schema::hasTable('menus')) {
                    $headerMenus = \App\Models\Menu::query()->active()->location('header')->orderBy('sort_order')->orderBy('id')->get();
                    $footerMenus = \App\Models\Menu::query()->active()->location('footer')->orderBy('sort_order')->orderBy('id')->get();
                }
            } catch (\Throwable) {
                // installer / pre-migrate
            }

            $view->with([
                'settings' => [
                    'site_name' => $siteSettings['site_name'] ?: 'گروه تولیدی و بازرگانی پرزین',
                    'site_tagline' => $siteSettings['site_tagline'] ?: 'PARZIN Aluminium Systems',
                    'phone' => $siteSettings['phone'],
                    'address' => $siteSettings['address'],
                    'hours' => $siteSettings['hours'],
                    'about_title' => $siteSettings['about_title'],
                    'about_text' => $siteSettings['about_text'],
                    'hero_lead' => $siteSettings['hero_lead'],
                ],
                'siteSettings' => $siteSettings,
                'headerMenus' => $headerMenus,
                'footerMenus' => $footerMenus,
            ]);
        });
    }
}
