<?php

namespace App\Support;

/**
 * Customer-facing accounting copy from the HDD Land site-content pack (v1.35.67).
 * Site URLs stay on /computer-accounting; source slugs are mapped here.
 */
class StudioSiteContent
{
    /** @var array<string, mixed>|null */
    private static ?array $catalog = null;

    /** @return array<string, string> site slug => source edition slug */
    public static function siteMap(): array
    {
        return [
            'shop' => 'retail',
            'corporate' => 'company',
            'supermarket' => 'supermarket',
            'distribution' => 'distribution',
            'service' => 'service',
            'manufacturing' => 'production',
            'technicians' => 'repair',
            'restaurant' => 'restaurant',
            'cafe' => 'cafe',
            'contracting' => 'contracting',
            'automation' => 'office',
            'data-migration' => 'data-migration',
        ];
    }

    public static function sourceSlug(string $siteSlug): ?string
    {
        return self::siteMap()[$siteSlug] ?? null;
    }

    public static function siteSlug(string $sourceSlug): ?string
    {
        $flip = array_flip(self::siteMap());

        return $flip[$sourceSlug] ?? null;
    }

    /** @return array<string, mixed> */
    public static function catalog(): array
    {
        if (self::$catalog !== null) {
            return self::$catalog;
        }
        $path = resource_path('data/site-content/site-content.json');
        $raw = is_file($path) ? file_get_contents($path) : false;
        $data = is_string($raw) ? json_decode($raw, true) : null;
        self::$catalog = is_array($data) ? $data : [];

        return self::$catalog;
    }

    /** @return array<string, mixed>|null */
    public static function editionForSite(string $siteSlug): ?array
    {
        $source = self::sourceSlug($siteSlug);
        if ($source === null) {
            return null;
        }

        return self::edition($source);
    }

    /** @return array<string, mixed>|null */
    public static function edition(string $sourceSlug): ?array
    {
        foreach (self::catalog()['editions'] ?? [] as $row) {
            if (($row['slug'] ?? '') === $sourceSlug) {
                $row['site_slug'] = self::siteSlug($sourceSlug);
                $row['url'] = '/computer-accounting/'.($row['site_slug'] ?? $sourceSlug);

                return $row;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function editions(): array
    {
        $out = [];
        foreach (self::catalog()['editions'] ?? [] as $row) {
            $source = (string) ($row['slug'] ?? '');
            $row['site_slug'] = self::siteSlug($source);
            $row['url'] = '/computer-accounting/'.($row['site_slug'] ?? $source);
            $out[] = $row;
        }

        return $out;
    }

    /** @return array{code:string,title:string,count:int,features:list<array<string, mixed>>}|null */
    public static function featuresForSite(string $siteSlug): ?array
    {
        $source = self::sourceSlug($siteSlug);
        if ($source === null) {
            return null;
        }
        $file = $source;
        $path = resource_path('data/site-content/features/'.$file.'.json');
        $raw = is_file($path) ? file_get_contents($path) : false;
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($data)) {
            return null;
        }

        return $data;
    }

    /**
     * @return list<array{group:string,sections:list<array{section:string,items:list<array<string, mixed>>}>}>
     */
    public static function groupedFeatures(string $siteSlug): array
    {
        $pack = self::featuresForSite($siteSlug);
        $groups = [];
        foreach ($pack['features'] ?? [] as $item) {
            $group = (string) ($item['group'] ?? 'سایر');
            $section = (string) ($item['section'] ?? '');
            if (! isset($groups[$group])) {
                $groups[$group] = [];
            }
            if (! isset($groups[$group][$section])) {
                $groups[$group][$section] = [];
            }
            $groups[$group][$section][] = $item;
        }
        $out = [];
        foreach ($groups as $group => $sections) {
            $rows = [];
            foreach ($sections as $section => $items) {
                $rows[] = ['section' => (string) $section, 'items' => $items];
            }
            $out[] = ['group' => (string) $group, 'sections' => $rows];
        }

        return $out;
    }

    public static function asksBeforeBuying(string $siteSlug): bool
    {
        return ! in_array($siteSlug, ['automation', 'data-migration'], true);
    }

    /** @return list<array{label:string,url:string}> */
    public static function guideLinks(): array
    {
        return [
            ['label' => 'حسابداری تحت وب', 'url' => '/computer-accounting/web'],
            ['label' => 'شبکه و کلاینت', 'url' => '/computer-accounting/network'],
            ['label' => 'تفاوت نسخه‌ها', 'url' => '/computer-accounting/compare'],
            ['label' => 'تفاوت وب و کامپیوتر', 'url' => '/computer-accounting/web-vs-desktop'],
            ['label' => 'برنامهٔ اندروید', 'url' => '/computer-accounting/android'],
            ['label' => 'پرسش‌های پرتکرار', 'url' => '/computer-accounting/faq'],
            ['label' => 'مهاجرت داده', 'url' => '/computer-accounting/data-migration'],
        ];
    }
}
