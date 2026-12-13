<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const OTP_TTL_SECONDS = 300;
const OTP_RESEND_SECONDS = 60;
const OTP_PER_PHONE_DAY = 5;
const OTP_PER_IP_HOUR = 5;
const OTP_GLOBAL_HOUR = 40;
const ALLOWED_API_HOSTS = [
    'login.niazpardaz.ir',
    'www.payamak.vip',
    'payamak.vip',
];
const ALLOWED_WEB_HOSTS = [
    'parzinwin.ir',
    'www.parzinwin.ir',
    '127.0.0.1',
    'localhost',
];

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function package_root(): string
{
    return str_replace('\\', '/', dirname(__DIR__));
}

function is_inside_web_package(string $path): bool
{
    $root = package_root();
    $normalized = rtrim(str_replace('\\', '/', $path), '/');
    $realRoot = realpath($root) ?: $root;
    $realPath = realpath($normalized) ?: $normalized;

    return str_starts_with($realPath, rtrim(str_replace('\\', '/', (string) $realRoot), '/'));
}

function data_dir(): string
{
    static $resolved = null;
    if (is_string($resolved)) {
        return $resolved;
    }

    $candidates = [];
    $env = trim((string) (getenv('PARZIN_SMS_DATA_DIR') ?: ''));
    if ($env !== '') {
        $candidates[] = $env;
    }
    $home = trim((string) (getenv('HOME') ?: ''));
    if ($home !== '') {
        $candidates[] = $home.'/parzin-sms-data';
    }

    foreach ($candidates as $dir) {
        $dir = rtrim(str_replace('\\', '/', $dir), '/');
        if ($dir === '' || is_inside_web_package($dir)) {
            continue;
        }
        if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
            continue;
        }
        if (! is_writable($dir) || is_inside_web_package($dir)) {
            continue;
        }
        $resolved = $dir;

        return $resolved;
    }

    json_out([
        'ok' => false,
        'message' => 'پوشه امن داده پیامک در دسترس نیست. PARZIN_SMS_DATA_DIR را خارج از وب‌روت تنظیم کنید.',
    ], 503);
}

function legacy_web_config_paths(): array
{
    return [
        package_root().'/server/data/sms-config.json',
        package_root().'/server/sms-config.json',
    ];
}

function config_path(): string
{
    $home = trim((string) (getenv('HOME') ?: ''));
    $envDir = trim((string) (getenv('PARZIN_SMS_DATA_DIR') ?: ''));
    $search = [];
    if ($envDir !== '') {
        $search[] = rtrim($envDir, '/').'/sms-config.json';
    }
    if ($home !== '') {
        $search[] = $home.'/parzin-sms-data/sms-config.json';
    }
    foreach ($search as $path) {
        if (is_file($path) && ! is_inside_web_package($path)) {
            return $path;
        }
    }

    return data_dir().'/sms-config.json';
}

function wipe_one_legacy_web_config(string $legacy): void
{
    clearstatcache(true, $legacy);
    if (! is_file($legacy)) {
        return;
    }
    @chmod($legacy, 0600);
    if (! @unlink($legacy)) {
        @file_put_contents($legacy, "{}\n", LOCK_EX);
        @chmod($legacy, 0600);
    }
}

function is_example_placeholder(string $key, string $value): bool
{
    $value = trim($value);
    if ($value === '') {
        return true;
    }
    // Only skip exact sample values from sms-config.example.json — never substring-match real secrets.
    if ($key === 'admin_token') {
        return $value === 'change-me-admin-token';
    }
    if ($key === 'staff_code') {
        return $value === 'change-me-staff-code';
    }
    if ($key === 'from_number') {
        // Exact sample sender from sms-config.example.json only.
        return $value === '1000';
    }

    return false;
}

function legacy_config_has_secrets(array $data): bool
{
    foreach (['api_key', 'password', 'admin_token', 'staff_code', 'username', 'from_number'] as $key) {
        if (! is_example_placeholder($key, (string) ($data[$key] ?? ''))) {
            return true;
        }
    }

    return false;
}

