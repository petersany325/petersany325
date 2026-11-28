<?php

namespace Plugins\Studio\src\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Plugins\Studio\src\Support\StudioSms;

class StudioSmsController extends Controller
{
    public function edit(): View
    {
        return view('studio::admin.sms', [
            'sms' => StudioSms::adminStatus(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if ($request->filled('send_test')) {
            return $this->sendTest($request);
        }

        $username = trim((string) $request->input('username', ''));
        $from = trim((string) $request->input('from', ''));
        if ($username === '' || $from === '') {
            return back()->withInput()->with('error', 'نام کاربری پنل و شماره خط را بنویسید.');
        }

        StudioSms::saveAdminConfig([
            'username' => $username,
            'password' => (string) $request->input('password', ''),
            'from' => $from,
            'api_key' => trim((string) $request->input('api_key', '')),
        ]);

        return back()->with('success', 'پنل نیازپرداز به ورود سایت وصل شد. از این به بعد کد ورود کاربر و کارمند از همین پنل پیامک می‌شود.');
    }

    protected function sendTest(Request $request): RedirectResponse
    {
        $typed = trim((string) $request->input('test_phone', ''));
        $phone = StudioSms::normalizePhone($typed);
        if (! StudioSms::isMobile($phone)) {
            return back()->with('test_phone', $typed)->with('error', 'شماره موبایل تست معتبر نیست. نمونه: ۰۹۱۲۱۲۳۴۵۶۷');
        }

        $status = StudioSms::adminStatus();
        if (empty($status['ready'])) {
            return back()->with('test_phone', $phone)->with('error', 'پنل هنوز وصل نیست. اول یوزر، رمز و شماره خط را ذخیره کنید.');
        }

        $ipKey = 'studio-sms-test-ip:'.(string) $request->ip();
        $phoneKey = 'studio-sms-test-phone:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($ipKey, 10) || RateLimiter::tooManyAttempts($phoneKey, 5)) {
            return back()->with('test_phone', $phone)->with('error', 'تعداد ارسال تست در این ساعت به حد مجاز رسید. کمی بعد دوباره تلاش کنید.');
        }

        $result = StudioSms::sendSms($phone, 'تست پیامک سایت فراز نت آمل. این پیام کد ورود نیست.');
        RateLimiter::hit($ipKey, 3600);
        RateLimiter::hit($phoneKey, 3600);

        if (empty($result['ok'])) {
            $message = trim((string) ($result['message'] ?? ''));
            if ($message === '') {
                $message = 'پنل نیازپرداز ارسال را تأیید نکرد.';
            }

            return back()->with('test_phone', $phone)->with('error', $message);
        }

        $shown = strtr($phone, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);

        return back()->with('test_phone', $phone)->with('success', 'ارسال تأیید شد. پیامک تست به شماره '.$shown.' از پنل نیازپرداز رفت.');
    }
}
