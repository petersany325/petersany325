<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\NetworkReferral;
use App\Models\Partner;
use App\Models\ProductLicense;
use App\Models\Reception;
use App\Support\LicenseStatus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Licensed-shop partner network: auto peers from active licenses + cross-shop receipt referral.
 * Seller hub stores network_referrals; customer shops talk via LICENSE_SERVER API.
 */
class PartnerNetworkService
{
    public const DEFAULT_HUB_ORG_NAME = 'سرزمین هارد مرکز تخصصی بازیابی اطلاعات و تعمیرات هارد دیسک';

    /** @return array{ok:bool,message:string,count?:int} */
    public function syncPeers(): array
    {
        try {
            if ($this->isSellerHub()) {
                $this->ensureHubNetworkLicense();
            }
            $peers = $this->fetchPeers();
        } catch (Throwable $e) {
            Log::warning('partner_peers_sync_failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'همگام‌سازی همکاران ناموفق: '.$e->getMessage()];
        }

        $seenDomains = [];
        $n = 0;
        foreach ($peers as $peer) {
            $domain = ProductLicense::normalizeDomain((string) ($peer['domain'] ?? ''));
            $org = trim((string) ($peer['org_name'] ?? $peer['shop_name'] ?? $peer['customer_name'] ?? $peer['name'] ?? ''));
            if ($domain === '' && $org === '') {
                continue;
            }
            if ($domain !== '') {
                $seenDomains[] = $domain;
            }
            $partner = null;
            if ($domain !== '') {
                $partner = Partner::query()->where('domain', $domain)->first();
            }
            if (! $partner && $org !== '') {
                $partner = Partner::query()->where('org_name', $org)->where('source', 'license')->first();
            }
            if (! $partner) {
                $partner = new Partner();
            }
            $name = $org !== '' ? $org : ($domain !== '' ? $domain : 'همکار');
            $address = trim((string) ($peer['address'] ?? '')) ?: null;
            $isNew = ! $partner->exists;
            $partner->fill([
                'name' => $name,
                'org_name' => $org !== '' ? $org : $name,
                'shop_name' => $name,
                'phone' => trim((string) ($peer['customer_phone'] ?? $peer['phone'] ?? '')) ?: null,
                'address' => $address,
                'domain' => $domain !== '' ? $domain : $partner->domain,
                // Never store/show peer license serial on colleague shops.
                'license_key' => null,
                'code' => $domain !== '' ? $domain : ($org !== '' ? $org : $partner->code),
                'source' => 'license',
                'last_synced_at' => now(),
            ]);
            if ($isNew) {
                $partner->is_active = true;
                $partner->notes = 'همکار شبکه — نمایش با اسم مجموعه (سریال لایسنس مخفی است)';
                if ($this->partnersHaveManualInactive()) {
                    $partner->manual_inactive = false;
                }
            } elseif ($this->partnersHaveManualInactive() && ! $partner->manual_inactive) {
                $partner->is_active = true;
            }
            $partner->save();
            $partner->ensureCustomer();
            $n++;
        }

        if ($seenDomains !== []) {
            Partner::query()
                ->where('source', 'license')
                ->where('is_active', true)
                ->where(function ($q) use ($seenDomains) {
                    $q->whereNull('domain')->orWhereNotIn('domain', $seenDomains);
                })
                ->update(['is_active' => false]);
        } elseif ($peers === []) {
            Partner::query()->where('source', 'license')->where('is_active', true)->update(['is_active' => false]);
        }

        return ['ok' => true, 'message' => $n.' همکار شبکه (با اسم مجموعه) همگام شد.', 'count' => $n];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchPeers(): array
    {
        if ($this->isSellerHub()) {
            $this->ensureHubNetworkLicense();
            $selfDomain = $this->selfDomain();

            return ProductLicense::query()
                ->where('status', 'active')
                ->where('network_visible', true)
                ->whereNotNull('domain')
                ->where('domain', '!=', '')
                ->when($selfDomain !== '', fn ($q) => $q->where('domain', '!=', $selfDomain))
                ->orderByRaw('COALESCE(NULLIF(org_name, ""), customer_name)')
                ->get()
                ->map(fn (ProductLicense $l) => $this->licenseToPeerArray($l))
                ->all();
        }

        $auth = $this->licenseAuthPayload();
        if ($auth === null) {
            return [];
        }
        $server = rtrim((string) config('license.server'), '/');
        $response = Http::timeout(25)->asForm()->acceptJson()->post($server.'/license/network/peers', $auth);
        $json = $response->json();
        if (! is_array($json) || ($json['ok'] ?? false) !== true) {
            throw new \RuntimeException(is_array($json) ? (string) ($json['message'] ?? 'پاسخ نامعتبر') : 'HTTP '.$response->status());
        }

        return array_values(is_array($json['peers'] ?? null) ? $json['peers'] : []);
    }

    /**
     * Send full receipt snapshot to peer shop via seller hub.
     *
     * @return array{ok:bool,message:string,uuid?:string}
     */
    public function sendReferral(Reception $reception, Partner $toPartner, ?string $note = null): array
    {
        $reception->loadMissing('customer');
        $customer = $reception->customer;
        if (! $toPartner->domain && ! $toPartner->license_key) {
            return ['ok' => false, 'message' => 'همکار مقصد دامنه شبکه ندارد.'];
        }

        $payload = [
            'origin' => [
                'receipt_no' => $reception->receipt_no,
                'ticket_no' => $reception->ticket_no,
                'note' => $note,
            ],
            'customer' => [
                'name' => $customer?->name,
                'phone' => $customer?->phone,
                'alias' => $customer?->alias,
                'gender' => $customer?->gender,
                'national_code' => $customer?->national_code,
                'job' => $customer?->job,
                'address' => $customer?->address,
                'notes' => $customer?->notes,
            ],
            'device' => [
                'product_name' => $reception->product_name,
                'brand' => $reception->brand,
                'model' => $reception->model,
                'serial_number' => $reception->serial_number,
                'lock_code' => $reception->lock_code,
                'accessories' => $reception->accessories,
                'appearance_notes' => $reception->appearance_notes,
                'reported_fault' => $reception->reported_fault,
                'hdd_capacity' => $reception->hdd_capacity,
                'estimated_cost' => $reception->estimated_cost,
                'admission_type' => $reception->admission_type,
                'service_type' => $reception->service_type,
                'repair_type' => $reception->repair_type,
                'delivered_by' => $reception->delivered_by,
                'referrer' => $reception->referrer,
                'technician_notes' => $reception->technician_notes,
            ],
            'from_shop' => [
                'name' => $this->hubOrgName(),
                'org_name' => $this->hubOrgName(),
                'address' => $this->hubAddress(),
                'domain' => $this->selfDomain(),
                // Do not include license_key in peer payload.
            ],
        ];

        if ($this->isSellerHub()) {
            $to = ProductLicense::query()
                ->where('status', 'active')
                ->where('network_visible', true)
                ->when($toPartner->license_key, fn ($q) => $q->where('license_key', ProductLicense::normalizeKey((string) $toPartner->license_key)))
                ->when(! $toPartner->license_key && $toPartner->domain, fn ($q) => $q->where('domain', ProductLicense::normalizeDomain((string) $toPartner->domain)))
                ->first();
            if (! $to) {
                return ['ok' => false, 'message' => 'لایسنس فعال مقصد در شبکه پیدا نشد (یا عضویت شبکه خاموش است).'];
            }
            $row = NetworkReferral::query()->create([
                'from_license_id' => null,
                'to_license_id' => $to->id,
                'from_domain' => $this->selfDomain(),
                'to_domain' => $to->domain,
                'from_shop_name' => $this->hubOrgName(),
                'to_shop_name' => $to->networkDisplayName(),
                'origin_receipt_no' => $reception->receipt_no,
                'origin_ticket_no' => $reception->ticket_no,
                'status' => NetworkReferral::STATUS_PENDING,
                'payload' => $this->withAuthenticatedSender($payload, $this->selfDomain(), $this->hubOrgName(), $this->hubAddress()),
            ]);
            $uuid = $row->uuid;
        } else {
            $auth = $this->licenseAuthPayload();
            if ($auth === null) {
                return ['ok' => false, 'message' => 'لایسنس این نصب برای شبکه تنظیم نشده است.'];
            }
            $server = rtrim((string) config('license.server'), '/');
            $response = Http::timeout(30)->asForm()->acceptJson()->post($server.'/license/network/referrals', array_merge($auth, [
                'to_license_key' => (string) ($toPartner->license_key ?? ''),
                'to_domain' => (string) ($toPartner->domain ?? ''),
                'origin_receipt_no' => (string) $reception->receipt_no,
                'origin_ticket_no' => (string) $reception->ticket_no,
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]));
            $json = $response->json();
            if (! is_array($json) || ($json['ok'] ?? false) !== true) {
                return ['ok' => false, 'message' => is_array($json) ? (string) ($json['message'] ?? 'ارسال ارجاع ناموفق') : 'HTTP '.$response->status()];
            }
            $uuid = (string) ($json['uuid'] ?? '');
        }

        $tech = trim((string) $reception->technician_notes);
        if ($note) {
            $tech = trim($tech."\n".'ارجاع شبکه به '.$toPartner->displayName().': '.$note);
        }
        $reception->update([
            'partner_flow' => Reception::PARTNER_FLOW_OUTBOUND,
            'partner_referred_to_id' => $toPartner->id,
            'partner_referred_at' => now(),
            'partner_network_ref' => $uuid !== '' ? $uuid : $reception->partner_network_ref,
            'partner_approval_status' => 'sent',
            'status' => $reception->status === 'delivered' ? $reception->status : 'waiting_part',
            'technician_notes' => $tech !== '' ? $tech : $reception->technician_notes,
        ]);

        return ['ok' => true, 'message' => 'ارجاع به «'.$toPartner->displayName().'» ارسال شد. منتظر تأیید منشی مقصد.', 'uuid' => $uuid];
    }

    /**
     * Pull pending inbound referrals from hub and create local draft receptions for secretary approval.
     *
     * @return array{ok:bool,message:string,created?:int}
     */
    public function pullInbox(): array
    {
        try {
            $items = $this->fetchInbox();
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'دریافت ارجاع‌ها ناموفق: '.$e->getMessage()];
        }

        $created = 0;
        foreach ($items as $item) {
            $uuid = (string) ($item['uuid'] ?? '');
            if ($uuid === '') {
                continue;
            }
            if (Reception::query()->where('partner_network_ref', $uuid)->exists()) {
                continue;
            }
            $payload = is_array($item['payload'] ?? null) ? $item['payload'] : [];
            $partner = $this->upsertPartnerFromShop($item);
            $custData = is_array($payload['customer'] ?? null) ? $payload['customer'] : [];
            $device = is_array($payload['device'] ?? null) ? $payload['device'] : [];
            $origin = is_array($payload['origin'] ?? null) ? $payload['origin'] : [];

            // Keep the claimed end-customer off the live customer record until the secretary approves.
            $customer = Customer::query()->create([
                'name' => trim((string) ($custData['name'] ?? '')) ?: 'مشتری ارجاع شبکه',
                'phone' => $this->holdingCustomerPhone($uuid),
                'alias' => $custData['alias'] ?? null,
                'gender' => $custData['gender'] ?? null,
                'national_code' => $custData['national_code'] ?? null,
                'job' => $custData['job'] ?? null,
                'address' => $custData['address'] ?? null,
                'notes' => trim((string) ($custData['notes'] ?? '')."\n".'ارجاع شبکه از '.$partner->displayName()),
            ]);

            $peerReceipt = trim((string) ($origin['receipt_no'] ?? ($item['origin_receipt_no'] ?? '')));
            $localReceipt = Reception::nextReceiptNo();
            // Avoid issuing a local draft that already equals the peer receipt number.
            $guard = 0;
            while ($peerReceipt !== '' && $this->sameReceiptNo($localReceipt, $peerReceipt) && $guard < 30) {
                $localReceipt = $this->bumpReceiptCandidate($localReceipt);
                $guard++;
            }

            Reception::query()->create([
                'ticket_no' => Reception::nextTicketNo(),
                'receipt_no' => $localReceipt,
                'customer_id' => $customer->id,
                'partner_id' => $partner->id,
                'partner_flow' => Reception::PARTNER_FLOW_INBOUND,
                'partner_receipt_role' => Reception::PARTNER_ROLE_PRIMARY,
                'partner_peer_receipt_no' => $peerReceipt !== '' ? $peerReceipt : null,
                'partner_end_customer_note' => $origin['note'] ?? null,
                'partner_approval_status' => 'pending',
                'partner_network_ref' => $uuid,
                'partner_payload' => $payload,
                'product_name' => $device['product_name'] ?? null,
                'brand' => $device['brand'] ?? null,
                'model' => $device['model'] ?? null,
                'serial_number' => $device['serial_number'] ?? null,
                'lock_code' => $device['lock_code'] ?? null,
                'accessories' => $device['accessories'] ?? null,
                'appearance_notes' => $device['appearance_notes'] ?? null,
                'reported_fault' => $device['reported_fault'] ?? null,
                'hdd_capacity' => $device['hdd_capacity'] ?? null,
                'estimated_cost' => $device['estimated_cost'] ?? 0,
                'admission_type' => $device['admission_type'] ?? null,
                'service_type' => $device['service_type'] ?? null,
                'repair_type' => $device['repair_type'] ?? null,
                'delivered_by' => $device['delivered_by'] ?? null,
                'technician_notes' => $device['technician_notes'] ?? null,
                'referrer' => 'ارجاع شبکه: '.$partner->displayName(),
                // منتظر ورود قطعه / تأیید منشی
                'status' => 'waiting_part',
                'custody' => 'front_desk',
                'created_by' => auth()->id(),
                'received_at' => now(),
            ]);
            $created++;
            $this->ackPulled($uuid);
        }

        return ['ok' => true, 'message' => $created > 0 ? ($created.' ارجاع جدید — منتظر قطعه و تأیید منشی.') : 'ارجاع معلقی نبود.', 'created' => $created];
    }

    /**
     * Secretary confirms part arrived + details match.
     * Creates: (1) primary ops receipt for this shop, (2) secondary accounting receipt for origin partner.
     *
     * @return array{ok:bool,message:string}
     */
    public function approveInbound(Reception $reception): array
    {
        if ($reception->partner_approval_status !== 'pending' || $reception->isPartnerSecondary()) {
            return ['ok' => false, 'message' => 'این قبض در انتظار تأیید شبکه نیست.'];
        }

        $peer = trim((string) $reception->partner_peer_receipt_no);
        if ($peer === '') {
            return ['ok' => false, 'message' => 'خطای قبض: شماره قبض نماینده مبدأ ثبت نشده است.'];
        }

        // Peer receipt must not already exist as a local receipt in this shop.
        $peerClash = Reception::withTrashed()
            ->where('id', '!=', $reception->id)
            ->where('receipt_no', $peer)
            ->exists();
        if ($peerClash) {
            return ['ok' => false, 'message' => 'خطای قبض: شماره قبض نماینده مبدأ («'.$peer.'») با قبض این مجموعه یکسان/تکراری است.'];
        }

        // Local shop receipt must differ from peer receipt.
        $local = trim((string) $reception->receipt_no);
        if ($local === '' || $this->sameReceiptNo($local, $peer)) {
            $local = Reception::nextReceiptNo();
            $guard = 0;
            while ($this->sameReceiptNo($local, $peer) && $guard < 30) {
                $local = $this->bumpReceiptCandidate($local);
                $guard++;
            }
            if ($this->sameReceiptNo($local, $peer)) {
                return ['ok' => false, 'message' => 'خطای قبض: نتوانستیم قبض جدید متمایز از قبض نماینده بسازیم. پیشوند قبض را در تنظیمات عوض کنید.'];
            }
        }

        $holdingId = (int) $reception->customer_id;
        $customer = $this->resolveInboundCustomer($reception);

        // On confirm: finalize primary ops receipt for this shop and enter repair cycle.
        $reception->update([
            'receipt_no' => $local,
            'customer_id' => $customer->id,
            'partner_peer_receipt_no' => $peer,
            'partner_receipt_role' => Reception::PARTNER_ROLE_PRIMARY,
            'partner_approval_status' => 'approved',
            'status' => 'received',
            'received_at' => $reception->received_at ?: now(),
        ]);
        $this->discardHoldingCustomer($holdingId, (int) $customer->id);
        $decided = $this->decideRemote($reception, true);

        $secondaryNo = null;
        try {
            $secondary = $this->ensureSecondaryPartnerReceipt($reception->fresh(['partner', 'customer']), $peer);
            $secondaryNo = $secondary?->receipt_no;
        } catch (Throwable $e) {
            Log::warning('partner_secondary_receipt_failed', [
                'reception_id' => $reception->id,
                'error' => $e->getMessage(),
            ]);
        }

        $msg = 'تأیید شد. قبض اولیه این مجموعه «'.$local.'» و قبض مبدأ نماینده «'.$peer.'» ثبت شد.';
        if ($secondaryNo) {
            $msg .= ' قبض ثانویه حسابداری همکار «'.$secondaryNo.'» ساخته شد.';
        }
        $msg .= ' ادامه تعمیر طبق روند داخلی؛ برگشت فقط بعد از هزینه + حسابداری/خروج.';
        if (! $decided) {
            $msg .= ' اعلام تأیید به شبکه ناموفق بود؛ هنگام برگشت دوباره تلاش می‌شود.';
        }

        return ['ok' => true, 'message' => $msg];
    }

    /**
     * Secondary receipt: accounting/tracking row for the sending partner shop (not for technician cartable).
     */
    private function ensureSecondaryPartnerReceipt(Reception $primary, string $peerReceiptNo): ?Reception
    {
        if (! $primary->partner_id) {
            return null;
        }
        $existing = Reception::withTrashed()
            ->where('partner_primary_reception_id', $primary->id)
            ->where('partner_receipt_role', Reception::PARTNER_ROLE_SECONDARY)
            ->first();
        if ($existing) {
            // Staff may have moved the accounting copy to trash. The unique network ref stays reserved.
            return $existing->trashed() ? null : $existing;
        }

        $partner = $primary->partner;
        if (! $partner) {
            return null;
        }
        $partnerCustomer = $partner->ensureCustomer();

        $secReceipt = Reception::nextReceiptNo();
        $guard = 0;
        while (
            ($this->sameReceiptNo($secReceipt, $peerReceiptNo)
                || $this->sameReceiptNo($secReceipt, (string) $primary->receipt_no))
            && $guard < 30
        ) {
            $secReceipt = $this->bumpReceiptCandidate($secReceipt);
            $guard++;
        }

        return Reception::query()->create([
            'ticket_no' => Reception::nextTicketNo(),
            'receipt_no' => $secReceipt,
            'customer_id' => $partnerCustomer->id,
            'partner_id' => $partner->id,
            'partner_flow' => Reception::PARTNER_FLOW_INBOUND,
            'partner_receipt_role' => Reception::PARTNER_ROLE_SECONDARY,
            'partner_primary_reception_id' => $primary->id,
            'partner_peer_receipt_no' => $peerReceiptNo !== '' ? $peerReceiptNo : $primary->receipt_no,
            'partner_end_customer_note' => 'قبض ثانویه برای همکار مبدأ — متصل به قبض اولیه '.$primary->receipt_no,
            'partner_approval_status' => 'approved',
            'partner_network_ref' => $primary->partner_network_ref
                ? ((string) $primary->partner_network_ref).'#secondary'
                : null,
            'partner_payload' => $primary->partner_payload,
            'product_name' => $primary->product_name,
            'brand' => $primary->brand,
            'model' => $primary->model,
            'serial_number' => $primary->serial_number,
            'lock_code' => $primary->lock_code,
            'accessories' => $primary->accessories,
            'appearance_notes' => $primary->appearance_notes,
            'reported_fault' => $primary->reported_fault,
            'hdd_capacity' => $primary->hdd_capacity,
            'estimated_cost' => $primary->estimated_cost,
            'admission_type' => $primary->admission_type,
            'service_type' => $primary->service_type,
            'repair_type' => $primary->repair_type,
            'referrer' => 'قبض ثانویه شبکه — همکار '.$partner->displayName(),
            'status' => 'received',
            'custody' => 'front_desk',
            'created_by' => auth()->id(),
            'received_at' => now(),
        ]);
    }

    /** @return array{ok:bool,message:string} */
    public function rejectInbound(Reception $reception, string $reason = ''): array
    {
        if ($reception->partner_approval_status !== 'pending' || $reception->isPartnerSecondary()) {
            return ['ok' => false, 'message' => 'این قبض در انتظار تأیید شبکه نیست.'];
        }
        $holdingId = (int) $reception->customer_id;
        $reception->update([
            'partner_approval_status' => 'rejected',
            'partner_reject_reason' => $reason !== '' ? $reason : 'رد توسط منشی مقصد — ناهماهنگی مشخصات/قطعه',
            'partner_returned_at' => now(),
            'status' => 'cancelled',
        ]);
        $this->discardHoldingCustomer($holdingId, 0);
        $decided = $this->decideRemote($reception, false, $reason);

        return [
            'ok' => true,
            'message' => $decided
                ? 'قبض رد شد و به همکار مبدأ برگشت.'
                : 'قبض در این مجموعه رد شد، اما اعلام رد به شبکه ناموفق بود.',
        ];
    }

    /**
     * After repair + cost + SMS + accounting/exit readiness: return workflow to originating colleague.
     *
     * @return array{ok:bool,message:string}
     */
    public function returnToOrigin(Reception $reception): array
    {
        if ($reception->isPartnerInbound()
            && ! $reception->isPartnerSecondary()
            && $reception->partner_approval_status === 'returned_to_origin') {
            if (! $this->ensureReferralAccepted($reception) || ! $this->notifyReturned($reception)) {
                return ['ok' => false, 'message' => 'برگشت در این مجموعه ثبت شده، اما اعلام به شبکه ناموفق بود. دوباره تلاش کنید.'];
            }
            $this->markReturnNotified($reception);

            return ['ok' => true, 'message' => 'برگشت قبلاً ثبت شده بود و اعلام شبکه انجام شد.'];
        }

        if ($reason = $reception->partnerReturnBlockReason()) {
            return ['ok' => false, 'message' => $reason];
        }

        if (! $this->ensureReferralAccepted($reception)) {
            return ['ok' => false, 'message' => 'تأیید ارجاع در شبکه ثبت نشد. قبض هنوز برگشت‌خورده ثبت نشد.'];
        }

        if (! $this->notifyReturned($reception)) {
            return ['ok' => false, 'message' => 'اعلام برگشت به شبکه ناموفق بود. قبض هنوز برگشت‌خورده ثبت نشد.'];
        }

        $keepDelivered = $reception->status === 'delivered';
        $returned = [
            'partner_approval_status' => 'returned_to_origin',
            'partner_returned_at' => now(),
            'status' => $keepDelivered ? 'delivered' : 'ready',
        ];
        if (Schema::hasColumn('receptions', 'partner_return_notified')) {
            $returned['partner_return_notified'] = true;
        }
        $reception->update($returned);

        Reception::query()
            ->where('partner_primary_reception_id', $reception->id)
            ->where('partner_receipt_role', Reception::PARTNER_ROLE_SECONDARY)
            ->update($returned);

        return ['ok' => true, 'message' => 'ارجاع برگشت به همکار مبدأ ثبت شد. مبدأ می‌تواند خروج/تحویل به مشتری را انجام دهد.'];
    }

    /**
     * Refresh outbound referral statuses from hub (accepted/rejected/returned).
     *
     * @return array{ok:bool,message:string,updated?:int}
     */
    public function refreshOutboundReceipt(Reception $reception): void
    {
        if ($reception->partner_flow !== Reception::PARTNER_FLOW_OUTBOUND || ! $reception->partner_network_ref) {
            return;
        }
        if (in_array((string) $reception->partner_approval_status, ['rejected', 'returned_to_origin', 'returned'], true)) {
            return;
        }
        $info = $this->fetchReferralStatusInfo((string) $reception->partner_network_ref);
        if (! $info) {
            return;
        }
        $this->applyOutboundReferralStatus($reception, $info);
        $reception->refresh();
    }

    public function refreshOutboundStatuses(): array
    {
        $outbound = Reception::query()
            ->where('partner_flow', Reception::PARTNER_FLOW_OUTBOUND)
            ->whereNotNull('partner_network_ref')
            ->whereNotIn('partner_approval_status', ['rejected', 'returned_to_origin', 'returned'])
            ->latest('id')
            ->limit(80)
            ->get();
        if ($outbound->isEmpty()) {
            return ['ok' => true, 'message' => 'ارسالی برای پیگیری نبود.', 'updated' => 0];
        }

        $updated = 0;
        foreach ($outbound as $r) {
            $info = $this->fetchReferralStatusInfo((string) $r->partner_network_ref);
            if (! $info) {
                continue;
            }
            if ($this->applyOutboundReferralStatus($r, $info)) {
                $updated++;
            }
        }

        return ['ok' => true, 'message' => $updated.' وضعیت ارجاع به‌روز شد.', 'updated' => $updated];
    }

    private function sameReceiptNo(string $a, string $b): bool
    {
        return mb_strtoupper(trim($a)) === mb_strtoupper(trim($b));
    }

    private function bumpReceiptCandidate(string $current): string
    {
        if (preg_match('/^(.*?)(\d+)$/', $current, $m)) {
            $prefix = $m[1];
            $num = (int) $m[2];
            $width = strlen($m[2]);
            for ($i = 1; $i <= 50; $i++) {
                $candidate = $prefix.str_pad((string) ($num + $i), $width, '0', STR_PAD_LEFT);
                if (! Reception::withTrashed()->where('receipt_no', $candidate)->exists()) {
                    return $candidate;
                }
            }
        }

        return Reception::nextReceiptNo();
    }

    public function isSellerHub(): bool
    {
        return LicenseStatus::isSellerSite() || trim((string) config('license.key')) === '';
    }

    /**
     * Ensure seller hub appears in colleague search with public org name + address (never serial).
     */
    public function ensureHubNetworkLicense(): ?ProductLicense
    {
        if (! $this->isSellerHub()) {
            return null;
        }
        $domain = $this->selfDomain();
        if ($domain === '') {
            return null;
        }

        $orgName = $this->hubOrgName();
        $address = $this->hubAddress();
        $phone = trim((string) AppSetting::getValue('invoice_phones', ''));
        if ($phone !== '' && str_contains($phone, '|')) {
            $phone = trim(explode('|', $phone)[0]);
        }

        $hub = ProductLicense::query()
            ->where('domain', $domain)
            ->where('plan_code', 'hub')
            ->orderByDesc('id')
            ->first();
        if (! $hub) {
            $hub = ProductLicense::query()
                ->where('domain', $domain)
                ->orderByDesc('id')
                ->get()
                ->first(function (ProductLicense $license) {
                    $meta = is_array($license->meta) ? $license->meta : [];

                    return ! empty($meta['is_network_hub']);
                });
        }

        if (! $hub) {
            $hub = ProductLicense::query()->create([
                'license_key' => ProductLicense::generateKey(),
                'customer_name' => $orgName,
                'org_name' => $orgName,
                'customer_phone' => $phone !== '' ? $phone : null,
                'address' => $address !== '' ? $address : null,
                'domain' => $domain,
                'product' => 'hddland-repair',
                'plan_code' => 'hub',
                'plan_label' => 'هاب شبکه',
                'plan_months' => null,
                'price_toman' => 0,
                'status' => 'active',
                'network_visible' => true,
                'token' => bin2hex(random_bytes(16)),
                'activated_at' => now(),
                'notes' => 'هویت شبکه فروشنده — فقط برای فهرست همکاران',
                'meta' => ['is_network_hub' => true],
            ]);
        } else {
            $meta = is_array($hub->meta) ? $hub->meta : [];
            $meta['is_network_hub'] = true;
            $hub->fill([
                'org_name' => $orgName,
                'customer_name' => $hub->customer_name ?: $orgName,
                'address' => $address !== '' ? $address : $hub->address,
                'customer_phone' => $phone !== '' ? $phone : $hub->customer_phone,
                'status' => 'active',
                'network_visible' => true,
                'meta' => $meta,
            ]);
            if (! $hub->token) {
                $hub->token = bin2hex(random_bytes(16));
            }
            if (! $hub->activated_at) {
                $hub->activated_at = now();
            }
            $hub->save();
        }

        return $hub;
    }

    /** @return array{org_name:string,address:string,domain:string,phone:?string} */
    public function hubIdentity(): array
    {
        return [
            'org_name' => $this->hubOrgName(),
            'address' => $this->hubAddress(),
            'domain' => $this->selfDomain(),
            'phone' => trim((string) AppSetting::getValue('invoice_phones', '')) ?: null,
        ];
    }

    public function hubOrgName(): string
    {
        $custom = trim((string) AppSetting::getValue('network_org_name', ''));
        if ($custom !== '') {
            return $custom;
        }
        if ($this->isSellerHub()) {
            return self::DEFAULT_HUB_ORG_NAME;
        }
        $shop = trim((string) AppSetting::getValue('invoice_shop_name', ''));

        return $shop !== '' ? $shop : shop_name();
    }

    public function hubAddress(): string
    {
        $custom = trim((string) AppSetting::getValue('network_address', ''));
        if ($custom !== '') {
            return $custom;
        }

        return trim((string) AppSetting::getValue('invoice_address', ''));
    }

    /** @return array<string, mixed> */
    public function licenseToPeerArray(ProductLicense $l): array
    {
        return [
            // Never expose license serial to peer shops.
            'org_name' => $l->networkDisplayName(),
            'domain' => $l->domain,
            'address' => $l->address,
            'customer_name' => $l->networkDisplayName(),
            'shop_name' => $l->networkDisplayName(),
            'customer_phone' => $l->customer_phone,
            'plan_label' => $l->plan_label,
            'last_check_at' => optional($l->last_check_at)?->toIso8601String(),
        ];
    }

    private function selfDomain(): string
    {
        $d = trim((string) config('license.domain'));
        if ($d === '') {
            $d = (string) (request()?->getHost() ?: '');
        }

        return ProductLicense::normalizeDomain($d);
    }

    private function selfLicenseKey(): string
    {
        return ProductLicense::normalizeKey((string) config('license.key'));
    }

    /** @return array<string,string>|null */
    private function licenseAuthPayload(): ?array
    {
        $key = trim((string) config('license.key'));
        $token = trim((string) config('license.token'));
        $domain = $this->selfDomain();
        if ($key === '' || $token === '' || $domain === '') {
            return null;
        }

        return [
            'license_key' => ProductLicense::normalizeKey($key),
            'domain' => $domain,
            'token' => $token,
            'product' => 'hddland-repair',
            'version' => (string) config('updates.version', '1.0.0'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchInbox(): array
    {
        if ($this->isSellerHub()) {
            // Seller shop itself is not a licensed peer by default; inbox empty unless matching domain licenses.
            $domain = $this->selfDomain();
            $license = ProductLicense::query()->where('status', 'active')->where('domain', $domain)->first();
            if (! $license) {
                return [];
            }

            return NetworkReferral::query()
                ->where('to_license_id', $license->id)
                ->whereIn('status', [NetworkReferral::STATUS_PENDING, NetworkReferral::STATUS_AWAITING])
                ->latest('id')
                ->limit(40)
                ->get()
                ->map(fn (NetworkReferral $r) => [
                    'uuid' => $r->uuid,
                    'origin_receipt_no' => $r->origin_receipt_no,
                    'from_shop_name' => $r->from_shop_name,
                    'from_domain' => $r->from_domain,
                    'payload' => $r->payload,
                ])
                ->all();
        }

        $auth = $this->licenseAuthPayload();
        if ($auth === null) {
            return [];
        }
        $server = rtrim((string) config('license.server'), '/');
        $response = Http::timeout(30)->asForm()->acceptJson()->post($server.'/license/network/referrals/inbox', $auth);
        $json = $response->json();
        if (! is_array($json) || ($json['ok'] ?? false) !== true) {
            throw new \RuntimeException(is_array($json) ? (string) ($json['message'] ?? 'پاسخ نامعتبر') : 'HTTP '.$response->status());
        }

        return array_values(is_array($json['items'] ?? null) ? $json['items'] : []);
    }

    private function ackPulled(string $uuid): void
    {
        if ($this->isSellerHub()) {
            NetworkReferral::query()->where('uuid', $uuid)->where('status', NetworkReferral::STATUS_PENDING)
                ->update(['status' => NetworkReferral::STATUS_AWAITING, 'pulled_at' => now()]);

            return;
        }
        $auth = $this->licenseAuthPayload();
        if ($auth === null) {
            return;
        }
        $server = rtrim((string) config('license.server'), '/');
        try {
            Http::timeout(20)->asForm()->acceptJson()->post($server.'/license/network/referrals/ack', array_merge($auth, [
                'uuid' => $uuid,
            ]));
        } catch (Throwable $e) {
            Log::warning('partner_ack_failed', ['uuid' => $uuid, 'error' => $e->getMessage()]);
        }
    }

    private function decideRemote(Reception $reception, bool $accept, string $reason = ''): bool
    {
        $uuid = (string) $reception->partner_network_ref;
        if ($uuid === '') {
            return false;
        }
        $wanted = $accept ? NetworkReferral::STATUS_ACCEPTED : NetworkReferral::STATUS_REJECTED;
        if ($this->isSellerHub()) {
            $row = NetworkReferral::query()->where('uuid', $uuid)->first();
            if (! $row) {
                return false;
            }
            if ($row->status === $wanted || ($accept && $row->status === NetworkReferral::STATUS_RETURNED)) {
                return true;
            }
            if (! in_array($row->status, [NetworkReferral::STATUS_PENDING, NetworkReferral::STATUS_AWAITING], true)) {
                return false;
            }
            $row->update([
                'status' => $wanted,
                'reject_reason' => $accept ? null : ($reason !== '' ? $reason : 'رد شد'),
                'dest_receipt_no' => $accept ? $reception->receipt_no : null,
                'decided_at' => now(),
            ]);

            return true;
        }
        $auth = $this->licenseAuthPayload();
        if ($auth === null) {
            return false;
        }
        $server = rtrim((string) config('license.server'), '/');
        try {
            $response = Http::timeout(25)->asForm()->acceptJson()->post($server.'/license/network/referrals/decide', array_merge($auth, [
                'uuid' => $uuid,
                'decision' => $accept ? 'accepted' : 'rejected',
                'reject_reason' => $reason,
                'dest_receipt_no' => (string) $reception->receipt_no,
            ]));
            $json = $response->json();

            return is_array($json) && ($json['ok'] ?? false) === true;
        } catch (Throwable $e) {
            Log::warning('partner_decide_failed', ['uuid' => $uuid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    private function ensureReferralAccepted(Reception $reception): bool
    {
        $uuid = (string) $reception->partner_network_ref;
        if ($uuid === '') {
            return false;
        }
        if ($this->isSellerHub()) {
            $row = NetworkReferral::query()->where('uuid', $uuid)->first();
            if (! $row) {
                return false;
            }
            if (in_array($row->status, [NetworkReferral::STATUS_ACCEPTED, NetworkReferral::STATUS_RETURNED], true)) {
                return true;
            }

            return $this->decideRemote($reception, true);
        }
        $info = $this->fetchReferralStatusInfo($uuid);
        if ($info === null) {
            // Status lookup failed. The return endpoint can finish an already returned or still-open referral.
            return true;
        }
        $status = (string) ($info['status'] ?? '');
        if (in_array($status, [NetworkReferral::STATUS_ACCEPTED, NetworkReferral::STATUS_RETURNED], true)) {
            return true;
        }
        if ($status !== '' && ! in_array($status, [NetworkReferral::STATUS_PENDING, NetworkReferral::STATUS_AWAITING], true)) {
            return false;
        }

        return $this->decideRemote($reception, true);
    }

    private function markReturnNotified(Reception $reception): void
    {
        if (! Schema::hasColumn('receptions', 'partner_return_notified')) {
            return;
        }
        $reception->update(['partner_return_notified' => true]);
        Reception::query()
            ->where('partner_primary_reception_id', $reception->id)
            ->where('partner_receipt_role', Reception::PARTNER_ROLE_SECONDARY)
            ->update(['partner_return_notified' => true]);
    }

    private function partnersHaveManualInactive(): bool
    {
        static $has = null;
        if ($has === null) {
            $has = Schema::hasTable('partners') && Schema::hasColumn('partners', 'manual_inactive');
        }

        return $has;
    }

    /** @param  array{status?:string,reject_reason?:string,dest_receipt_no?:string}  $info */
    private function applyOutboundReferralStatus(Reception $reception, array $info): bool
    {
        $status = (string) ($info['status'] ?? '');
        if ($status === NetworkReferral::STATUS_ACCEPTED && $reception->partner_approval_status !== 'accepted') {
            $reception->update(['partner_approval_status' => 'accepted']);

            return true;
        }
        if ($status === NetworkReferral::STATUS_REJECTED && $reception->partner_approval_status !== 'rejected') {
            $reception->update([
                'partner_approval_status' => 'rejected',
                'partner_flow' => Reception::PARTNER_FLOW_RETURNED,
                'partner_returned_at' => now(),
                'partner_reject_reason' => $info['reject_reason'] ?? $reception->partner_reject_reason,
                'status' => in_array($reception->status, ['delivered', 'cancelled'], true) ? $reception->status : 'ready',
            ]);

            return true;
        }
        if ($status === NetworkReferral::STATUS_RETURNED && $reception->partner_approval_status !== 'returned') {
            $reception->update([
                'partner_approval_status' => 'returned',
                'partner_flow' => Reception::PARTNER_FLOW_RETURNED,
                'partner_returned_at' => now(),
                'status' => in_array($reception->status, ['delivered', 'cancelled'], true) ? $reception->status : 'ready',
            ]);

            return true;
        }

        return false;
    }

    /** @return array{status?:string,reject_reason?:string,dest_receipt_no?:string}|null */
    private function fetchReferralStatusInfo(string $uuid): ?array
    {
        if ($uuid === '') {
            return null;
        }
        if ($this->isSellerHub()) {
            $row = NetworkReferral::query()->where('uuid', $uuid)->first();
            if (! $row) {
                return null;
            }

            return [
                'status' => $row->status,
                'reject_reason' => (string) ($row->reject_reason ?? ''),
                'dest_receipt_no' => (string) ($row->dest_receipt_no ?? ''),
            ];
        }
        $auth = $this->licenseAuthPayload();
        if ($auth === null) {
            return null;
        }
        $server = rtrim((string) config('license.server'), '/');
        try {
            $response = Http::timeout(20)->asForm()->acceptJson()->post($server.'/license/network/referrals/status', array_merge($auth, [
                'uuid' => $uuid,
            ]));
            $json = $response->json();
            if (is_array($json) && ($json['ok'] ?? false) === true) {
                return [
                    'status' => (string) ($json['status'] ?? ''),
                    'reject_reason' => (string) ($json['reject_reason'] ?? ''),
                    'dest_receipt_no' => (string) ($json['dest_receipt_no'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
            Log::warning('partner_status_failed', ['uuid' => $uuid, 'error' => $e->getMessage()]);
        }

        return null;
    }

    private function notifyReturned(Reception $reception): bool
    {
        $uuid = (string) $reception->partner_network_ref;
        if ($uuid === '') {
            return false;
        }
        if ($this->isSellerHub()) {
            $row = NetworkReferral::query()->where('uuid', $uuid)->first();
            if (! $row) {
                return false;
            }
            if ($row->status === NetworkReferral::STATUS_RETURNED) {
                return true;
            }
            if (in_array($row->status, [NetworkReferral::STATUS_PENDING, NetworkReferral::STATUS_AWAITING], true)) {
                $row->update([
                    'status' => NetworkReferral::STATUS_ACCEPTED,
                    'dest_receipt_no' => $reception->receipt_no,
                    'decided_at' => now(),
                ]);
                $row->refresh();
            }
            if ($row->status !== NetworkReferral::STATUS_ACCEPTED) {
                return false;
            }
            $row->update([
                'status' => NetworkReferral::STATUS_RETURNED,
                'dest_receipt_no' => $reception->receipt_no,
                'decided_at' => now(),
            ]);

            return true;
        }
        $auth = $this->licenseAuthPayload();
        if ($auth === null) {
            return false;
        }
        $server = rtrim((string) config('license.server'), '/');
        try {
            $response = Http::timeout(25)->asForm()->acceptJson()->post($server.'/license/network/referrals/return', array_merge($auth, [
                'uuid' => $uuid,
                'dest_receipt_no' => (string) $reception->receipt_no,
            ]));
            $json = $response->json();

            return is_array($json) && ($json['ok'] ?? false) === true;
        } catch (Throwable $e) {
            Log::warning('partner_return_failed', ['uuid' => $uuid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function upsertPartnerFromShop(array $item): Partner
    {
        $domain = ProductLicense::normalizeDomain((string) ($item['from_domain'] ?? ''));
        $name = trim((string) ($item['from_shop_name'] ?? '')) ?: ($domain !== '' ? $domain : 'همکار شبکه');

        $partner = null;
        if ($domain !== '') {
            $partner = Partner::query()->where('domain', $domain)->first();
        }
        if (! $partner) {
            $partner = Partner::query()->where('org_name', $name)->where('source', 'license')->first();
        }
        if (! $partner) {
            $partner = new Partner();
        }
        $keepInactive = $partner->exists
            && $this->partnersHaveManualInactive()
            && (bool) $partner->manual_inactive;
        $partner->fill([
            'name' => $name,
            'org_name' => $name,
            'shop_name' => $name,
            'domain' => $domain !== '' ? $domain : $partner->domain,
            'license_key' => null,
            'code' => $domain !== '' ? $domain : $name,
            'source' => 'license',
            'is_active' => $keepInactive ? false : true,
            'last_synced_at' => now(),
            'notes' => $partner->exists ? $partner->notes : 'همکار شبکه — اسم مجموعه',
        ]);
        $partner->save();
        $partner->ensureCustomer();

        return $partner;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function withAuthenticatedSender(array $payload, string $domain, string $name, ?string $address): array
    {
        $payload['from_shop'] = [
            'name' => $name,
            'org_name' => $name,
            'address' => $address,
            'domain' => $domain,
        ];

        return $payload;
    }

    private function holdingCustomerPhone(string $uuid): string
    {
        return 'net'.substr(hash('sha256', $uuid), 0, 17);
    }

    private function discardHoldingCustomer(int $holdingId, int $keptCustomerId): void
    {
        if ($holdingId <= 0 || $holdingId === $keptCustomerId) {
            return;
        }
        $holding = Customer::query()->find($holdingId);
        if (! $holding || ! str_starts_with((string) $holding->phone, 'net')) {
            return;
        }
        $stillUsed = Reception::query()
            ->where('customer_id', $holding->id)
            ->where('status', '!=', 'cancelled')
            ->exists();
        if (! $stillUsed) {
            $holding->delete();
        }
    }

    private function resolveInboundCustomer(Reception $reception): Customer
    {
        $payload = is_array($reception->partner_payload) ? $reception->partner_payload : [];
        $custData = is_array($payload['customer'] ?? null) ? $payload['customer'] : [];
        $phone = trim((string) ($custData['phone'] ?? ''));
        $customer = $phone !== '' ? Customer::findByPhone($phone) : null;
        if ($customer && ! str_starts_with((string) $customer->phone, 'net')) {
            return $customer;
        }

        $holding = $reception->customer;
        if ($holding && str_starts_with((string) $holding->phone, 'net')) {
            $holding->update([
                'name' => trim((string) ($custData['name'] ?? '')) ?: $holding->name,
                'phone' => $phone !== '' ? $phone : $holding->phone,
                'alias' => $custData['alias'] ?? $holding->alias,
                'address' => $custData['address'] ?? $holding->address,
            ]);

            return $holding->fresh();
        }

        return Customer::query()->create([
            'name' => trim((string) ($custData['name'] ?? '')) ?: 'مشتری ارجاع شبکه',
            'phone' => $phone !== '' ? $phone : $this->holdingCustomerPhone((string) ($reception->partner_network_ref ?: uniqid())),
            'alias' => $custData['alias'] ?? null,
            'address' => $custData['address'] ?? null,
        ]);
    }
}
