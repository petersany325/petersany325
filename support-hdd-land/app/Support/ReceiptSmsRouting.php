<?php

namespace App\Support;

/**
 * One recipient per receipt SMS.
 *
 * Water-card types that are not a representative stay on the customer phone
 * saved on the receipt (the regular customer, or the companion stored as that
 * customer). A representative exit reads the logged-in user's phone and never
 * falls back to the customer. Creating a receipt on behalf of a representative
 * still texts that customer, and does not also text a coworker.
 */
class ReceiptSmsRouting
{
    public static function isRepresentativeAdmission(?string $admissionType): bool
    {
        $value = self::normalize($admissionType);

        return $value === 'نماینده' || $value === 'نمایندگی';
    }

    public static function isExitEvent(?string $statusKey, ?string $receptionStatus, bool $onPrice = false): bool
    {
        if (self::normalize($statusKey) === 'delivered') {
            return true;
        }

        if (self::normalize($receptionStatus) !== 'delivered') {
            return false;
        }

        return $onPrice || in_array(self::normalize($statusKey), ['price_set', 'cost_approval'], true);
    }

    /**
     * @return array{phone:?string,audience:string,exclusive:bool,missing:string}
     */
    public static function customerAudience(
        ?string $admissionType,
        ?string $customerPhone,
        ?string $actorPhone,
        bool $exitEvent,
    ): array {
        $representative = self::isRepresentativeAdmission($admissionType);

        if ($representative && $exitEvent) {
            $phone = trim((string) $actorPhone);

            return [
                'phone' => $phone !== '' ? $phone : null,
                'audience' => 'representative',
                'exclusive' => true,
                'missing' => 'شماره نماینده در حساب کاربر موجود نیست.',
            ];
        }

        $phone = trim((string) $customerPhone);

        return [
            'phone' => $phone !== '' ? $phone : null,
            'audience' => 'customer',
            'exclusive' => $representative,
            'missing' => 'شماره موبایل مشتری موجود نیست.',
        ];
    }

    public static function groupExitPhone(bool $allRepresentative, string $typedPhone, ?string $actorPhone): string
    {
        if ($allRepresentative) {
            $actor = trim((string) $actorPhone);
            if ($actor !== '') {
                return $actor;
            }
        }

        return $typedPhone;
    }

    private static function normalize(?string $value): string
    {
        $value = trim((string) $value);

        return strtr($value, ['ي' => 'ی', 'ك' => 'ک']);
    }
}
