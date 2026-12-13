<?php

namespace App\Support;

use Plugins\Studio\src\Support\StudioSms;

/**
 * Customer law: purchase, manual approval when no bank gateway,
 * license request file, install file, and sold versus unsold totals.
 */
class StudioWorkflow
{
    public const KEY = 'studio_customer_workflow';

    public const STAFF_CAP = 20;

    /** @return array{purchases:list<array<string,mixed>>,licenses:list<array<string,mixed>>} */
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
            'purchases' => is_array($raw['purchases'] ?? null) ? $raw['purchases'] : [],
            'licenses' => is_array($raw['licenses'] ?? null) ? $raw['licenses'] : [],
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

    /** @param  array<string, mixed>  $offer */
    public static function requestPurchase(int $userId, string $name, string $phone, array $offer, string $gateway): array
    {
        $state = self::state();
        $row = [
            'id' => 'P-'.date('ymdHis').'-'.substr(bin2hex(random_bytes(2)), 0, 4),
            'user_id' => $userId,
            'name' => mb_substr($name, 0, 80),
            'phone' => $phone,
            'sku' => (string) ($offer['sku'] ?? ''),
            'title' => (string) ($offer['title'] ?? ''),
            'amount' => (int) ($offer['price'] ?? 0),
            'gateway' => $gateway,
            'status' => 'pending_approval',
            'created_at' => date('c'),
        ];
        $state['purchases'][] = $row;
        self::save($state);

        return $row;
    }

    /** @return list<array<string, mixed>> */
    public static function purchasesFor(int $userId, bool $all = false): array
    {
        $rows = [];
        foreach (self::state()['purchases'] as $row) {
            if ($all || (int) ($row['user_id'] ?? 0) === $userId) {
                $rows[] = $row;
            }
        }

        return array_reverse($rows);
    }

    /** @return array<string, mixed>|null */
    public static function setPurchaseStatus(string $id, string $status): ?array
    {
        if (! in_array($status, ['pending_approval', 'approved', 'rejected', 'paid'], true)) {
            return null;
        }
        $state = self::state();
        foreach ($state['purchases'] as $i => $row) {
            if ((string) ($row['id'] ?? '') !== $id) {
                continue;
            }
            $row['status'] = $status;
            $row['updated_at'] = date('c');
            $state['purchases'][$i] = $row;
            self::save($state);

            return $row;
        }

        return null;
    }

    public static function requestLicense(int $userId, string $name, string $phone, string $storedPath, string $original): array
    {
        $state = self::state();
        $row = [
            'id' => 'L-'.date('ymdHis').'-'.substr(bin2hex(random_bytes(2)), 0, 4),
            'user_id' => $userId,
            'name' => mb_substr($name, 0, 80),
            'phone' => $phone,
            'request_file' => $storedPath,
            'request_name' => mb_substr($original, 0, 120),
            'install_file' => '',
            'install_name' => '',
            'status' => 'received',
            'created_at' => date('c'),
        ];
        $state['licenses'][] = $row;
        self::save($state);
        if (class_exists(StudioNotify::class)) {
            StudioNotify::ticketOpened([
                'id' => $row['id'],
                'subject' => 'درخواست لایسنس',
                'name' => $name,
                'phone' => $phone,
            ]);
        }

        return $row;
    }

    /** @return list<array<string, mixed>> */
    public static function licensesFor(int $userId, bool $all = false): array
    {
        $rows = [];
        foreach (self::state()['licenses'] as $row) {
            if ($all || (int) ($row['user_id'] ?? 0) === $userId) {
                $rows[] = $row;
            }
        }

        return array_reverse($rows);
    }

    /** @return array<string, mixed>|null */
    public static function findLicense(string $id): ?array
    {
        foreach (self::state()['licenses'] as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    public static function attachInstall(string $id, string $storedPath, string $original): ?array
    {
        $state = self::state();
        foreach ($state['licenses'] as $i => $row) {
            if ((string) ($row['id'] ?? '') !== $id) {
                continue;
            }
            $row['install_file'] = $storedPath;
            $row['install_name'] = mb_substr($original, 0, 120);
            $row['status'] = 'install_ready';
            $row['updated_at'] = date('c');
            $state['licenses'][$i] = $row;
            self::save($state);
            if (class_exists(StudioNotify::class)) {
                $phone = StudioSms::normalizePhone((string) ($row['phone'] ?? ''));
                if ($phone !== '') {
                    StudioNotify::send($phone, 'فایل نصب برای '.$row['id'].' در کارتابل آماده دانلود است.');
                }
            }

            return $row;
        }

        return null;
    }

    /** @return array{sold_count:int,sold_total:int,unsold_count:int,unsold_total:int} */
    public static function salesReport(): array
    {
        $soldCount = 0;
        $soldTotal = 0;
        try {
            foreach (StudioStaffDesk::state()['sales'] as $row) {
                $status = (string) ($row['status'] ?? 'recorded');
                if (in_array($status, ['rejected', 'cancelled', 'void'], true)) {
                    continue;
                }
                $soldCount++;
                $soldTotal += (int) ($row['price'] ?? $row['amount'] ?? 0);
            }
        } catch (\Throwable) {
        }
        $unsoldCount = 0;
        $unsoldTotal = 0;
        foreach (self::state()['purchases'] as $row) {
            if (($row['status'] ?? '') === 'paid' || ($row['status'] ?? '') === 'approved') {
                continue;
            }
            $unsoldCount++;
            $unsoldTotal += (int) ($row['amount'] ?? 0);
        }

        return [
            'sold_count' => $soldCount,
            'sold_total' => $soldTotal,
            'unsold_count' => $unsoldCount,
            'unsold_total' => $unsoldTotal,
        ];
    }

    public static function storeUpload(\Illuminate\Http\UploadedFile $file, string $folder): ?string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        if (! in_array($ext, ['pdf', 'txt', 'zip', 'png', 'jpg', 'jpeg', 'webp', 'doc', 'docx'], true)) {
            return null;
        }
        if ($file->getSize() > 8_000_000) {
            return null;
        }
        $dir = storage_path('app/studio-files/'.$folder);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = date('YmdHis').'-'.bin2hex(random_bytes(3)).'.'.$ext;
        $file->move($dir, $name);

        return $folder.'/'.$name;
    }
}
