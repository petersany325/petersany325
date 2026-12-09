<?php

namespace App\Support;

/**
 * Live chat threads between site visitors/customers and operations managers.
 */
class StudioManagerChat
{
    public const KEY = 'studio_manager_chat';

    public const MAX_THREADS = 200;

    public const MAX_MESSAGES = 80;

    /** @return array{threads:list<array<string,mixed>>} */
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

        return [
            'threads' => is_array($raw['threads'] ?? null) ? $raw['threads'] : [],
        ];
    }

    /** @param  array<string, mixed>  $state */
    public static function save(array $state): void
    {
        $threads = is_array($state['threads'] ?? null) ? $state['threads'] : [];
        if (count($threads) > self::MAX_THREADS) {
            $threads = array_slice($threads, -self::MAX_THREADS);
        }
        try {
            SettingsStore::set(self::KEY, ['threads' => array_values($threads)]);
        } catch (\Throwable) {
        }
    }

    /**
     * @return array{thread:array<string,mixed>,guest_token:string}
     */
    public static function start(string $name, string $phone, string $message, int $userId = 0): array
    {
        $name = mb_substr(trim($name), 0, 80) ?: 'بازدیدکننده';
        $phone = preg_replace('/\D+/', '', $phone) ?: '';
        $message = mb_substr(trim($message), 0, 1000);
        if ($message === '') {
            $message = 'سلام، با مدیر صحبت می‌کنم.';
        }
        $token = bin2hex(random_bytes(16));
        $id = 'MC-'.date('ymdHis').'-'.substr(bin2hex(random_bytes(2)), 0, 4);
        $now = date('c');
        $thread = [
            'id' => $id,
            'guest_token' => $token,
            'user_id' => $userId,
            'name' => $name,
            'phone' => $phone,
            'status' => 'open',
            'claimed_by' => 0,
            'claimed_name' => '',
            'created_at' => $now,
            'updated_at' => $now,
            'messages' => [[
                'who' => 'visitor',
                'name' => $name,
                'body' => $message,
                'at' => $now,
            ]],
        ];
        $state = self::state();
        $state['threads'][] = $thread;
        self::save($state);

        return ['thread' => $thread, 'guest_token' => $token];
    }

    public static function find(string $id): ?array
    {
        foreach (self::state()['threads'] as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /** @return list<array<string,mixed>> */
    public static function threads(bool $openOnly = false): array
    {
        $rows = self::state()['threads'];
        if ($openOnly) {
            $rows = array_values(array_filter($rows, fn ($r) => ($r['status'] ?? '') !== 'closed'));
        }
        usort($rows, fn ($a, $b) => strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? '')));

        return $rows;
    }

    public static function append(string $id, string $who, string $name, string $body, ?string $guestToken = null, int $managerId = 0): ?array
    {
        $body = mb_substr(trim($body), 0, 1000);
        if ($body === '') {
            return null;
        }
        $state = self::state();
        foreach ($state['threads'] as $i => $row) {
            if ((string) ($row['id'] ?? '') !== $id) {
                continue;
            }
            if ($who === 'visitor') {
                if ($guestToken === null || ! hash_equals((string) ($row['guest_token'] ?? ''), $guestToken)) {
                    return null;
                }
            }
            if (($row['status'] ?? '') === 'closed' && $who === 'visitor') {
                return null;
            }
            $messages = is_array($row['messages'] ?? null) ? $row['messages'] : [];
            $messages[] = [
                'who' => $who === 'manager' ? 'manager' : 'visitor',
                'name' => mb_substr($name, 0, 80),
                'body' => $body,
                'at' => date('c'),
            ];
            if (count($messages) > self::MAX_MESSAGES) {
                $messages = array_slice($messages, -self::MAX_MESSAGES);
            }
            $row['messages'] = $messages;
            $row['updated_at'] = date('c');
            if ($who === 'manager' && $managerId > 0 && empty($row['claimed_by'])) {
                $row['claimed_by'] = $managerId;
                $row['claimed_name'] = mb_substr($name, 0, 80);
            }
            $state['threads'][$i] = $row;
            self::save($state);

            return $row;
        }

        return null;
    }

    public static function close(string $id, int $managerId = 0, string $managerName = ''): ?array
    {
        $state = self::state();
        foreach ($state['threads'] as $i => $row) {
            if ((string) ($row['id'] ?? '') !== $id) {
                continue;
            }
            $row['status'] = 'closed';
            $row['updated_at'] = date('c');
            if ($managerId > 0) {
                $row['claimed_by'] = $managerId;
                $row['claimed_name'] = mb_substr($managerName, 0, 80);
            }
            $state['threads'][$i] = $row;
            self::save($state);

            return $row;
        }

        return null;
    }

    /** @return list<array<string,mixed>> */
    public static function messagesAfter(array $thread, string $afterIso): array
    {
        $out = [];
        foreach ((array) ($thread['messages'] ?? []) as $msg) {
            if ($afterIso !== '' && strcmp((string) ($msg['at'] ?? ''), $afterIso) <= 0) {
                continue;
            }
            $out[] = $msg;
        }

        return $out;
    }

    public static function openCount(): int
    {
        $n = 0;
        foreach (self::state()['threads'] as $row) {
            if (($row['status'] ?? '') !== 'closed') {
                $n++;
            }
        }

        return $n;
    }
}
