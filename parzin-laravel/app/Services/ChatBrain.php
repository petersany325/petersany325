<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;

final class ChatBrain
{
    public static function welcome(): string
    {
        $brand = Setting::get('site_name', 'گروه تولیدی و بازرگانی پرزین') ?: 'پرزین';

        return 'سلام، من دستیار هوشمند '.$brand.' هستم. درباره پنجره، درب، کرتین‌وال، نصب، قیمت یا تماس بپرسید تا راهنمایی کنم.';
    }

    public static function reply(string $message, string $name = 'مهمان'): string
    {
        $q = self::normalize($message);
        if ($q === '') {
            return self::welcome();
        }

        if (self::isGreeting($q)) {
            return 'سلام '.$name.' عزیز. من دستیار هوشمند پرزین هستم. محصول یا خدمت موردنظر را بگویید.';
        }

        if (self::hasAny($q, ['قیمت', 'استعلام', 'سفارش', 'هزینه', 'پیش فاکتور', 'پیشفاکتور'])) {
            return 'برای برآورد قیمت، نوع محصول، ابعاد تقریبی، شهر و تیراژ را در صفحه سفارش بنویسید: /quote — یا همین‌جا مشخصات را بفرستید تا تیم فروش ادامه دهد.';
        }

        if (self::hasAny($q, ['تلفن', 'موبایل', 'ایمیل', 'آدرس', 'تماس', 'واتساپ'])) {
            return self::contactReply();
        }

        if (self::hasAny($q, ['ساعت', 'کاری', 'باز'])) {
            $hours = Setting::get('hours', 'شنبه تا پنج‌شنبه ۸ تا ۱۷');

            return 'ساعات کاری: '.($hours ?: 'شنبه تا پنج‌شنبه ۸ تا ۱۷').'. برای هماهنگی حضوری از /quote یا تماس استفاده کنید.';
        }

        if (self::hasAny($q, ['درباره', 'شرکت', 'کارخانه', 'پرزین'])) {
            $about = trim((string) Setting::get('about_text', ''));
            if ($about !== '') {
                return mb_substr($about, 0, 280).(mb_strlen($about) > 280 ? '…' : '').' جزئیات بیشتر در /about';
            }

            return 'گروه تولیدی و بازرگانی پرزین سیستم‌های آلومینیومی (پنجره، درب، کرتین‌وال) تولید و تأمین می‌کند. صفحه درباره ما: /about';
        }

        if (self::hasAny($q, ['پنجره', 'ترمال', 'upvc', 'یو پی وی سی'])) {
            return 'پنجره‌های آلومینیومی پرزین برای پروژه‌های ساختمانی با مقطع و یراق قابل انتخاب عرضه می‌شود. نمونه و توضیحات: /p/windows — استعلام: /quote';
        }

        if (self::hasAny($q, ['درب', 'ورودی'])) {
            return 'درب‌های آلومینیومی پرزین برای ورودی ساختمان و پروژه‌های تجاری قابل سفارش است. جزئیات: /p/doors — استعلام: /quote';
        }

        if (self::hasAny($q, ['کرتین', 'curtain', 'نما', 'شیشه'])) {
            return 'کرتین‌وال و نمای شیشه‌ای را با مشخصات فنی پروژه بررسی می‌کنیم. صفحه نما: /p/curtain-wall — استعلام: /quote';
        }

        if (self::hasAny($q, ['نصب', 'اجرا', 'پیمان'])) {
            return 'خدمات مشاوره، تولید و نصب توسط تیم پرزین انجام می‌شود. خدمات: /p/services — هماهنگی نصب از /quote';
        }

        $faq = self::bestFaq($q);
        if ($faq !== null) {
            return $faq;
        }

        $pageHit = self::bestPage($q);
        if ($pageHit !== null) {
            return $pageHit;
        }

        $serviceHit = self::bestService($q);
        if ($serviceHit !== null) {
            return $serviceHit;
        }

        return 'پیام شما ثبت شد. اگر محصول (پنجره، درب، کرتین‌وال)، شهر پروژه یا متراژ را بگویید دقیق‌تر راهنمایی می‌کنم. استعلام سریع: /quote';
    }

    private static function contactReply(): string
    {
        $parts = [];
        $phone = Setting::get('phone');
        $mobile = Setting::get('mobile');
        $email = Setting::get('email') ?: 'info@parzin.ir';
        $address = Setting::get('address');
        if (is_string($phone) && $phone !== '') {
            $parts[] = 'تلفن: '.$phone;
        }
        if (is_string($mobile) && $mobile !== '') {
            $parts[] = 'موبایل: '.$mobile;
        }
        $parts[] = 'ایمیل: '.$email;
        if (is_string($address) && $address !== '') {
            $parts[] = 'آدرس: '.$address;
        }

        return implode(' — ', $parts).' — صفحه تماس و معرفی: /about';
    }

    private static function bestFaq(string $q): ?string
    {
        $bestScore = 0;
        $best = null;
        foreach (Faq::query()->where('is_active', true)->get(['question', 'answer']) as $faq) {
            $blob = self::normalize($faq->question.' '.$faq->answer);
            $score = self::overlap($q, $blob);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $faq->answer;
            }
        }

        return $bestScore >= 2 ? $best : null;
    }

    private static function bestPage(string $q): ?string
    {
        $bestScore = 0;
        $best = null;
        foreach (Page::query()->where('is_published', true)->get(['title', 'slug', 'excerpt', 'body']) as $page) {
            $blob = self::normalize($page->title.' '.$page->excerpt.' '.$page->body);
            $score = self::overlap($q, $blob);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = trim($page->title.' — '.mb_substr((string) ($page->excerpt ?: $page->body), 0, 160)).' /p/'.$page->slug;
            }
        }

        return $bestScore >= 2 ? $best : null;
    }

    private static function bestService(string $q): ?string
    {
        $bestScore = 0;
        $best = null;
        foreach (Service::query()->where('is_active', true)->get(['title', 'description']) as $service) {
            $blob = self::normalize($service->title.' '.$service->description);
            $score = self::overlap($q, $blob);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $service->title.' — '.mb_substr((string) $service->description, 0, 180);
            }
        }

        return $bestScore >= 2 ? $best : null;
    }

    private static function isGreeting(string $q): bool
    {
        $stripped = $q;
        foreach (['سلام', 'درود', 'صبح بخیر', 'hello', 'hi', 'عرض ادب'] as $word) {
            $stripped = trim(str_replace(self::normalize($word), '', $stripped));
        }

        return $stripped === '' || mb_strlen($q) <= 6;
    }

    /**
     * @param  list<string>  $needles
     */
    private static function hasAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && mb_strpos($haystack, self::normalize($needle)) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function overlap(string $query, string $blob): int
    {
        $score = 0;
        foreach (preg_split('/\s+/u', $query) ?: [] as $word) {
            if (mb_strlen($word) < 3) {
                continue;
            }
            if (mb_strpos($blob, $word) !== false) {
                $score++;
            }
        }

        return $score;
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, [
            'ي' => 'ی',
            'ك' => 'ک',
            'ة' => 'ه',
            '‌' => ' ',
        ]);
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }
}
