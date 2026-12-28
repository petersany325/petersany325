<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Personalizable icon shortcut dock (میانبر) for staff — especially technicians.
 */
class StaffShortcutDock
{
    public const MAX = 10;

    /**
     * Flat catalog of menu items the user may pin.
     *
     * @return list<array{id:string,label:string,route:string,mark:string,hint:string,group:string,tone:string}>
     */
    public static function catalog(User $user): array
    {
        $out = [];
        $seen = [];

        foreach (NavMenu::forUser($user) as $group) {
            $tone = NavMenu::tone((string) ($group['key'] ?? ''));
            $groupLabel = (string) ($group['label'] ?? '');

            $children = is_array($group['children'] ?? null) ? $group['children'] : [];
            if ($children === []) {
                $route = (string) ($group['route'] ?? '');
                if ($route !== '' && Route::has($route) && empty($seen[$route])) {
                    $seen[$route] = true;
                    $out[] = [
                        'id' => $route,
                        'label' => $groupLabel,
                        'route' => $route,
                        'mark' => (string) ($group['mark'] ?? '•'),
                        'hint' => (string) ($group['hint'] ?? ''),
                        'group' => $groupLabel,
                        'tone' => $tone,
                    ];
                }
                continue;
            }

            foreach ($children as $child) {
                $route = (string) ($child['route'] ?? '');
                if ($route === '' || ! Route::has($route) || ! empty($seen[$route])) {
                    continue;
                }
                $perm = $child['permission'] ?? null;
                if (is_string($perm) && $perm !== '' && ! self::childAllowed($user, $perm)) {
                    continue;
                }
                $seen[$route] = true;
                $out[] = [
                    'id' => $route,
                    'label' => (string) ($child['label'] ?? $route),
                    'route' => $route,
                    'mark' => (string) ($child['mark'] ?? ($group['mark'] ?? '•')),
                    'hint' => (string) ($child['hint'] ?? ''),
                    'group' => $groupLabel,
                    'tone' => $tone,
                ];
            }
        }

        return $out;
    }

    /**
     * @return list<array{id:string,label:string,default_label:string,route:string,mark:string,hint:string,group:string,tone:string,url:string,active:bool}>
     */
    public static function forUser(User $user): array
    {
        $catalog = collect(self::catalog($user))->keyBy('id');
        $saved = self::resolveItems($user, $catalog->keys()->all());

        $items = [];
        foreach ($saved as $entry) {
            $row = $catalog->get($entry['id']);
            if (! $row) {
                continue;
            }
            $route = $row['route'];
            $label = $entry['label'] !== '' ? $entry['label'] : $row['label'];
            $items[] = array_merge($row, [
                'label' => $label,
                'default_label' => $row['label'],
                'url' => route($route),
                'active' => request()->routeIs($route),
            ]);
            if (count($items) >= self::MAX) {
                break;
            }
        }

        return $items;
    }

    /**
     * @param  list<mixed>  $ids
     * @return list<array{id:string,label:string}>
     */
    public static function sanitizeIds(User $user, array $ids): array
    {
        $allowed = collect(self::catalog($user))->keyBy('id');
        $clean = [];
        $seen = [];
        foreach ($ids as $raw) {
            $id = '';
            $label = '';
            if (is_array($raw)) {
                $id = trim((string) ($raw['id'] ?? ''));
                $label = trim((string) ($raw['label'] ?? ''));
            } else {
                $id = trim((string) $raw);
            }
            if ($id === '' || ! $allowed->has($id) || isset($seen[$id])) {
                continue;
            }
            $default = (string) ($allowed[$id]['label'] ?? '');
            if ($label === '' || $label === $default) {
                $label = '';
            }
            $label = mb_substr($label, 0, 40);
            $seen[$id] = true;
            $clean[] = ['id' => $id, 'label' => $label];
            if (count($clean) >= self::MAX) {
                break;
            }
        }

        return $clean;
    }

    /**
     * @return list<string>
     */
    public static function defaultsFor(User $user): array
    {
        $preferred = match ($user->role) {
            'technician' => [
                'attendance.index',
                'handoffs.index',
                'receptions.search',
                'receptions.create',
                'parts.index',
                'daily-logs.index',
            ],
            'receptionist' => [
                'attendance.index',
                'receptions.create',
                'receptions.search',
                'receptions.index',
                'deliveries.group',
                'customers.index',
            ],
            'intern' => [
                'attendance.index',
                'daily-logs.index',
                'dashboard',
            ],
            default => [
                'attendance.index',
                'dashboard',
                'receptions.search',
                'handoffs.index',
                'daily-logs.index',
            ],
        };

        $allowed = array_fill_keys(collect(self::catalog($user))->pluck('id')->all(), true);
        $out = [];
        foreach ($preferred as $id) {
            if (! empty($allowed[$id])) {
                $out[] = $id;
            }
        }
        if ($out === []) {
            foreach (array_keys($allowed) as $id) {
                $out[] = $id;
                if (count($out) >= 5) {
                    break;
                }
            }
        }

        return array_slice($out, 0, self::MAX);
    }

    /**
     * @param  list<string>  $catalogIds
     * @return list<array{id:string,label:string}>
     */
    private static function resolveItems(User $user, array $catalogIds): array
    {
        $saved = $user->ui_shortcuts;
        if (is_array($saved) && $saved !== []) {
            $allowed = array_fill_keys($catalogIds, true);
            $out = [];
            $seen = [];
            foreach ($saved as $raw) {
                $id = '';
                $label = '';
                if (is_array($raw)) {
                    $id = trim((string) ($raw['id'] ?? ''));
                    $label = trim((string) ($raw['label'] ?? ''));
                } else {
                    $id = trim((string) $raw);
                }
                if ($id === '' || empty($allowed[$id]) || isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                $out[] = ['id' => $id, 'label' => mb_substr($label, 0, 40)];
                if (count($out) >= self::MAX) {
                    break;
                }
            }
            if ($out !== []) {
                return $out;
            }
        }

        return array_map(
            fn (string $id) => ['id' => $id, 'label' => ''],
            self::defaultsFor($user)
        );
    }

    private static function childAllowed(User $user, string $permissionExpr): bool
    {
        foreach (preg_split('/\|/', $permissionExpr) ?: [] as $p) {
            $p = trim($p);
            if ($p !== '' && $user->canAccess($p)) {
                return true;
            }
        }

        return false;
    }
}