function merge_config_secrets(array $base, array $incoming): array
{
    $envAdmin = trim((string) (getenv('PARZIN_SMS_ADMIN_TOKEN') ?: ''));
    foreach (['api_key', 'password', 'staff_code', 'username', 'from_number', 'base_url', 'otp_template', 'admin_token'] as $key) {
        if ($key === 'admin_token' && $envAdmin !== '') {
            // Keep file admin_token blank so the environment token remains authoritative.
            unset($base['admin_token']);
            continue;
        }
        $incomingValue = trim((string) ($incoming[$key] ?? ''));
        $baseValue = trim((string) ($base[$key] ?? ''));
        if ($baseValue !== '' || is_example_placeholder($key, $incomingValue)) {
            continue;
        }
        $base[$key] = $incoming[$key];
    }

    return $base;
}

/**
 * Merge leftover in-tree secrets into the offline data dir, then delete each web copy only after it is preserved.
 */
function migrate_legacy_web_config(): void
{
    $safe = config_path();
    $merged = [];
    if (is_file($safe) && ! is_inside_web_package($safe)) {
        $decoded = json_decode((string) file_get_contents($safe), true);
        $merged = is_array($decoded) ? $decoded : [];
    }

    foreach (legacy_web_config_paths() as $legacy) {
        clearstatcache(true, $legacy);
        if (! is_file($legacy)) {
            continue;
        }
        $raw = (string) file_get_contents($legacy);
        $data = json_decode($raw, true);
        if (! is_array($data) || ! legacy_config_has_secrets($data)) {
            // Empty or invalid web leftovers are safe to remove.
            wipe_one_legacy_web_config($legacy);
            continue;
        }
        $merged = merge_config_secrets($merged, $data);
        if (@file_put_contents($safe, json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
            // Keep the web file if we could not preserve it offline.
            continue;
        }
        wipe_one_legacy_web_config($legacy);
    }
}

function users_path(): string
{
    return data_dir().'/users-store.json';
}

function rate_path(): string
{
    return data_dir().'/rate-store.json';
}

function otp_store_path(): string
{
    return data_dir().'/otp-store.json';
}

function load_config(): array
{
    migrate_legacy_web_config();
    $path = config_path();
    if (! is_file($path) || is_inside_web_package($path)) {
        return [];
    }
    $raw = file_get_contents($path);
    $data = json_decode((string) $raw, true);

    return is_array($data) ? $data : [];
}

function save_config(array $data): bool
{
    $path = config_path();
    $dir = dirname($path);
    if (! is_dir($dir)) {
        mkdir($dir, 0700, true);
    }

    return (bool) file_put_contents(
        $path,
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        LOCK_EX
    );
}

function admin_token_expected(array $cfg): string
{
    $fromFile = trim((string) ($cfg['admin_token'] ?? ''));
    if ($fromFile !== '' && ! is_example_placeholder('admin_token', $fromFile)) {
        return $fromFile;
    }

    return trim((string) (getenv('PARZIN_SMS_ADMIN_TOKEN') ?: ''));
}

function staff_code_expected(array $cfg): string
{
    $fromFile = trim((string) ($cfg['staff_code'] ?? ''));
    if ($fromFile !== '' && ! is_example_placeholder('staff_code', $fromFile)) {
        return $fromFile;
    }

    return '';
}

function file_from_number(array $cfg): string
{
    $fromFile = trim((string) ($cfg['from_number'] ?? ''));
    if ($fromFile !== '' && ! is_example_placeholder('from_number', $fromFile)) {
        return $fromFile;
    }

    return '';
}

function from_number_expected(array $cfg): string
{
    $fromFile = file_from_number($cfg);
    if ($fromFile !== '') {
        return $fromFile;
    }

    return trim((string) (getenv('NIAZPARDAZ_FROM_NUMBER') ?: ''));
}

function file_admin_token(array $cfg): string
{
    $fromFile = trim((string) ($cfg['admin_token'] ?? ''));
    if ($fromFile !== '' && ! is_example_placeholder('admin_token', $fromFile)) {
        return $fromFile;
    }

    return '';
}

function admin_token_ok(array $input, array $cfg): bool
{
    $expected = admin_token_expected($cfg);
    if ($expected === '' || is_example_placeholder('admin_token', $expected)) {
        return false;
    }
    $provided = trim((string) ($input['admin_token'] ?? $_SERVER['HTTP_X_PARZIN_ADMIN'] ?? ''));
    if ($provided === '' || is_example_placeholder('admin_token', $provided)) {
        return false;
    }

    return hash_equals($expected, $provided);
}

function require_admin(array $input, array $cfg): void
{
    if (admin_token_expected($cfg) === '') {
        json_out([
            'ok' => false,
            'message' => 'توکن ادمین روی سرور تنظیم نشده. sms-config.json را خارج از وب‌روت (PARZIN_SMS_DATA_DIR یا ~/parzin-sms-data) از نمونه بسازید یا PARZIN_SMS_ADMIN_TOKEN را تنظیم کنید.',
        ], 503);
    }
    if (! admin_token_ok($input, $cfg)) {
        json_out(['ok' => false, 'message' => 'توکن ادمین نادرست است.'], 401);
    }
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

    return preg_match('/^[0-9a-fA-F:.]+$/', $ip) === 1 ? $ip : '0.0.0.0';
}

function normalize_request_host(): string
{
    $requestHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

    return preg_replace('/:\d+$/', '', $requestHost) ?? $requestHost;
}

function assert_browser_origin(): void
{
    $requestHost = normalize_request_host();
    if ($requestHost === '' || ! in_array($requestHost, ALLOWED_WEB_HOSTS, true)) {
        json_out(['ok' => false, 'message' => 'میزبان درخواست مجاز نیست.'], 403);
    }

    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? ''));
    if (! str_starts_with($contentType, 'application/json')) {
        // Block classic cross-site form posts; browser fetch/XHR from the site sends JSON.
        json_out(['ok' => false, 'message' => 'نوع محتوای درخواست باید JSON باشد.'], 415);
    }

    $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    if ($origin === '' || strcasecmp($origin, 'null') === 0) {
        // Do not fall back to trusting HTTP_HOST alone; require a real browser Origin.
        if ($referer === '') {
            json_out(['ok' => false, 'message' => 'مبدا درخواست مشخص نیست.'], 403);
        }
        $originHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
    } else {
        $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
    }

    // Origin/Referer host must match this request host (localhost is only valid on local hosts).
    if ($originHost === '' || ! hash_equals($requestHost, $originHost)) {
        json_out(['ok' => false, 'message' => 'مبدا درخواست با میزبان سایت یکی نیست.'], 403);
    }
}

