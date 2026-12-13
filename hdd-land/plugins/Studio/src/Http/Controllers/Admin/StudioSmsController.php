<?php

namespace Plugins\Studio\src\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Plugins\Studio\src\Support\StudioSms;

class StudioSmsController extends Controller
{
    public function edit(): Response
    {
        $html = view('studio::admin.sms', [
            'sms' => StudioSms::adminStatus(),
        ])->render();
        if (! str_contains($html, 'name="send_test"')) {
            $html = $this->injectTestForm($html);
        }

        return response($html);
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
        $typed = self::latinDigits(trim((string) $request->input('test_phone', '')));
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

    protected function injectTestForm(string $html): string
    {
        $marker = 'صفحه ورود کارمند</a>';
        $pos = strpos($html, $marker);
        if ($pos === false) {
            return $html;
        }
        $end = strpos($html, '</form>', $pos);
        if ($end === false) {
            return $html;
        }
        $end += strlen('</form>');
        $phone = e((string) session('test_phone', ''));
        $token = e(csrf_token());
        $action = e(url('/admin/studio-sms'));
        $form = <<<HTML

  <form method="post" action="{$action}" autocomplete="off">
    <input type="hidden" name="_token" value="{$token}" autocomplete="off">
    <div class="card">
      <h2>تست موبایل</h2>
      <p class="hint">شماره را بنویسید و ارسال تست را بزنید. اگر پنل پیامک را بپذیرد، همین صفحه تأیید ارسال را نشان می‌دهد. متن پیام کد ورود نیست.</p>
      <label>شماره موبایل
        <input name="test_phone" value="{$phone}" inputmode="tel" dir="ltr" autocomplete="tel" placeholder="09121234567" required>
      </label>
      <div class="actions">
        <button class="btn btn-primary" type="submit" name="send_test" value="1">ارسال پیامک تست</button>
      </div>
    </div>
  </form>
HTML;

        return substr($html, 0, $end).$form.substr($html, $end);
    }

    protected static function latinDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}
