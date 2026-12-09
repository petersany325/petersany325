<?php

namespace App\Support;

/**
 * Operations desk for role=manager — tickets, purchases, licenses, support, chat.
 * Not full site admin.
 */
class StudioManagerDesk
{
    public const MANAGER_CAP = 10;

    /** @return list<array{label:string,url:string,icon:string,match:string}> */
    public static function menu(): array
    {
        return [
            ['label' => 'میز مدیر', 'url' => '/manager/desk', 'icon' => '▣', 'match' => 'manager/desk'],
            ['label' => 'تیکت‌ها', 'url' => '/manager/desk/tickets', 'icon' => '✉', 'match' => 'manager/desk/tickets'],
            ['label' => 'سفارش خرید', 'url' => '/manager/desk/orders', 'icon' => '☰', 'match' => 'manager/desk/orders'],
            ['label' => 'لایسنس', 'url' => '/manager/desk/licenses', 'icon' => '🔑', 'match' => 'manager/desk/licenses'],
            ['label' => 'پشتیبانی مشتری', 'url' => '/manager/desk/support', 'icon' => '?', 'match' => 'manager/desk/support'],
            ['label' => 'چت آنلاین', 'url' => '/manager/desk/chat', 'icon' => '💬', 'match' => 'manager/desk/chat'],
        ];
    }

    /** @return list<array{label:string,url:string,icon:string,match:string}> */
    public static function mobileMenu(): array
    {
        $want = ['manager/desk', 'manager/desk/tickets', 'manager/desk/orders', 'manager/desk/licenses', 'manager/desk/chat'];
        $out = [];
        foreach (self::menu() as $item) {
            if (in_array($item['match'], $want, true)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    public static function activeManagerCount(): int
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('staff_members')) {
                return 0;
            }

            return (int) \Illuminate\Support\Facades\DB::table('staff_members')
                ->where('role', 'manager')
                ->where('is_active', 1)
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function canAddManager(): bool
    {
        return self::activeManagerCount() < self::MANAGER_CAP;
    }
}
