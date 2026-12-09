<?php

namespace Plugins\Studio\src\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Plugins\Studio\Plugin as StudioPlugin;
use Plugins\Studio\src\Support\StudioSms;

class StudioAuthController
{
    public function customer(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->afterLogin($request, Auth::user());
        }

        return $this->form($request, 'customer');
    }

    public function staff(Request $request): View|RedirectResponse
    {
        if (Auth::check() && $this->isStaffUser(Auth::user())) {
            return redirect()->to($this->staffHome());
        }

        return $this->form($request, 'staff');
    }

    public function sendCustomer(Request $request): RedirectResponse
    {
        $intent = $request->input('intent') === 'register' ? 'register' : 'login';
        $name = trim((string) $request->input('name', ''));
        if ($intent === 'register' && mb_strlen($name) < 2) {
            return back()->withInput()->with('error', 'برای ثبت‌نام نام و نام خانوادگی را بنویسید.');
        }

        $phone = StudioSms::normalizePhone((string) $request->input('phone', ''));
        if (! StudioSms::isMobile($phone)) {
            return back()->withInput()->with('error', 'شماره موبایل معتبر نیست. نمونه: 09121234567');
        }

        $user = $this->findUserByPhone($phone);
        if ($intent === 'login' && ! $user) {
            $this->rememberPending($request, 'customer', [
                'step' => 'phone',
                'phone' => $phone,
                'intent' => 'register',
                'name' => $name,
            ]);

            return back()->withInput()->with('error', 'حسابی با این شماره نیست. ثبت‌نام کنید تا کد پیامک شود.');
        }
        if ($intent === 'register' && $user && $this->isStaffUser($user)) {
            return back()->withInput()->with('error', 'این شماره برای کارمند ثبت شده. از ورود کارمند استفاده کنید.');
        }

        $sent = StudioSms::sendOtp($phone, 'customer');
        if (! $sent['ok']) {
            if (! empty($sent['pending'])) {
                $this->rememberPending($request, 'customer', [
                    'step' => 'code',
                    'phone' => $phone,
                    'intent' => $intent,
                    'name' => $name !== '' ? $name : (string) ($user->name ?? ''),
                ]);
            }

            return back()->withInput()->with('error', $sent['message']);
        }

        $this->rememberPending($request, 'customer', [
            'step' => 'code',
            'phone' => $phone,
            'intent' => $intent,
            'name' => $name !== '' ? $name : (string) ($user->name ?? ''),
        ]);

        return back()->with('success', $sent['message']);
    }

    public function verifyCustomer(Request $request): RedirectResponse
    {
        $pending = $this->pending($request, 'customer');
        $phone = StudioSms::normalizePhone((string) ($request->input('phone') ?: ($pending['phone'] ?? '')));
        $code = (string) $request->input('code', '');
        $intent = ($request->input('intent') ?: ($pending['intent'] ?? 'login')) === 'register' ? 'register' : 'login';
        if (($pending['intent'] ?? '') === 'register') {
            $intent = 'register';
        }
        $name = trim((string) ($request->input('name') ?: ($pending['name'] ?? '')));

        $check = StudioSms::verifyOtp($phone, $code, 'customer');
        if (! $check['ok']) {
            $this->rememberPending($request, 'customer', [
                'step' => 'code',
                'phone' => $phone,
                'intent' => $intent,
                'name' => $name,
            ]);

            return back()->withInput()->with('error', $check['message']);
        }

        $user = $this->findUserByPhone($phone);
        if (! $user && $intent === 'login') {
            $this->rememberPending($request, 'customer', [
                'step' => 'phone',
                'phone' => $phone,
                'intent' => 'register',
                'name' => $name,
            ]);

            return back()->withInput()->with('error', 'حسابی با این شماره نیست. ثبت‌نام کنید.');
        }
        if (! $user) {
            if (mb_strlen($name) < 2) {
                $this->rememberPending($request, 'customer', [
                    'step' => 'phone',
                    'phone' => $phone,
                    'intent' => 'register',
                ]);

                return back()->withInput()->with('error', 'نام را برای ساخت حساب بنویسید.');
            }
            $user = $this->createCustomer($phone, $name);
            if (! $user) {
                $this->rememberPending($request, 'customer', [
                    'step' => 'phone',
                    'phone' => $phone,
                    'intent' => 'register',
                    'name' => $name,
                ]);

                return back()->withInput()->with('error', 'حساب ساخته نشد. اگر قبلاً با این شماره ثبت‌نام کرده‌اید، از ورود استفاده کنید.');
            }
        }

        try {
            $this->markPhoneVerified($user);
            $this->forgetPending($request, 'customer');
            $this->loginUser($request, $user);
            if (class_exists(\App\Support\StudioNotify::class)) {
                \App\Support\StudioNotify::login($user);
            }

            return $this->afterLogin($request, $user)->with('success', 'وارد شدید.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('studio customer login failed', ['type' => $e::class]);
            $this->rememberPending($request, 'customer', [
                'step' => 'phone',
                'phone' => $phone,
                'intent' => 'login',
                'name' => $name,
            ]);

            return redirect()->to(url('/auth/customer'))->with('error', 'حساب ساخته شد اما ورود به کارتابل انجام نشد. از ورود با همین شماره دوباره کد بگیرید.');
        }
    }

    public function sendStaff(Request $request): RedirectResponse
    {
        $login = trim((string) $request->input('login', $request->input('username', '')));
        if ($login === '') {
            return back()->withInput()->with('error', 'نام کاربری کارمند را بنویسید.');
        }
        $user = $this->findStaffByLogin($login);
        if (! $user || ! $this->isStaffUser($user)) {
            return back()->withInput()->with('error', 'این نام کاربری برای کارمند فعال نیست.');
        }
        $phone = StudioSms::normalizePhone((string) ($user->phone ?? $request->input('phone', '')));
        if (! StudioSms::isMobile($phone)) {
            return back()->withInput()->with('error', 'برای این کارمند شماره موبایل معتبر ثبت نشده است.');
        }

        $sent = StudioSms::sendOtp($phone, 'staff');
        if (! ($sent['ok'] ?? false)) {
            if (! empty($sent['pending'])) {
                $this->rememberPending($request, 'staff', [
                    'step' => 'code',
                    'phone' => $phone,
                    'login' => $login,
                    'intent' => 'login',
                ]);
            }

            return back()->withInput()->with('error', $sent['message']);
        }

        $this->rememberPending($request, 'staff', [
            'step' => 'code',
            'phone' => $phone,
            'login' => $login,
            'intent' => 'login',
        ]);

        return back()->with('success', $sent['message']);
    }

    public function verifyStaff(Request $request): RedirectResponse
    {
        $pending = $this->pending($request, 'staff');
        $phone = StudioSms::normalizePhone((string) ($request->input('phone') ?: ($pending['phone'] ?? '')));
        $code = (string) $request->input('code', '');
        $check = StudioSms::verifyOtp($phone, $code, 'staff');
        if (! $check['ok']) {
            $this->rememberPending($request, 'staff', [
                'step' => 'code',
                'phone' => $phone,
                'intent' => 'login',
            ]);

            return back()->withInput()->with('error', $check['message']);
        }

        $pendingLogin = trim((string) ($pending['login'] ?? $request->input('login', '')));
        $user = $pendingLogin !== '' ? $this->findStaffByLogin($pendingLogin) : $this->findUserByPhone($phone);
        if ($user && $pendingLogin !== '' && StudioSms::normalizePhone((string) ($user->phone ?? '')) !== $phone) {
            $user = null;
        }
        if (! $user || ! $this->isStaffUser($user)) {
            $this->forgetPending($request, 'staff');

            return back()->withInput()->with('error', 'این شماره برای کارمند فعال ثبت نشده است.');
        }

        $this->markPhoneVerified($user);
        $this->touchStaffLogin($user);
        $this->forgetPending($request, 'staff');
        $this->loginUser($request, $user);
        if (class_exists(\App\Support\StudioNotify::class)) {
            \App\Support\StudioNotify::login($user);
        }

        return redirect()->to($this->staffHome())->with('success', 'وارد پنل کارمند شدید.');
    }

    public function passwordStaff(Request $request): RedirectResponse
    {
        $login = trim((string) $request->input('login', ''));
        $password = (string) $request->input('password', '');
        $ipKey = 'staff-password-ip:'.$request->ip();
        $loginKey = 'staff-password-login:'.hash('sha256', mb_strtolower($login));
        if (RateLimiter::tooManyAttempts($ipKey, 8) || ($login !== '' && RateLimiter::tooManyAttempts($loginKey, 8))) {
            return back()->withInput($request->except('password'))->with('error', 'چند بار رمز اشتباه آمد. کمی بعد دوباره تلاش کنید.');
        }
        $user = $this->findStaffByLogin($login);
        $hash = (string) ($user->password ?? '');
        if (! $user || ! $this->isStaffUser($user) || $password === '' || $hash === '' || ! \Illuminate\Support\Facades\Hash::check($password, $hash)) {
            RateLimiter::hit($ipKey, 900);
            if ($login !== '') {
                RateLimiter::hit($loginKey, 900);
            }

            return back()->withInput($request->except('password'))->with('error', 'نام کاربری یا رمز درست نیست.');
        }
        if ($login !== '') {
            RateLimiter::clear($loginKey);
        }
        $this->touchStaffLogin($user);
        $this->loginUser($request, $user);
        if (class_exists(\App\Support\StudioNotify::class)) {
            \App\Support\StudioNotify::login($user);
        }

        return redirect()->to($this->staffHome())->with('success', 'وارد پنل کارمند شدید.');
    }

    public function restart(Request $request): RedirectResponse
    {
        $mode = $request->input('mode') === 'staff' ? 'staff' : 'customer';
        $this->forgetPending($request, $mode);

        return redirect()->to($mode === 'staff' ? url('/auth/staff') : url('/auth/customer'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(url('/'))->with('success', 'خارج شدید.');
    }

    protected function form(Request $request, string $mode): View
    {
        StudioPlugin::ensureBooted();
        $pending = $this->pending($request, $mode);
        $tab = $request->query('tab', $pending['intent'] ?? 'login');
        if ($tab !== 'register') {
            $tab = 'login';
        }

        return view('studio::auth', [
            'mode' => $mode,
            'tab' => $tab,
            'step' => $pending['step'] ?? 'phone',
            'phone' => old('phone', $pending['phone'] ?? ''),
            'name' => old('name', $pending['name'] ?? ''),
            'login' => old('login', $pending['login'] ?? ''),
            'title' => $mode === 'staff' ? 'ورود کارمند' : 'ورود و ثبت‌نام کاربر',
        ]);
    }

    /** @param  array<string,mixed>  $data */
    protected function rememberPending(Request $request, string $mode, array $data): void
    {
        $request->session()->put('studio_auth.'.$mode, $data);
    }

    /** @return array<string,mixed> */
    protected function pending(Request $request, string $mode): array
    {
        $raw = $request->session()->get('studio_auth.'.$mode, []);

        return is_array($raw) ? $raw : [];
    }

    protected function forgetPending(Request $request, string $mode): void
    {
        $request->session()->forget('studio_auth.'.$mode);
    }

    protected function findStaffByLogin(string $login): ?User
    {
        $login = trim($login);
        if ($login === '') {
            return null;
        }
        try {
            if (! Schema::hasTable('users')) {
                return null;
            }
            $q = User::query();
            $q->where(function ($inner) use ($login) {
                if (Schema::hasColumn('users', 'email')) {
                    $inner->orWhere('email', $login);
                }
                if (Schema::hasColumn('users', 'username')) {
                    $inner->orWhere('username', $login);
                }
                if (Schema::hasColumn('users', 'login')) {
                    $inner->orWhere('login', $login);
                }
                $inner->orWhere('name', $login);
            });

            return $q->first();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function findUserByPhone(string $phone): ?User
    {
        try {
            if (! Schema::hasTable('users')) {
                return null;
            }
            $q = User::query();
            if (Schema::hasColumn('users', 'phone')) {
                $q->whereIn('phone', StudioSms::phoneAliases($phone));
            } else {
                return null;
            }

            return $q->first();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function createCustomer(string $phone, string $name): ?User
    {
        $extra = [];
        $skipRole = false;
        for ($try = 0; $try < 4; $try++) {
            try {
                return $this->insertCustomer($phone, $name, $extra, $skipRole);
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                \Illuminate\Support\Facades\Log::warning('studio customer create failed', ['type' => $e::class]);
                if (str_contains($msg, 'Duplicate')) {
                    $found = $this->findUserByPhone($phone);
                    if ($found && ! $this->isStaffUser($found)) {
                        $ownPhone = StudioSms::normalizePhone((string) ($found->phone ?? ''));
                        if ($ownPhone === $phone) {
                            return $found;
                        }
                    }
                    if (str_contains(strtolower($msg), 'phone')) {
                        return null;
                    }
                    $extra['email'] = 'c.'.$phone.'.'.bin2hex(random_bytes(3)).'@customers.hdd-land.local';
                    $extra['username'] = 'c'.$phone.bin2hex(random_bytes(2));
                    continue;
                }
                if (preg_match("/Field '([A-Za-z0-9_]+)' doesn't have a default value/", $msg, $match)) {
                    $extra[$match[1]] = str_ends_with($match[1], '_at') ? now() : (str_contains($match[1], 'id') ? '0' : '');
                    if ($match[1] === 'username') {
                        $extra['username'] = 'c'.$phone;
                    }
                    if ($match[1] === 'email') {
                        $extra['email'] = 'c.'.$phone.'@customers.hdd-land.local';
                    }
                    continue;
                }
                if (str_contains($msg, 'role') || str_contains($msg, 'Data truncated')) {
                    $skipRole = true;
                    continue;
                }

                return null;
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $extra */
    protected function insertCustomer(string $phone, string $name, array $extra, bool $skipRole): User
    {
        $user = new User;
        $user->name = mb_substr($name, 0, 120);
        $user->phone = $phone;
        if (Schema::hasColumn('users', 'email')) {
            $user->email = 'c.'.$phone.'@customers.hdd-land.local';
        }
        if (Schema::hasColumn('users', 'username')) {
            $user->username = 'c'.$phone;
        }
        if (Schema::hasColumn('users', 'last_name')) {
            $user->last_name = '';
        }
        if (! $skipRole && Schema::hasColumn('users', 'role')) {
            $user->role = 'customer';
        }
        if (Schema::hasColumn('users', 'is_admin')) {
            $user->is_admin = false;
        }
        if (Schema::hasColumn('users', 'two_factor_enabled')) {
            $user->two_factor_enabled = false;
        }
        $user->password = Str::random(24);
        if (Schema::hasColumn('users', 'phone_verified_at')) {
            $user->phone_verified_at = now();
        }
        foreach ($extra as $column => $value) {
            if (Schema::hasColumn('users', $column)) {
                $user->setAttribute($column, $value);
            }
        }
        $user->save();

        return $user;
    }

    protected function markPhoneVerified(User $user): void
    {
        try {
            if (Schema::hasColumn('users', 'phone_verified_at') && empty($user->phone_verified_at)) {
                $user->phone_verified_at = now();
                $user->save();
            }
        } catch (\Throwable) {
        }
    }

    protected function touchStaffLogin(User $user): void
    {
        try {
            if (Schema::hasTable('staff_members') && Schema::hasColumn('staff_members', 'last_login_at')) {
                DB::table('staff_members')->where('user_id', $user->id)->update([
                    'last_login_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }

    protected function loginUser(Request $request, User $user): void
    {
        try {
            Auth::login($user, true);
        } catch (\Throwable) {
            Auth::login($user, false);
        }
        try {
            $request->session()->regenerate();
        } catch (\Throwable) {
        }
    }

    protected function isStaffUser(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        try {
            return $user->isAdmin() || $user->isStaff();
        } catch (\Throwable) {
            return (bool) ($user->is_admin || in_array((string) $user->role, ['staff', 'admin'], true));
        }
    }

    protected function afterLogin(Request $request, User $user): RedirectResponse
    {
        if ($this->isStaffUser($user) && $request->is('auth/staff*')) {
            return redirect()->to($this->staffHome());
        }
        if ($this->isStaffUser($user) && ! $request->is('auth/customer*')) {
            return redirect()->to($this->staffHome());
        }
        return redirect()->to(url('/account'));
    }

    protected function staffHome(): string
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return url('/admin');
        }
        if ($user && method_exists($user, 'isManager') && $user->isManager()) {
            return url('/manager/desk');
        }

        return url('/staff/desk');
    }
}
