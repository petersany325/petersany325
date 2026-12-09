<?php

namespace App\Support;

/**
 * Public agent / representative directory for /agents.
 * Stored in settings so the page never depends on a missing table.
 */
class StudioAgents
{
    public const KEY = 'studio_public_agents';

    public const APPLICATIONS_KEY = 'studio_agent_applications';

    /** @return array{items:list<array<string,mixed>>,apply_enabled:bool,apply_note:string} */
    public static function state(): array
    {
        $raw = self::raw();
        $hasSavedItems = is_array($raw) && array_key_exists('items', $raw);

        $items = [];
        foreach ((array) ($raw['items'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $clean = self::normalize($row);
            if ($clean['name'] !== '') {
                $items[] = $clean;
            }
        }
        // Only seed the central office when nothing has ever been saved.
        if (! $hasSavedItems && $items === []) {
            $items = self::defaults();
        }

        return [
            'items' => array_values($items),
            'apply_enabled' => array_key_exists('apply_enabled', $raw) ? ! empty($raw['apply_enabled']) : true,
            'apply_note' => mb_substr(trim((string) ($raw['apply_note'] ?? 'برای اخذ نمایندگی رسمی HDD Land فرم را پر کنید؛ فروش با شما تماس می‌گیرد.')), 0, 400),
        ];
    }

    /** @param  array{items?:list<array<string,mixed>>,apply_enabled?:bool,apply_note?:string}  $state */
    public static function save(array $state): bool
    {
        $items = [];
        foreach ((array) ($state['items'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $clean = self::normalize($row);
            if ($clean['name'] === '') {
                continue;
            }
            $items[] = $clean;
        }
        $payload = [
            'items' => array_values($items),
            'apply_enabled' => ! empty($state['apply_enabled']),
            'apply_note' => mb_substr(trim((string) ($state['apply_note'] ?? '')), 0, 400),
        ];
        try {
            SettingsStore::set(self::KEY, $payload);
            $check = self::raw();
            if (! is_array($check) || ! array_key_exists('items', $check)) {
                return false;
            }
            $saved = [];
            foreach ((array) ($check['items'] ?? []) as $row) {
                if (is_array($row)) {
                    $saved[] = self::normalize($row);
                }
            }

            return self::fingerprint(['items' => $saved]) === self::fingerprint(['items' => $payload['items']])
                && ((bool) ($check['apply_enabled'] ?? false)) === ((bool) $payload['apply_enabled'])
                && mb_substr(trim((string) ($check['apply_note'] ?? '')), 0, 400) === $payload['apply_note'];
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return list<array<string, mixed>> */
    public static function published(): array
    {
        $out = [];
        foreach (self::state()['items'] as $row) {
            if (! empty($row['active'])) {
                $out[] = $row;
            }
        }

        return $out;
    }

    /** @return list<string> */
    public static function provinces(): array
    {
        $set = [];
        foreach (self::published() as $row) {
            $p = trim((string) ($row['province'] ?? ''));
            if ($p !== '') {
                $set[$p] = true;
            }
        }
        $list = array_keys($set);
        sort($list, SORT_STRING);

        return $list;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $id): ?array
    {
        foreach (self::state()['items'] as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Digits for tel:/wa.me — Persian/Arabic digits, 0098/098/98/+98, trunk 0.
     * tel: national with leading 0; WhatsApp: 98… without trunk 0 (never 9898…).
     */
    public static function linkDigits(string $raw, bool $whatsapp = false): string
    {
        $map = ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'];
        $digits = preg_replace('/\D+/', '', strtr(trim($raw), $map)) ?? '';
        if ($digits === '') {
            return '';
        }
        while (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        // 0989… → drop the extra trunk 0 before country code.
        if (str_starts_with($digits, '098') && strlen($digits) >= 13) {
            $digits = substr($digits, 1);
        }
        if (str_starts_with($digits, '98') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);
        }
        // Still looking like country+national without trunk? strip again once.
        if (str_starts_with($digits, '98') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);
        }
        if (! str_starts_with($digits, '0')) {
            $digits = '0'.$digits;
        }
        if ($whatsapp) {
            $national = ltrim($digits, '0');
            if ($national === '') {
                return '';
            }
            if (str_starts_with($national, '98') && strlen($national) >= 12) {
                $national = substr($national, 2);
            }

            return '98'.$national;
        }

        return $digits;
    }

    /**
     * @param  array<string, mixed>  $app
     */
    public static function saveApplication(array $app): bool
    {
        try {
            $raw = SettingsStore::get(self::APPLICATIONS_KEY, []);
            if (is_string($raw)) {
                $raw = json_decode($raw, true) ?: [];
            }
            if (! is_array($raw)) {
                $raw = [];
            }
            $raw[] = $app;
            if (count($raw) > 200) {
                $raw = array_slice($raw, -200);
            }
            $payload = array_values($raw);
            SettingsStore::set(self::APPLICATIONS_KEY, $payload);
            $check = SettingsStore::get(self::APPLICATIONS_KEY, null);
            if (! is_array($check) || count($check) !== count($payload)) {
                return false;
            }
            $last = end($check);
            $want = end($payload);

            return is_array($last) && is_array($want)
                && (string) ($last['phone'] ?? '') === (string) ($want['phone'] ?? '')
                && (string) ($last['name'] ?? '') === (string) ($want['name'] ?? '')
                && (string) ($last['at'] ?? '') === (string) ($want['at'] ?? '');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @param  array{items:list<array<string,mixed>>}  $data */
    protected static function fingerprint(array $data): string
    {
        $rows = [];
        foreach ($data['items'] as $row) {
            $rows[] = [
                'id' => (string) ($row['id'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'province' => (string) ($row['province'] ?? ''),
                'city' => (string) ($row['city'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'whatsapp' => (string) ($row['whatsapp'] ?? ''),
                'scopes' => array_values((array) ($row['scopes'] ?? [])),
                'active' => ! empty($row['active']),
                'sort' => (int) ($row['sort'] ?? 0),
            ];
        }

        return hash('sha256', json_encode($rows, JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function normalize(array $row): array
    {
        $id = trim((string) ($row['id'] ?? ''));
        if ($id === '') {
            $id = 'ag-'.substr(bin2hex(random_bytes(4)), 0, 8);
        }
        $scopes = $row['scopes'] ?? [];
        if (is_string($scopes)) {
            $scopes = preg_split('/[,،\n]+/u', $scopes) ?: [];
        }
        $scopeList = [];
        foreach ((array) $scopes as $s) {
            $s = trim((string) $s);
            if ($s !== '') {
                $scopeList[] = mb_substr($s, 0, 40);
            }
        }
        $scopeList = array_values(array_unique($scopeList));

        return [
            'id' => mb_substr($id, 0, 40),
            'name' => mb_substr(trim((string) ($row['name'] ?? '')), 0, 120),
            'province' => mb_substr(trim((string) ($row['province'] ?? '')), 0, 60),
            'city' => mb_substr(trim((string) ($row['city'] ?? '')), 0, 60),
            'phone' => mb_substr(trim((string) ($row['phone'] ?? '')), 0, 40),
            'whatsapp' => mb_substr(trim((string) ($row['whatsapp'] ?? '')), 0, 40),
            'scopes' => $scopeList,
            'active' => ! empty($row['active']),
            'sort' => (int) ($row['sort'] ?? 0),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function defaults(): array
    {
        return [
            self::normalize([
                'id' => 'ag-central',
                'name' => 'فراز نت آمل (مرکزی)',
                'province' => 'مازندران',
                'city' => 'آمل',
                'phone' => '01144447220',
                'whatsapp' => '09113100473',
                'scopes' => ['حسابداری', 'لایسنس', 'پشتیبانی'],
                'active' => true,
                'sort' => 1,
            ]),
        ];
    }

    /** @return array<string, mixed> */
    protected static function raw(): array
    {
        $raw = [];
        try {
            $raw = SettingsStore::get(self::KEY, []);
        } catch (\Throwable) {
            $raw = [];
        }
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?: [];
        }

        return is_array($raw) ? $raw : [];
    }
}
