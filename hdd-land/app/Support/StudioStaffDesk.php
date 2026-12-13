<?php

namespace App\Support;

/**
 * Representative desk: prices, sales, share, tickets, invoices.
 * Stored in settings so a missing table never 500s the site.
 */
class StudioStaffDesk
{
    public const KEY = 'studio_staff_desk';

    /** @return array<string, mixed> */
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
            'sales' => is_array($raw['sales'] ?? null) ? $raw['sales'] : [],
            'invoices' => is_array($raw['invoices'] ?? null) ? $raw['invoices'] : [],
            'tickets' => is_array($raw['tickets'] ?? null) ? $raw['tickets'] : [],
            'balances' => is_array($raw['balances'] ?? null) ? $raw['balances'] : [],
            'messages' => is_array($raw['messages'] ?? null) ? $raw['messages'] : [],
            'prices' => is_array($raw['prices'] ?? null) ? $raw['prices'] : [],
        ];
    }

    /** @param  array<string, mixed>  $state */
    public static function save(array $state): void
    {
        try {
            SettingsStore::set(self::KEY, $state);
        } catch (\Throwable) {
        }
    }

    /** @return list<array{label:string,url:string,icon:string,match:string}> */
    public static function menu(): array
    {
        return [
            ['label' => 'میز کار', 'url' => '/staff/desk', 'icon' => '▣', 'match' => 'staff/desk'],
            ['label' => 'خرید', 'url' => '/staff/desk/buy', 'icon' => '⬇', 'match' => 'staff/desk/buy'],
            ['label' => 'فروش', 'url' => '/staff/desk/sell', 'icon' => '⬆', 'match' => 'staff/desk/sell'],
            ['label' => 'قیمت‌های فروش', 'url' => '/staff/desk/prices', 'icon' => '﷼', 'match' => 'staff/desk/prices'],
            ['label' => 'فروش‌های من', 'url' => '/staff/desk/sales', 'icon' => '☰', 'match' => 'staff/desk/sales'],
            ['label' => 'فاکتورها', 'url' => '/staff/desk/invoices', 'icon' => '▤', 'match' => 'staff/desk/invoices'],
            ['label' => 'لیست نمایندگان', 'url' => '/staff/desk/reps', 'icon' => '☺', 'match' => 'staff/desk/reps'],
            ['label' => 'تیکت‌ها', 'url' => '/staff/desk/tickets', 'icon' => '✉', 'match' => 'staff/desk/tickets'],
            ['label' => 'جستجوی کاربر', 'url' => '/staff/desk/users', 'icon' => '⌕', 'match' => 'staff/desk/users'],
            ['label' => 'پیامک', 'url' => '/staff/desk/sms', 'icon' => '☎', 'match' => 'staff/desk/sms'],
            ['label' => 'پشتیبانی', 'url' => '/support', 'icon' => '?', 'match' => 'support'],
            ['label' => 'پنل ورود', 'url' => '/auth/staff', 'icon' => '→', 'match' => 'auth/staff'],
        ];
    }

    /** @return list<array{label:string,url:string,icon:string,match:string}> */
    public static function mobileMenu(): array
    {
        $want = ['staff/desk', 'staff/desk/sell', 'staff/desk/users', 'staff/desk/invoices', 'staff/desk/tickets'];
        $out = [];
        foreach (self::menu() as $item) {
            if (in_array($item['match'], $want, true)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    /** @return array<string, array{price:?int,commission:?float}> */
    public static function priceMap(): array
    {
        $map = [];
        foreach (self::state()['prices'] as $sku => $row) {
            if (! is_array($row)) {
                continue;
            }
            $map[(string) $sku] = [
                'price' => isset($row['price']) && $row['price'] !== '' ? (int) $row['price'] : null,
                'commission' => isset($row['commission']) && $row['commission'] !== '' ? (float) $row['commission'] : null,
            ];
        }

        return $map;
    }

    public static function savePrice(string $sku, ?int $price, ?float $commission): void
    {
        $state = self::state();
        $state['prices'][$sku] = [
            'price' => $price,
            'commission' => $commission,
        ];
        self::save($state);
    }

    public static function personRate(int $userId): ?float
    {
        if ($userId <= 0) {
            return null;
        }
        foreach (self::reps() as $rep) {
            if ((int) ($rep['user_id'] ?? 0) === $userId && (float) ($rep['commission'] ?? 0) > 0) {
                return (float) $rep['commission'];
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function reps(): array
    {
        $out = [];
        try {
            if (class_exists(\Illuminate\Support\Facades\Schema::class)
                && \Illuminate\Support\Facades\Schema::hasTable('staff_members')) {
                $rows = \Illuminate\Support\Facades\DB::table('staff_members')
                    ->where('is_active', 1)
                    ->orderBy('name')
                    ->get();
                foreach ($rows as $row) {
                    $uid = (int) ($row->user_id ?? 0);
                    $out[] = [
                        'id' => (int) ($row->id ?? 0),
                        'user_id' => $uid,
                        'name' => (string) ($row->name ?? 'نماینده'),
                        'phone' => (string) ($row->phone ?? ''),
                        'role' => (string) ($row->role ?? 'seller'),
                        'commission' => (float) ($row->commission_rate ?? 0),
                        'balance' => self::balance($uid),
                    ];
                }
            }
        } catch (\Throwable) {
        }

        return $out;
    }

    public static function balance(int $userId): int
    {
        $state = self::state();

        return (int) ($state['balances'][(string) $userId] ?? 0);
    }

    /**
     * @param  array<string, mixed>  $offer
     * @return array<string, mixed>
     */
    public static function recordSale(array $offer, int $userId, string $buyer, string $gateway): array
    {
        $state = self::state();
        $id = 'INV-'.date('ymdHis').'-'.substr(bin2hex(random_bytes(3)), 0, 6);
        $quote = class_exists(StudioOffers::class) ? StudioOffers::quote($offer, $userId) : ['price' => 0, 'rate' => 0, 'share' => 0, 'source' => 'software'];
        $price = (int) ($quote['price'] ?? 0);
        $rate = (float) ($quote['rate'] ?? 0);
        $share = (int) ($quote['share'] ?? 0);
        $invoice = [
            'id' => $id,
            'sku' => (string) ($offer['sku'] ?? ''),
            'title' => (string) ($offer['title'] ?? ''),
            'url' => (string) ($offer['url'] ?? '/'),
            'buyer' => $buyer,
            'buyer_id' => (int) ($offer['buyer_id'] ?? 0),
            'seller_id' => $userId,
            'price' => $price,
            'price_label' => $price > 0 ? number_format($price).' تومان' : StudioOffers::PRICE_LABEL,
            'commission' => $rate,
            'share' => $share,
            'gateway' => $gateway,
            'buyer_phone' => trim((string) ($offer['buyer_phone'] ?? '')),
            'status' => 'recorded',
            'created_at' => date('c'),
        ];
        if (! empty($offer['lines']) && is_array($offer['lines'])) {
            $invoice['lines'] = array_values($offer['lines']);
        }
        $state['invoices'][] = $invoice;
        $state['sales'][] = $invoice;
        if ($userId > 0) {
            $key = (string) $userId;
            $state['balances'][$key] = (int) ($state['balances'][$key] ?? 0) + $share;
        }
        self::save($state);
        if (class_exists(StudioNotify::class)) {
            StudioNotify::invoice($invoice);
        }

        return $invoice;
    }

    /** @return list<array<string, mixed>> */
    public static function salesFor(int $userId): array
    {
        $rows = [];
        foreach (self::state()['sales'] as $row) {
            if ((int) ($row['seller_id'] ?? 0) === $userId || $userId === 0) {
                $rows[] = $row;
            }
        }

        return array_reverse($rows);
    }

    /** @return list<array<string, mixed>> */
    public static function salesForBuyer(int $userId): array
    {
        $rows = [];
        foreach (self::state()['sales'] as $row) {
            $buyerId = (int) ($row['buyer_id'] ?? 0);
            $sellerId = (int) ($row['seller_id'] ?? 0);
            if ($userId > 0 && ($buyerId === $userId || ($buyerId === 0 && $sellerId === $userId))) {
                $rows[] = $row;
            }
        }

        return array_reverse($rows);
    }

    /**
     * @return array<string, mixed>
     */
    /** @return array<string, string> */
    public static function ticketDepartments(): array
    {
        return [
            'support' => 'پشتیبانی',
            'license' => 'اکتیو لایسنس',
            'sales' => 'فروش',
            'technical' => 'فنی',
        ];
    }

    /** @return array<string, string> */
    public static function ticketPriorities(): array
    {
        return [
            'low' => 'کم',
            'normal' => 'معمولی',
            'high' => 'زیاد',
        ];
    }

    /** @return array<string, string> */
    public static function ticketStatuses(): array
    {
        return [
            'open' => 'باز',
            'answered' => 'پاسخ‌داده‌شده',
            'customer-reply' => 'پاسخ مشتری',
            'closed' => 'بسته',
        ];
    }

    public static function openTicket(int $userId, string $name, string $phone, string $subject, string $body, string $department = 'support', string $priority = 'normal'): array
    {
        $state = self::state();
        $now = date('c');
        $ticket = [
            'id' => 'T-'.date('ymdHis').'-'.substr(bin2hex(random_bytes(2)), 0, 4),
            'user_id' => $userId,
            'name' => mb_substr($name, 0, 80),
            'phone' => $phone,
            'subject' => mb_substr($subject, 0, 160),
            'body' => mb_substr($body, 0, 4000),
            'department' => array_key_exists($department, self::ticketDepartments()) ? $department : 'support',
            'priority' => array_key_exists($priority, self::ticketPriorities()) ? $priority : 'normal',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
            'replies' => [],
        ];
        $state['tickets'][] = $ticket;
        self::save($state);

        return $ticket;
    }

    /** @return array<string, mixed>|null */
    public static function findTicket(string $id): ?array
    {
        $id = trim($id);
        if ($id === '') {
            return null;
        }
        foreach (self::state()['tickets'] as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                $row['replies'] = is_array($row['replies'] ?? null) ? $row['replies'] : [];

                return $row;
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    public static function replyTicket(string $id, int $userId, string $name, bool $staff, string $body, bool $private = false): ?array
    {
        $body = trim($body);
        if ($body === '') {
            return null;
        }
        $private = $staff && $private;
        $state = self::state();
        $now = date('c');
        foreach ($state['tickets'] as $i => $row) {
            if ((string) ($row['id'] ?? '') !== $id) {
                continue;
            }
            $replies = is_array($row['replies'] ?? null) ? $row['replies'] : [];
            $replies[] = [
                'at' => $now,
                'user_id' => $userId,
                'name' => mb_substr($name, 0, 80),
                'staff' => $staff,
                'private' => $private,
                'body' => mb_substr($body, 0, 4000),
            ];
            $row['replies'] = $replies;
            $row['updated_at'] = $now;
            if (! $private) {
                $row['status'] = $staff ? 'answered' : 'customer-reply';
            }
            $state['tickets'][$i] = $row;
            self::save($state);

            return $row;
        }

        return null;
    }

    /**
     * Search registered customers by name, phone, or email.
     *
     * @return list<array<string, mixed>>
     */
    public static function searchUsers(string $query, int $limit = 40): array
    {
        $query = trim($query);
        if ($query === '' || mb_strlen($query) < 2) {
            return [];
        }
        $limit = max(1, min(80, $limit));
        $digits = preg_replace('/\D+/', '', $query) ?? '';
        $rows = [];
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('users')) {
                return [];
            }
            $q = \Illuminate\Support\Facades\DB::table('users');
            $q->where(function ($inner) use ($query, $digits) {
                $inner->where('name', 'like', '%'.$query.'%')
                    ->orWhere('email', 'like', '%'.$query.'%')
                    ->orWhere('username', 'like', '%'.$query.'%');
                if ($digits !== '') {
                    $inner->orWhere('phone', 'like', '%'.$digits.'%');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'last_name')) {
                    $inner->orWhere('last_name', 'like', '%'.$query.'%');
                }
            });
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'role')) {
                $q->where(function ($inner) {
                    $inner->whereNull('role')
                        ->orWhereNotIn('role', ['admin', 'staff']);
                });
            }
            foreach ($q->orderByDesc('id')->limit($limit)->get() as $row) {
                $rows[] = [
                    'id' => (int) ($row->id ?? 0),
                    'name' => trim((string) ($row->name ?? '').' '.(string) ($row->last_name ?? '')),
                    'phone' => (string) ($row->phone ?? ''),
                    'email' => (string) ($row->email ?? ''),
                    'username' => (string) ($row->username ?? ''),
                    'created_at' => (string) ($row->created_at ?? ''),
                ];
            }
        } catch (\Throwable) {
            return [];
        }

        return $rows;
    }

    /** @return array<string, mixed>|null */
    public static function findUser(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('users')) {
                return null;
            }
            $row = \Illuminate\Support\Facades\DB::table('users')->where('id', $userId)->first();
            if (! $row) {
                return null;
            }

            return [
                'id' => (int) ($row->id ?? 0),
                'name' => trim((string) ($row->name ?? '').' '.(string) ($row->last_name ?? '')),
                'phone' => (string) ($row->phone ?? ''),
                'email' => (string) ($row->email ?? ''),
                'username' => (string) ($row->username ?? ''),
                'city' => (string) ($row->city ?? ''),
                'address' => (string) ($row->address ?? ''),
                'created_at' => (string) ($row->created_at ?? ''),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed>|null */
    public static function setTicketStatus(string $id, string $status): ?array
    {
        if (! array_key_exists($status, self::ticketStatuses())) {
            return null;
        }
        $state = self::state();
        foreach ($state['tickets'] as $i => $row) {
            if ((string) ($row['id'] ?? '') !== $id) {
                continue;
            }
            $row['status'] = $status;
            $row['updated_at'] = date('c');
            $state['tickets'][$i] = $row;
            self::save($state);

            return $row;
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function ticketsFor(int $userId, bool $all = false): array
    {
        $rows = [];
        foreach (self::state()['tickets'] as $row) {
            if ($all || (int) ($row['user_id'] ?? 0) === $userId) {
                $rows[] = $row;
            }
        }

        return array_reverse($rows);
    }
}
