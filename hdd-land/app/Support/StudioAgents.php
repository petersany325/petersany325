<?php

namespace App\Support;

/**
 * Public agent / representative directory for /agents.
 * Stored in settings so the page never depends on a missing table.
 */
class StudioAgents
{
    public const KEY = 'studio_public_agents';

    /** @return array{items:list<array<string,mixed>>,apply_enabled:bool,apply_note:string} */
    public static function state(): array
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
        if (! is_array($raw)) {
            $raw = [];
        }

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
        if ($items === []) {
            $items = self::defaults();
        }

        return [
            'items' => array_values($items),
            'apply_enabled' => array_key_exists('apply_enabled', $raw) ? ! empty($raw['apply_enabled']) : true,
            'apply_note' => mb_substr(trim((string) ($raw['apply_note'] ?? 'برای اخذ نمایندگی رسمی HDD Land فرم را پر کنید؛ فروش با شما تماس می‌گیرد.')), 0, 400),
        ];
    }

    /** @param  array{items?:list<array<string,mixed>>,apply_enabled?:bool,apply_note?:string}  $state */
    public static function save(array $state): void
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
        try {
            SettingsStore::set(self::KEY, [
                'items' => array_values($items),
                'apply_enabled' => ! empty($state['apply_enabled']),
                'apply_note' => mb_substr(trim((string) ($state['apply_note'] ?? '')), 0, 400),
            ]);
        } catch (\Throwable) {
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
}
