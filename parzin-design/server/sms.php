<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const OTP_TTL_SECONDS = 300;
const OTP_RESEND_SECONDS = 60;
const ALLOWED_API_HOSTS = [
    'login.niazpardaz.ir',
    'www.payamak.vip',
    'payamak.vip',
];

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function config_path(): string
{
    return __DIR__.'/sms-config.json';
}

function users_path(): string
{
    return __DIR__.'/users-store.json';
}

function load_config(): array
{
    $path = config_path();
    if (! is_file($path)) {
        return [];
    }
    $raw = file_get_contents($path);
    $data = json_decode((string) $raw, true);

    return is_array($data) ? $data : [];
}

function save_config(array $data): bool
{
    return (bool) file_put_contents(
        config_path(),
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        LOCK_EX
    );
}

function admin_token_ok(array $input, array $cfg): bool
{
    $expected = trim((string) ($cfg['admin_token'] ?? getenv('PARZIN_SMS_ADMIN_TOKEN') ?: ''));
    if ($expected === '') {
        return false;
    }
    $provided = trim((string) ($input['admin_token'] ?? $_SERVER['HTTP_X_PARZIN_ADMIN'] ?? ''));

    return $provided !== '' && hash_equals($expected, $provided);
}

function require_admin(array $input, array $cfg): void
{
    if (! admin_token_ok($input, $cfg)) {
        json_out(['ok' => false, 'message' => 'توکن ادمین لازم است. مقدار admin_token را در تنظیمات سرور قرار دهید.'], 401);
    }
}

function normalize_phone(string $phone): ?string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '0098')) {
        $digits = '0'.substr($digits, 4);
    } elseif (str_starts_with($digits, '98')) {
        $digits = '0'.substr($digits, 2);
    }
    if (preg_match('/^09\d{9}$/', $digits) !== 1) {
        return null;
    }

    return $digits;
}

function sanitize_base_url(string $url): string
{
    $fallback = 'https://login.niazpardaz.ir/api/v2/RestWebApi';
    $url = trim($url);
    if ($url === '') {
        return $fallback;
    }
    $parts = parse_url($url);
    $host = strtolower((string) ($parts['host'] ?? ''));
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'https' || ! in_array($host, ALLOWED_API_HOSTS, true)) {
        return $fallback;
    }

    return rtrim($url, '/');
}

/**
 * @return array{ok: bool, message: string, raw?: string}
 */