function with_json_store(string $path, callable $mutator)
{
    $dir = dirname($path);
    if (! is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $fh = fopen($path, 'c+');
    if ($fh === false) {
        json_out(['ok' => false, 'message' => 'ذخیره داده ممکن نیست.'], 500);
    }
    if (! flock($fh, LOCK_EX)) {
        fclose($fh);
        json_out(['ok' => false, 'message' => 'قفل فایل برقرار نشد.'], 500);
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

function otp_limit_decision(array $store, string $phone, string $ip, string $dayKey, string $hourKey): string
{
    $phoneDay = (int) ($store['phone_day'][$dayKey][$phone] ?? 0);
    $ipHour = (int) ($store['ip_hour'][$hourKey][$ip] ?? 0);
    $globalHour = (int) ($store['global_hour'][$hourKey] ?? 0);
    if ($phoneDay >= OTP_PER_PHONE_DAY) {
        return 'phone';
    }
    if ($ipHour >= OTP_PER_IP_HOUR) {
        return 'ip';
    }
    if ($globalHour >= OTP_GLOBAL_HOUR) {
        return 'global';
    }

    return 'ok';
}

function prune_rate_store(array $store, string $dayKey, string $hourKey): array
{
    foreach (['phone_day', 'ip_hour', 'global_hour'] as $bucket) {
        if (! isset($store[$bucket]) || ! is_array($store[$bucket])) {
            continue;
        }
        foreach (array_keys($store[$bucket]) as $k) {
            if ($bucket === 'phone_day' && $k !== $dayKey) {
                unset($store[$bucket][$k]);
            }
            if (($bucket === 'ip_hour' || $bucket === 'global_hour') && $k !== $hourKey) {
                unset($store[$bucket][$k]);
            }
        }
    }

    return $store;
}

/**
 * Atomically reserve SMS quota before the paid gateway call.
 * On failure after reserve, call release_otp_quota_reservation() with the returned bucket keys.
 *
 * @return array{ok: true, day: string, hour: string, ip: string}|array{ok: false, reason: string}
 */
function reserve_otp_quota(string $phone): array
{
    $ip = client_ip();
    $now = time();
    $dayKey = gmdate('Y-m-d', $now);
    $hourKey = gmdate('Y-m-d-H', $now);

    return with_json_store(rate_path(), function (array $store) use ($phone, $ip, $dayKey, $hourKey) {
        $store = prune_rate_store($store, $dayKey, $hourKey);
        $decision = otp_limit_decision($store, $phone, $ip, $dayKey, $hourKey);
        if ($decision !== 'ok') {
            return ['_store' => $store, 'payload' => ['ok' => false, 'reason' => $decision]];
        }
        $store['phone_day'][$dayKey][$phone] = (int) ($store['phone_day'][$dayKey][$phone] ?? 0) + 1;
        $store['ip_hour'][$hourKey][$ip] = (int) ($store['ip_hour'][$hourKey][$ip] ?? 0) + 1;
        $store['global_hour'][$hourKey] = (int) ($store['global_hour'][$hourKey] ?? 0) + 1;

        return ['_store' => $store, 'payload' => ['ok' => true, 'day' => $dayKey, 'hour' => $hourKey, 'ip' => $ip]];
    });
}

function release_otp_quota_reservation(string $phone, string $dayKey, string $hourKey, string $ip): void
{
    with_json_store(rate_path(), function (array $store) use ($phone, $ip, $dayKey, $hourKey) {
        // Do not prune the reserved buckets; undo the exact counters that were incremented.
        $phoneDay = (int) ($store['phone_day'][$dayKey][$phone] ?? 0);
        $ipHour = (int) ($store['ip_hour'][$hourKey][$ip] ?? 0);
        $globalHour = (int) ($store['global_hour'][$hourKey] ?? 0);
        if ($phoneDay > 0) {
            $store['phone_day'][$dayKey][$phone] = $phoneDay - 1;
        }
        if ($ipHour > 0) {
            $store['ip_hour'][$hourKey][$ip] = $ipHour - 1;
        }
        if ($globalHour > 0) {
            $store['global_hour'][$hourKey] = $globalHour - 1;
        }

        return ['_store' => $store, 'payload' => true];
    });
}

function reject_quota_reason(string $reason): void
{
    if ($reason === 'phone') {
        json_out(['ok' => false, 'message' => 'سقف روزانه ارسال برای این شماره پر شده است.'], 429);
    }
    if ($reason === 'ip') {
        json_out(['ok' => false, 'message' => 'تعداد درخواست از این شبکه زیاد است. بعداً تلاش کنید.'], 429);
    }
    json_out(['ok' => false, 'message' => 'سقف ساعتی ارسال پیامک پر شده است.'], 429);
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
    $from = from_number_expected($cfg);
    $apiKey = trim((string) ($cfg['api_key'] ?? getenv('NIAZPARDAZ_API_KEY') ?: ''));
    $user = trim((string) ($cfg['username'] ?? ''));
    $pass = (string) ($cfg['password'] ?? '');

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

function with_otp_store(callable $mutator)
{
    return with_json_store(otp_store_path(), $mutator);
}

function random_otp(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function save_user(string $phone, string $role, string $name, string $mode): void
{
    with_json_store(users_path(), function (array $users) use ($phone, $role, $name, $mode) {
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

        return ['_store' => $users, 'payload' => true];
    });
}

function allowed_install_url(string $link): string
{
    $host = strtolower((string) parse_url($link, PHP_URL_HOST));
    if (! in_array($host, ALLOWED_WEB_HOSTS, true)) {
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
    require_admin($input, $cfg);
    $envAdmin = trim((string) (getenv('PARZIN_SMS_ADMIN_TOKEN') ?: ''));
    $nextToken = trim((string) ($input['admin_token_new'] ?? ''));
    $apiKey = trim((string) ($input['api_key'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $staffCode = trim((string) ($input['staff_code'] ?? ''));
    $otpTemplate = trim((string) ($input['otp_template'] ?? ''));
    $username = trim((string) ($input['username'] ?? ''));
    $fromNumber = trim((string) ($input['from_number'] ?? ''));
    if (is_example_placeholder('from_number', $fromNumber)) {
        $fromNumber = '';
    }
    $existingFrom = file_from_number($cfg);
    $envFrom = trim((string) (getenv('NIAZPARDAZ_FROM_NUMBER') ?: ''));
    // Prefer an explicit new file token; otherwise keep the existing file token.
    // Never copy PARZIN_SMS_ADMIN_TOKEN / NIAZPARDAZ_FROM_NUMBER into the file — env must remain overridable.
    if ($nextToken !== '' && ! is_example_placeholder('admin_token', $nextToken)) {
        $storedAdmin = $nextToken;
    } elseif ($envAdmin !== '') {
        $storedAdmin = '';
    } else {
        $storedAdmin = file_admin_token($cfg);
    }
    if ($fromNumber !== '') {
        // If the admin form only echoed the env sender, keep the file empty.
        if ($existingFrom === '' && $envFrom !== '' && hash_equals($envFrom, $fromNumber)) {
            $storedFrom = '';
        } else {
            $storedFrom = $fromNumber;
        }
    } else {
        $storedFrom = $existingFrom;
    }
    $newCfg = [
        'api_key' => $apiKey !== '' ? $apiKey : (string) ($cfg['api_key'] ?? ''),
        'username' => $username !== '' ? $username : (string) ($cfg['username'] ?? ''),
        'password' => $password !== '' ? $password : (string) ($cfg['password'] ?? ''),
        'from_number' => $storedFrom,
        'base_url' => sanitize_base_url((string) ($input['base_url'] ?? ($cfg['base_url'] ?? 'https://login.niazpardaz.ir/api/v2/RestWebApi'))),
        'otp_template' => $otpTemplate !== '' ? $otpTemplate : (string) ($cfg['otp_template'] ?? 'کد تأیید پرزین: {code}'),
        'admin_token' => $storedAdmin,
        'staff_code' => ($staffCode !== '' && ! is_example_placeholder('staff_code', $staffCode))
            ? $staffCode
            : staff_code_expected($cfg),
    ];
    if (is_example_placeholder('from_number', (string) ($newCfg['from_number'] ?? ''))) {
        $newCfg['from_number'] = '';
    }
    $target = data_dir().'/sms-config.json';
    if (! file_put_contents($target, json_encode($newCfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX)) {
        json_out(['ok' => false, 'message' => 'نوشتن فایل تنظیمات ممکن نیست. دسترسی نوشتن پوشه داده خارج از وب‌روت را بررسی کنید.'], 500);
    }
    json_out(['ok' => true, 'message' => 'تنظیمات نیازپرداز خارج از وب‌روت ذخیره شد.']);
}

if ($action === 'get-config') {
    require_admin($input, $cfg);
    $fileFrom = file_from_number($cfg);
    $envFrom = trim((string) (getenv('NIAZPARDAZ_FROM_NUMBER') ?: ''));
    json_out([
        'ok' => true,
        'config' => [
            'api_key_set' => trim((string) ($cfg['api_key'] ?? '')) !== '',
            'username' => $cfg['username'] ?? '',
            // Only the file value — never prefill the form with NIAZPARDAZ_FROM_NUMBER.
            'from_number' => $fileFrom,
            'from_number_from_env' => $fileFrom === '' && $envFrom !== '',
            'base_url' => $cfg['base_url'] ?? 'https://login.niazpardaz.ir/api/v2/RestWebApi',
            'otp_template' => $cfg['otp_template'] ?? 'کد تأیید پرزین: {code}',
            'staff_code_set' => staff_code_expected($cfg) !== '',
            'admin_token_set' => admin_token_expected($cfg) !== '',
            'admin_token_from_env' => trim((string) (getenv('PARZIN_SMS_ADMIN_TOKEN') ?: '')) !== '' && file_admin_token($cfg) === '',
        ],
    ]);
}

if ($action === 'send-otp') {
    assert_browser_origin();
    $phone = normalize_phone((string) ($input['phone'] ?? ''));
    $role = (($input['role'] ?? 'customer') === 'staff') ? 'staff' : 'customer';
    if ($phone === null) {
        json_out(['ok' => false, 'message' => 'شماره موبایل معتبر نیست.'], 422);
    }
    $quota = null;
    if ($role === 'staff') {
        // Reserve quota before checking staff_code so online guessing burns IP/phone/global caps.
        $quota = reserve_otp_quota($phone);
        if (! ($quota['ok'] ?? false)) {
            reject_quota_reason((string) ($quota['reason'] ?? 'global'));
        }
        $staffCode = staff_code_expected($cfg);
        $provided = trim((string) ($input['staff_code'] ?? ''));
        if ($staffCode === '' || $provided === '' || is_example_placeholder('staff_code', $provided) || ! hash_equals($staffCode, $provided)) {
            // Keep the reservation — failed staff-code attempts must count toward rate limits.
            json_out(['ok' => false, 'message' => 'کد کارمندی معتبر نیست.'], 403);
        }
    }
    if (trim((string) ($cfg['api_key'] ?? getenv('NIAZPARDAZ_API_KEY') ?: '')) === '' && trim((string) ($cfg['username'] ?? '')) === '') {
        if (is_array($quota)) {
            release_otp_quota_reservation(
                $phone,
                (string) ($quota['day'] ?? ''),
                (string) ($quota['hour'] ?? ''),
                (string) ($quota['ip'] ?? client_ip())
            );
        }
        json_out(['ok' => false, 'message' => 'کلید API نیازپرداز در ادمین وارد نشده است.'], 400);
    }
    if ($quota === null) {
        $quota = reserve_otp_quota($phone);
        if (! ($quota['ok'] ?? false)) {
            reject_quota_reason((string) ($quota['reason'] ?? 'global'));
        }
    }
    $quotaDay = (string) ($quota['day'] ?? '');
    $quotaHour = (string) ($quota['hour'] ?? '');
    $quotaIp = (string) ($quota['ip'] ?? client_ip());
    $key = $role.':'.$phone;
    $now = time();
    $code = random_otp();
    $reserved = with_otp_store(function (array $store) use ($key, $now, $code) {
        if (isset($store[$key]['sent_at']) && ($now - (int) $store[$key]['sent_at']) < OTP_RESEND_SECONDS) {
            return ['_store' => $store, 'payload' => false];
        }
        // Reserve the cooldown slot before the paid gateway call so parallel requests cannot double-send.
        $store[$key] = [
            'hash' => password_hash($code, PASSWORD_DEFAULT),
            'sent_at' => $now,
            'tries' => 0,
            'pending' => true,
        ];

        return ['_store' => $store, 'payload' => true];
    });
    if (! $reserved) {
        release_otp_quota_reservation($phone, $quotaDay, $quotaHour, $quotaIp);
        json_out(['ok' => false, 'message' => 'کمی صبر کنید و دوباره کد بخواهید.'], 429);
    }
    $tpl = (string) ($cfg['otp_template'] ?? 'کد تأیید پرزین: {code}');
    $text = str_replace('{code}', $code, $tpl);
    $sent = niazpardaz_send($cfg, $phone, $text, false);
    if (! $sent['ok']) {
        with_otp_store(function (array $store) use ($key) {
            if (($store[$key]['pending'] ?? false) === true) {
                unset($store[$key]);
            }

            return ['_store' => $store, 'payload' => true];
        });
        release_otp_quota_reservation($phone, $quotaDay, $quotaHour, $quotaIp);
        json_out($sent, 502);
    }
    with_otp_store(function (array $store) use ($key, $now) {
        if (! isset($store[$key]) || ! is_array($store[$key])) {
            return ['_store' => $store, 'payload' => false];
        }
        $store[$key]['pending'] = false;
        $store[$key]['sent_at'] = $now;

        return ['_store' => $store, 'payload' => true];
    });
    json_out(['ok' => true, 'message' => 'کد تأیید ارسال شد.']);
}

if ($action === 'verify-otp') {
    assert_browser_origin();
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

    json_out([
        'ok' => true,
        'message' => $mode === 'register' ? 'ثبت‌نام تأیید شد.' : 'ورود تأیید شد.',
        'role' => $role,
        'mode' => $mode,
        'name' => $name,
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
