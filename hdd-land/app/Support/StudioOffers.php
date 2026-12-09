<?php

namespace App\Support;

/**
 * Sellable studio items. Published toman prices come from StudioPriceList.
 * Every URL points at a real page on this site.
 */
class StudioOffers
{
    public const PRICE_LABEL = 'قیمت اعلام می‌شود';

    /** @return list<array<string, mixed>> */
    public static function design(): array
    {
        $rows = [];
        $services = class_exists(StudioDesignCopy::class) ? StudioDesignCopy::services() : [];
        foreach ($services as $row) {
            $slug = (string) ($row['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $rows[] = self::withPublishedPrice([
                'sku' => 'design-'.$slug,
                'kind' => 'design',
                'slug' => $slug,
                'title' => (string) ($row['title'] ?? ''),
                'short' => (string) ($row['short'] ?? ''),
                'url' => '/design/'.$slug,
                'sell_url' => '/pay/start?sku=design-'.$slug,
                'price' => '',
                'price_label' => self::PRICE_LABEL,
                'commission' => $slug === 'corporate' ? 10 : 8,
            ]);
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public static function software(): array
    {
        $rows = [];
        if (class_exists(StudioAccountingCopy::class)) {
            foreach (StudioAccountingCopy::industries() as $row) {
                $slug = (string) ($row['slug'] ?? '');
                if ($slug === '') {
                    continue;
                }
                $rows[] = self::withPublishedPrice([
                    'sku' => 'acc-'.$slug,
                    'kind' => 'accounting',
                    'slug' => $slug,
                    'title' => (string) ($row['title'] ?? ''),
                    'short' => (string) ($row['short'] ?? ''),
                    'url' => '/computer-accounting/'.$slug,
                    'sell_url' => '/pay/start?sku=acc-'.$slug,
                    'price' => '',
                    'price_label' => self::PRICE_LABEL,
                    'commission' => $slug === 'corporate' ? 10 : 8,
                ]);
            }
        }
        // بسته همه نسخه‌ها از جدول قیمت منتشرشده
        if (class_exists(StudioPriceList::class)) {
            $bundle = StudioPriceList::find('acc-all');
            if ($bundle !== null) {
                $rows[] = [
                    'sku' => $bundle['sku'],
                    'kind' => 'bundle',
                    'slug' => 'all',
                    'title' => $bundle['title'],
                    'short' => 'همه نسخه‌های حسابداری کامپیوتر',
                    'url' => $bundle['url'] ?: '/computer-accounting#prices',
                    'sell_url' => '/pay/start?sku='.$bundle['sku'],
                    'price' => (string) (int) $bundle['price'],
                    'price_label' => $bundle['price_label'],
                    'commission' => 8,
                ];
            }
        }
        foreach (self::medical() as $row) {
            $rows[] = $row;
        }
        $rows[] = self::withPublishedPrice([
            'sku' => 'acc-web',
            'kind' => 'accounting-web',
            'slug' => 'web',
            'title' => 'حسابداری وب تعمیرگاه',
            'short' => 'دفتر تحت وب تعمیرکاران و وصل به قبض',
            'url' => '/accounting',
            'sell_url' => '/pay/start?sku=acc-web',
            'price' => '',
            'price_label' => self::PRICE_LABEL,
            'commission' => 8,
        ]);
        $rows[] = self::withPublishedPrice([
            'sku' => 'repair-shop',
            'kind' => 'repair',
            'slug' => 'repair-shop',
            'title' => 'سایت مدیریت تعمیرگاه',
            'short' => 'پذیرش، ارجاع، انبار و کارتابل نیرو',
            'url' => '/repair-shop',
            'sell_url' => '/pay/start?sku=repair-shop',
            'price' => '',
            'price_label' => self::PRICE_LABEL,
            'commission' => 8,
        ]);

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public static function medical(): array
    {
        $rows = [
            [
                'sku' => 'med-beauty',
                'kind' => 'medical',
                'slug' => 'beauty',
                'title' => 'نرم‌افزار پزشکی زیبایی',
                'short' => 'نوبت، پرونده و حساب کلینیک زیبایی',
                'url' => '/software/medical-beauty',
                'sell_url' => '/pay/start?sku=med-beauty',
                'price' => '',
                'price_label' => self::PRICE_LABEL,
                'commission' => 12,
            ],
            [
                'sku' => 'med-physio',
                'kind' => 'medical',
                'slug' => 'physiotherapy',
                'title' => 'نرم‌افزار فیزیوتراپی',
                'short' => 'نوبت واحد، پرونده و شرح حال کلینیک فیزیوتراپی',
                'url' => '/software/medical-physiotherapy',
                'sell_url' => '/pay/start?sku=med-physio',
                'price' => '',
                'price_label' => self::PRICE_LABEL,
                'commission' => 12,
            ],
            [
                'sku' => 'med-psych',
                'kind' => 'medical',
                'slug' => 'psychology',
                'title' => 'نرم‌افزار روانشناسی',
                'short' => 'نوبت، جلسه و پرونده مرکز روانشناسی',
                'url' => '/software/medical-psychology',
                'sell_url' => '/pay/start?sku=med-psych',
                'price' => '',
                'price_label' => self::PRICE_LABEL,
                'commission' => 12,
            ],
            [
                'sku' => 'med-dental',
                'kind' => 'medical',
                'slug' => 'dental',
                'title' => 'نرم‌افزار دندانپزشکی',
                'short' => 'نوبت یونیت، چارت دندانی و پرونده مطب',
                'url' => '/software/medical-dental',
                'sell_url' => '/pay/start?sku=med-dental',
                'price' => '',
                'price_label' => self::PRICE_LABEL,
                'commission' => 12,
            ],
        ];

        return array_map([self::class, 'withPublishedPrice'], $rows);
    }

    /**
     * Fill price/price_label from StudioPriceList when a published SKU exists.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected static function withPublishedPrice(array $row): array
    {
        if (! class_exists(StudioPriceList::class)) {
            return $row;
        }
        $priced = StudioPriceList::find((string) ($row['sku'] ?? ''));
        if ($priced === null) {
            return $row;
        }
        $row['title'] = $priced['title'] ?: $row['title'];
        $row['url'] = $priced['url'] ?: $row['url'];
        $row['price'] = (string) (int) $priced['price'];
        $row['price_label'] = $priced['price_label'];

        return $row;
    }

    /**
     * Published addon prices for customer desk / pay (from StudioPriceList).
     *
     * @return list<array<string, mixed>>
     */
    public static function addons(): array
    {
        if (! class_exists(StudioPriceList::class)) {
            return [];
        }
        $rows = [];
        foreach (StudioPriceList::addons() as $row) {
            $priced = StudioPriceList::find((string) $row['sku']);
            if ($priced === null) {
                continue;
            }
            $rows[] = [
                'sku' => $priced['sku'],
                'kind' => 'addon',
                'slug' => $priced['sku'],
                'title' => $priced['title'],
                'short' => 'افزونه حسابداری کامپیوتر',
                'url' => $priced['url'] ?: '/computer-accounting#prices',
                'sell_url' => '/pay/start?sku='.$priced['sku'],
                'price' => (string) (int) $priced['price'],
                'price_label' => $priced['price_label'],
                'commission' => 8,
            ];
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public static function catalog(): array
    {
        $saved = class_exists(StudioStaffDesk::class) ? StudioStaffDesk::priceMap() : [];
        $rows = [];
        foreach (array_merge(self::design(), self::software(), self::addons()) as $row) {
            $over = $saved[$row['sku']] ?? null;
            if (is_array($over)) {
                if (($over['price'] ?? null) !== null && (int) $over['price'] > 0) {
                    $row['price'] = (string) (int) $over['price'];
                    $row['price_label'] = number_format((int) $over['price']).' تومان';
                }
                if (($over['commission'] ?? null) !== null) {
                    $row['commission'] = (float) $over['commission'];
                }
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $sku): ?array
    {
        foreach (self::catalog() as $row) {
            if (($row['sku'] ?? '') === $sku) {
                return $row;
            }
        }
        if (class_exists(StudioPriceList::class)) {
            $priced = StudioPriceList::find($sku);
            if ($priced !== null) {
                return [
                    'sku' => $priced['sku'],
                    'kind' => $priced['kind'] ?? 'addon',
                    'slug' => $priced['sku'],
                    'title' => $priced['title'],
                    'short' => '',
                    'url' => $priced['url'] ?: '/computer-accounting#prices',
                    'sell_url' => '/pay/start?sku='.$priced['sku'],
                    'price' => (string) (int) $priced['price'],
                    'price_label' => $priced['price_label'],
                    'commission' => 8,
                ];
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $offer
     *  @return array{price:int,rate:float,share:int,source:string,base:float}
     */
    public static function quote(array $offer, int $userId = 0): array
    {
        $base = (float) ($offer['commission'] ?? 0);
        $person = class_exists(StudioStaffDesk::class) ? StudioStaffDesk::personRate($userId) : null;
        $rate = $person ?? $base;
        $price = (int) preg_replace('/\D+/', '', (string) ($offer['price'] ?? '')) ?: 0;
        $share = $price > 0 ? (int) round($price * $rate / 100) : 0;

        return [
            'price' => $price,
            'rate' => $rate,
            'share' => $share,
            'source' => $person !== null ? 'person' : 'software',
            'base' => $base,
        ];
    }

    public static function priceText(array $row): string
    {
        $price = trim((string) ($row['price'] ?? ''));

        return $price !== '' ? $price : self::PRICE_LABEL;
    }
}