function niazpardaz_send(array $cfg, string $to, string $text, bool $includeRaw = false): array
{
    $base = sanitize_base_url((string) ($cfg['base_url'] ?? 'https://login.niazpardaz.ir/api/v2/RestWebApi'));
    $from = (string) ($cfg['from_number'] ?? '');
    $apiKey = trim((string) ($cfg['api_key'] ?? getenv('NIAZPARDAZ_API_KEY') ?: ''));
    $user = trim((string) ($cfg['username'] ?? ''));
    $pass = (string) ($cfg['password'] ?? '');
    if ($from === '') {
        $from = trim((string) (getenv('NIAZPARDAZ_FROM_NUMBER') ?: ''));
    }

    if ($from === '') {
        return ['ok' => false, 'message' => 'شماره فرستنده در تنظیمات ادمین خالی است.'];
    }

    $payload = json_encode([
        'fromNumber' => $from,
        'toNumbers' => $to,
        'messageContent' => $text,
        'isFlash' => false,
        'userName' => $user,
        'password' => $pass,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($base.'/SendBatchSms');
    $headers = [
        'Content-Type: application/json; charset=UTF-8',
        'Accept: application/json',
    ];
    if ($apiKey !== '') {
        $headers[] = 'X-API-KEY: '.$apiKey;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $body = (string) curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err !== '') {
        $out = ['ok' => false, 'message' => 'ارتباط با نیازپرداز برقرار نشد.'];
        if ($includeRaw) {
            $out['raw'] = $err;
        }

        return $out;
    }

    $json = json_decode($body, true);
    $code = null;
    if (is_array($json)) {
        $code = $json['resultCode'] ?? $json['ResultCode'] ?? $json['data']['resultCode'] ?? $json['result']['resultCode'] ?? null;
    }
    $explicitFail = is_array($json) && array_key_exists('success', $json) && $json['success'] === false;
    $ok = $status >= 200 && $status < 300 && ! $explicitFail && $code !== null && (int) $code === 0;

    if ($ok) {
        return ['ok' => true, 'message' => 'پیامک ارسال شد.'];
    }

    $out = [
        'ok' => false,
        'message' => 'ارسال پیامک ناموفق بود. کلید API یا نام کاربری را در ادمین بررسی کنید.',
    ];
    if ($includeRaw) {
        $out['raw'] = mb_substr($body, 0, 400);
    }

    return $out;
}

function otp_store_path(): string
{
    return __DIR__.'/otp-store.json';
}

/**
 * @template T
 *
 * @param  callable(array): T  $mutator
 * @return T
 */
function with_otp_store(callable $mutator)
{
    $path = otp_store_path();
    $fh = fopen($path, 'c+');
    if ($fh === false) {
        json_out(['ok' => false, 'message' => 'ذخیره کد تأیید ممکن نیست.'], 500);
    }
    if (! flock($fh, LOCK_EX)) {
        fclose($fh);
        json_out(['ok' => false, 'message' => 'قفل فایل OTP برقرار نشد.'], 500);
    }
    rewind($fh);
    $raw = stream_get_contents($fh);
    $store = json_decode((string) $raw, true);
    if (! is_array($store)) {
        $store = [];
    }
    $result = $mutator($store);
    if (is_array($result) && array_key_exists('_store', $result)) {
        $store = $result['_store'];
        $payload = $result['payload'] ?? null;
    } else {
        $payload = $result;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($store, JSON_UNESCAPED_UNICODE));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    return $payload;
}

function random_otp(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function save_user(string $phone, string $role, string $name, string $mode): void
{
    $path = users_path();
    $fh = fopen($path, 'c+');
    if ($fh === false) {
        return;
    }
    flock($fh, LOCK_EX);
    $raw = stream_get_contents($fh);
    $users = json_decode((string) $raw, true);
    if (! is_array($users)) {
        $users = [];
    }
    $key = $role.':'.$phone;
    $prev = is_array($users[$key] ?? null) ? $users[$key] : [];
    $users[$key] = [
        'phone' => $phone,
        'role' => $role,
        'name' => $name !== '' ? $name : (string) ($prev['name'] ?? ''),
        'mode' => $mode,
        'updated_at' => time(),
        'created_at' => (int) ($prev['created_at'] ?? time()),
    ];
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($users, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
}

function allowed_install_url(string $link): string
{
    $host = strtolower((string) parse_url($link, PHP_URL_HOST));
    $allowed = ['parzinwin.ir', 'www.parzinwin.ir', '127.0.0.1', 'localhost'];
    if (! in_array($host, $allowed, true)) {
        return 'https://parzinwin.ir';
    }

    return $link;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$input = json_decode((string) file_get_contents('php://input'), true);
if (! is_array($input)) {
    $input = $_POST;
}
$cfg = load_config();

if ($action === 'save-config') {
    $existingToken = trim((string) ($cfg['admin_token'] ?? getenv('PARZIN_SMS_ADMIN_TOKEN') ?: ''));
    $bootstrapping = $existingToken === '';
    if (! $bootstrapping) {
        require_admin($input, $cfg);
    }
    $providedToken = trim((string) ($input['admin_token'] ?? ''));
    $nextToken = trim((string) ($input['admin_token_new'] ?? ''));
    if ($bootstrapping) {
        if ($providedToken === '') {
            json_out(['ok' => false, 'message' => 'برای اولین ذخیره‌سازی، یک توکن ادمین وارد کنید.'], 422);
        }
        $nextToken = $providedToken;
    }
    $newCfg = [
        'api_key' => trim((string) ($input['api_key'] ?? '')),
        'username' => trim((string) ($input['username'] ?? '')),
        'password' => (string) ($input['password'] ?? ''),
        'from_number' => trim((string) ($input['from_number'] ?? '')),
        'base_url' => sanitize_base_url((string) ($input['base_url'] ?? 'https://login.niazpardaz.ir/api/v2/RestWebApi')),
        'otp_template' => trim((string) ($input['otp_template'] ?? 'کد تأیید پرزین: {code}')),
        'admin_token' => $nextToken !== '' ? $nextToken : $existingToken,
        'staff_code' => trim((string) ($input['staff_code'] ?? ($cfg['staff_code'] ?? ''))),
    ];
    if ($newCfg['api_key'] === '' && isset($cfg['api_key'])) {
        $newCfg['api_key'] = (string) $cfg['api_key'];
    }
    if ($newCfg['password'] === '' && isset($cfg['password'])) {
        $newCfg['password'] = (string) $cfg['password'];
    }
    if (! save_config($newCfg)) {
        json_out(['ok' => false, 'message' => 'نوشتن فایل تنظیمات ممکن نیست. دسترسی نوشتن پوشه server را بررسی کنید.'], 500);
    }
    json_out(['ok' => true, 'message' => 'تنظیمات نیازپرداز ذخیره شد. کلید API روی سرور ماند و در مرورگر ذخیره نمی‌شود.']);
}

if ($action === 'get-config') {
    require_admin($input, $cfg);
    json_out([
        'ok' => true,
        'config' => [
            'api_key_set' => trim((string) ($cfg['api_key'] ?? '')) !== '',
            'username' => $cfg['username'] ?? '',
            'from_number' => $cfg['from_number'] ?? '',
            'base_url' => $cfg['base_url'] ?? 'https://login.niazpardaz.ir/api/v2/RestWebApi',
            'otp_template' => $cfg['otp_template'] ?? 'کد تأیید پرزین: {code}',
            'staff_code_set' => trim((string) ($cfg['staff_code'] ?? '')) !== '',
            'admin_token_set' => trim((string) ($cfg['admin_token'] ?? getenv('PARZIN_SMS_ADMIN_TOKEN') ?: '')) !== '',
        ],
    ]);
}

if ($action === 'send-otp') {
    $phone = normalize_phone((string) ($input['phone'] ?? ''));
    $role = (($input['role'] ?? 'customer') === 'staff') ? 'staff' : 'customer';
    if ($phone === null) {
        json_out(['ok' => false, 'message' => 'شماره موبایل معتبر نیست.'], 422);
    }
    if ($role === 'staff') {
        $staffCode = trim((string) ($cfg['staff_code'] ?? ''));
        $provided = trim((string) ($input['staff_code'] ?? ''));
        if ($staffCode === '' || $provided === '' || ! hash_equals($staffCode, $provided)) {
            json_out(['ok' => false, 'message' => 'کد کارمندی معتبر نیست.'], 403);
        }
    }
    if (trim((string) ($cfg['api_key'] ?? getenv('NIAZPARDAZ_API_KEY') ?: '')) === '' && trim((string) ($cfg['username'] ?? '')) === '') {
        json_out(['ok' => false, 'message' => 'کلید API نیازپرداز در ادمین وارد نشده است.'], 400);
    }
    $key = $role.':'.$phone;
    $now = time();
    $blocked = with_otp_store(function (array $store) use ($key, $now) {
        if (isset($store[$key]['sent_at']) && ($now - (int) $store[$key]['sent_at']) < OTP_RESEND_SECONDS) {
            return ['_store' => $store, 'payload' => true];
        }

        return ['_store' => $store, 'payload' => false];
    });
    if ($blocked) {
        json_out(['ok' => false, 'message' => 'کمی صبر کنید و دوباره کد بخواهید.'], 429);
    }
    $code = random_otp();
    $tpl = (string) ($cfg['otp_template'] ?? 'کد تأیید پرزین: {code}');
    $text = str_replace('{code}', $code, $tpl);
    $sent = niazpardaz_send($cfg, $phone, $text, false);
    if (! $sent['ok']) {
        json_out($sent, 502);
    }
    with_otp_store(function (array $store) use ($key, $code, $now) {
        $store[$key] = [
            'hash' => password_hash($code, PASSWORD_DEFAULT),
            'sent_at' => $now,
            'tries' => 0,
        ];

        return ['_store' => $store, 'payload' => true];
    });
    json_out(['ok' => true, 'message' => 'کد تأیید ارسال شد.']);
}

if ($action === 'verify-otp') {
    $phone = normalize_phone((string) ($input['phone'] ?? ''));
    $role = (($input['role'] ?? 'customer') === 'staff') ? 'staff' : 'customer';
    $code = trim((string) ($input['code'] ?? ''));
    $mode = (($input['mode'] ?? 'login') === 'register') ? 'register' : 'login';
    $name = trim((string) ($input['name'] ?? ''));
    if ($phone === null || ! preg_match('/^\d{6}$/', $code)) {
        json_out(['ok' => false, 'message' => 'کد یا موبایل نادرست است.'], 422);
    }
    if ($mode === 'register' && $name === '') {
        json_out(['ok' => false, 'message' => 'نام برای ثبت‌نام لازم است.'], 422);
    }
    $key = $role.':'.$phone;
    $now = time();
    $result = with_otp_store(function (array $store) use ($key, $code, $now) {
        $row = $store[$key] ?? null;
        if (! is_array($row)) {
            return ['_store' => $store, 'payload' => ['ok' => false, 'message' => 'کد منقضی شده است. دوباره ارسال کنید.', 'status' => 400]];
        }
        $sentAt = (int) ($row['sent_at'] ?? 0);
        if ($sentAt <= 0 || ($now - $sentAt) > OTP_TTL_SECONDS || (int) ($row['tries'] ?? 0) > 8) {
            unset($store[$key]);

            return ['_store' => $store, 'payload' => ['ok' => false, 'message' => 'کد منقضی شده است. دوباره ارسال کنید.', 'status' => 400]];
        }
        $store[$key]['tries'] = (int) ($row['tries'] ?? 0) + 1;
        if (! password_verify($code, (string) $row['hash'])) {
            return ['_store' => $store, 'payload' => ['ok' => false, 'message' => 'کد تأیید نادرست است.', 'status' => 400]];
        }
        unset($store[$key]);

        return ['_store' => $store, 'payload' => ['ok' => true, 'message' => 'ورود تأیید شد.', 'status' => 200]];
    });
    if (! ($result['ok'] ?? false)) {
        json_out(['ok' => false, 'message' => (string) ($result['message'] ?? 'خطا')], (int) ($result['status'] ?? 400));
    }
    save_user($phone, $role, $name, $mode);

    $installOk = null;
    if (! empty($input['send_install'])) {
        $link = allowed_install_url(trim((string) ($input['url'] ?? 'https://parzinwin.ir')));
        $text = 'پرزین: پیامک فعال است. ورود و نصب از این آدرس: '.$link;
        $installOk = niazpardaz_send($cfg, $phone, $text, false);
    }

    json_out([
        'ok' => true,
        'message' => $mode === 'register' ? 'ثبت‌نام تأیید شد.' : 'ورود تأیید شد.',
        'role' => $role,
        'mode' => $mode,
        'name' => $name,
        'install' => $installOk,
    ]);
}

if ($action === 'send-install') {
    require_admin($input, $cfg);
    $phone = normalize_phone((string) ($input['phone'] ?? ''));
    if ($phone === null) {
        json_out(['ok' => false, 'message' => 'شماره موبایل معتبر نیست.'], 422);
    }
    $link = allowed_install_url(trim((string) ($input['url'] ?? 'https://parzinwin.ir')));
    $text = 'پرزین: پیامک فعال است. ورود و نصب از این آدرس: '.$link;
    $sent = niazpardaz_send($cfg, $phone, $text, true);
    json_out($sent, $sent['ok'] ? 200 : 502);
}

json_out(['ok' => false, 'message' => 'درخواست نامعتبر است.'], 400);
