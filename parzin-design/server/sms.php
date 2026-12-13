<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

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
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    );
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

/**
 * @return array{ok: bool, message: string, raw?: string}
 */
function niazpardaz_send(array $cfg, string $to, string $text): array
{
    $base = rtrim((string) ($cfg['base_url'] ?? 'https://login.niazpardaz.ir/api/v2/RestWebApi'), '/');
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
        return ['ok' => false, 'message' => 'ارتباط با نیازپرداز برقرار نشد.', 'raw' => $err];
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

    return [
        'ok' => false,
        'message' => 'ارسال پیامک ناموفق بود. کلید API یا نام کاربری را در ادمین بررسی کنید.',
        'raw' => mb_substr($body, 0, 400),
    ];
}

function otp_store_path(): string
{
    return __DIR__.'/otp-store.json';
}

function otp_load(): array
{
    if (! is_file(otp_store_path())) {
        return [];
    }
    $data = json_decode((string) file_get_contents(otp_store_path()), true);

    return is_array($data) ? $data : [];
}

function otp_save(array $data): void
{
    file_put_contents(otp_store_path(), json_encode($data, JSON_UNESCAPED_UNICODE));
}

function random_otp(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$input = json_decode((string) file_get_contents('php://input'), true);
if (! is_array($input)) {
    $input = $_POST;
}

if ($action === 'save-config') {
    $cfg = [
        'api_key' => trim((string) ($input['api_key'] ?? '')),
        'username' => trim((string) ($input['username'] ?? '')),
        'password' => (string) ($input['password'] ?? ''),
        'from_number' => trim((string) ($input['from_number'] ?? '')),
        'base_url' => trim((string) ($input['base_url'] ?? 'https://login.niazpardaz.ir/api/v2/RestWebApi')),
        'otp_template' => trim((string) ($input['otp_template'] ?? 'کد تأیید پرزین: {code}')),
    ];
    if (! save_config($cfg)) {
        json_out(['ok' => false, 'message' => 'نوشتن فایل تنظیمات ممکن نیست. دسترسی نوشتن پوشه server را بررسی کنید.'], 500);
    }
    json_out(['ok' => true, 'message' => 'تنظیمات نیازپرداز ذخیره شد. کلید API روی سرور ماند و در مرورگر ذخیره نمی‌شود.']);
}

if ($action === 'get-config') {
    $cfg = load_config();
    json_out([
        'ok' => true,
        'config' => [
            'api_key_set' => trim((string) ($cfg['api_key'] ?? '')) !== '',
            'username' => $cfg['username'] ?? '',
            'from_number' => $cfg['from_number'] ?? '',
            'base_url' => $cfg['base_url'] ?? 'https://login.niazpardaz.ir/api/v2/RestWebApi',
            'otp_template' => $cfg['otp_template'] ?? 'کد تأیید پرزین: {code}',
        ],
    ]);
}

if ($action === 'send-otp') {
    $phone = normalize_phone((string) ($input['phone'] ?? ''));
    $role = (($input['role'] ?? 'customer') === 'staff') ? 'staff' : 'customer';
    if ($phone === null) {
        json_out(['ok' => false, 'message' => 'شماره موبایل معتبر نیست.'], 422);
    }
    $cfg = load_config();
    if (trim((string) ($cfg['api_key'] ?? getenv('NIAZPARDAZ_API_KEY') ?: '')) === '' && trim((string) ($cfg['username'] ?? '')) === '') {
        json_out(['ok' => false, 'message' => 'کلید API نیازپرداز در ادمین وارد نشده است.'], 400);
    }
    $store = otp_load();
    $key = $role.':'.$phone;
    $now = time();
    if (isset($store[$key]['sent_at']) && ($now - (int) $store[$key]['sent_at']) < 60) {
        json_out(['ok' => false, 'message' => 'کمی صبر کنید و دوباره کد بخواهید.'], 429);
    }
    $code = random_otp();
    $tpl = (string) ($cfg['otp_template'] ?? 'کد تأیید پرزین: {code}');
    $text = str_replace('{code}', $code, $tpl);
    $sent = niazpardaz_send($cfg, $phone, $text);
    if (! $sent['ok']) {
        json_out($sent, 502);
    }
    $store[$key] = ['hash' => password_hash($code, PASSWORD_DEFAULT), 'sent_at' => $now, 'tries' => 0];
    otp_save($store);
    json_out(['ok' => true, 'message' => 'کد تأیید ارسال شد.']);
}

if ($action === 'verify-otp') {
    $phone = normalize_phone((string) ($input['phone'] ?? ''));
    $role = (($input['role'] ?? 'customer') === 'staff') ? 'staff' : 'customer';
    $code = trim((string) ($input['code'] ?? ''));
    if ($phone === null || ! preg_match('/^\d{6}$/', $code)) {
        json_out(['ok' => false, 'message' => 'کد یا موبایل نادرست است.'], 422);
    }
    $store = otp_load();
    $key = $role.':'.$phone;
    $row = $store[$key] ?? null;
    if (! is_array($row) || ($row['tries'] ?? 0) > 8) {
        json_out(['ok' => false, 'message' => 'کد منقضی شده است. دوباره ارسال کنید.'], 400);
    }
    $store[$key]['tries'] = (int) $row['tries'] + 1;
    otp_save($store);
    if (! password_verify($code, (string) $row['hash'])) {
        json_out(['ok' => false, 'message' => 'کد تأیید نادرست است.'], 400);
    }
    unset($store[$key]);
    otp_save($store);
    json_out(['ok' => true, 'message' => 'ورود تأیید شد.', 'role' => $role]);
}

if ($action === 'send-install') {
    $phone = normalize_phone((string) ($input['phone'] ?? ''));
    if ($phone === null) {
        json_out(['ok' => false, 'message' => 'شماره موبایل معتبر نیست.'], 422);
    }
    $cfg = load_config();
    $link = trim((string) ($input['url'] ?? ''));
    $host = strtolower((string) parse_url($link, PHP_URL_HOST));
    $allowed = ['parzinwin.ir', 'www.parzinwin.ir', '127.0.0.1', 'localhost'];
    if (! in_array($host, $allowed, true)) {
        $link = 'https://parzinwin.ir';
    }
    $text = 'پرزین: پیامک فعال است. ورود و نصب از این آدرس: '.$link;
    $sent = niazpardaz_send($cfg, $phone, $text);
    json_out($sent, $sent['ok'] ? 200 : 502);
}

json_out(['ok' => false, 'message' => 'درخواست نامعتبر است.'], 400);
