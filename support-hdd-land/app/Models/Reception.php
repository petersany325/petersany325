<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reception extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ticket_no', 'receipt_no', 'batch_code', 'delivery_batch_id', 'account_code', 'admission_type', 'service_type', 'repair_type',
        'customer_id', 'partner_id', 'partner_flow', 'partner_receipt_role', 'partner_primary_reception_id',
        'partner_peer_receipt_no', 'partner_end_customer_note',
        'partner_referred_to_id', 'partner_referred_at', 'partner_returned_at', 'partner_return_notified',
        'partner_approval_status', 'partner_network_ref', 'partner_reject_reason', 'partner_payload',
        'technician_id', 'custody_technician_id', 'fault_type_id', 'created_by',
        'custody',
        'product_name', 'brand', 'model', 'serial_number', 'lock_code', 'accessories', 'appearance_notes',
        'delivered_by', 'pickup_name', 'pickup_phone', 'referrer', 'commission', 'photo_path',
        'hdd_capacity', 'capacity_changed', 'hdd_capacity_after',
        'warranty_return', 'warranty_type', 'card_number', 'warranty_end_date',
        'reported_fault', 'final_fault', 'technician_notes', 'status',
        'deposit', 'pos_amount', 'admission_fee', 'estimated_cost', 'payment_method',
        'labor_cost', 'parts_cost', 'stages_cost', 'discount', 'discount_reason', 'total_amount', 'paid_amount',
        'settlement_mode', 'settled_at', 'settlement_note',
        'exit_otp_required', 'exit_otp_verified_at', 'exit_otp_bypass_reason',
        'cost_confirmed_at',
        'cost_approval_status', 'customer_cost_approved_at', 'customer_cost_approved_amount',
        'estimated_delivery_at', 'next_visit_at', 'received_at', 'delivered_at',
        'delivery_cancelled_at', 'delivery_cancel_count',
        'deleted_by', 'delete_reason',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'delivered_at' => 'datetime',
            'delivery_cancelled_at' => 'datetime',
            'settled_at' => 'datetime',
            'exit_otp_verified_at' => 'datetime',
            'exit_otp_required' => 'boolean',
            'cost_confirmed_at' => 'datetime',
            'customer_cost_approved_at' => 'datetime',
            'estimated_delivery_at' => 'date',
            'next_visit_at' => 'date',
            'warranty_end_date' => 'date',
            'warranty_return' => 'boolean',
            'capacity_changed' => 'boolean',
            'partner_referred_at' => 'datetime',
            'partner_returned_at' => 'datetime',
            'partner_return_notified' => 'boolean',
            'partner_payload' => 'array',
            'deleted_at' => 'datetime',
        ];
    }

    public const PARTNER_FLOW_INBOUND = 'inbound';
    public const PARTNER_FLOW_OUTBOUND = 'outbound';
    public const PARTNER_FLOW_RETURNED = 'returned';

    public const PARTNER_ROLE_PRIMARY = 'primary';
    public const PARTNER_ROLE_SECONDARY = 'secondary';

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function partnerPrimary(): BelongsTo
    {
        return $this->belongsTo(self::class, 'partner_primary_reception_id');
    }

    public function partnerSecondaries(): HasMany
    {
        return $this->hasMany(self::class, 'partner_primary_reception_id');
    }

    /** شماره قبض قابل‌نمایش در گزارش‌ها (ticket_no وگرنه receipt_no). */
    public function ticketLabel(): string
    {
        $ticket = trim((string) $this->ticket_no);
        if ($ticket !== '') {
            return $ticket;
        }

        return trim((string) $this->receipt_no);
    }

    public function partnerReferredTo(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_referred_to_id');
    }

    public function isPartnerInbound(): bool
    {
        return $this->partner_flow === self::PARTNER_FLOW_INBOUND && $this->partner_id;
    }

    public function isPartnerOutbound(): bool
    {
        return $this->partner_flow === self::PARTNER_FLOW_OUTBOUND && $this->partner_referred_to_id;
    }

    public function isPartnerPendingApproval(): bool
    {
        return $this->isPartnerInbound()
            && $this->partner_approval_status === 'pending'
            && ! $this->isPartnerSecondary();
    }

    public function isPartnerPrimary(): bool
    {
        return ($this->partner_receipt_role ?: self::PARTNER_ROLE_PRIMARY) === self::PARTNER_ROLE_PRIMARY;
    }

    public function isPartnerSecondary(): bool
    {
        return $this->partner_receipt_role === self::PARTNER_ROLE_SECONDARY;
    }

    public function scopeVisibleInCustomerPortal($query)
    {
        return $query->where(function ($role) {
            $role->whereNull('partner_receipt_role')
                ->orWhere('partner_receipt_role', '!=', self::PARTNER_ROLE_SECONDARY);
        })->where(function ($inner) {
            $inner->whereNull('partner_flow')
                ->orWhere('partner_flow', '!=', self::PARTNER_FLOW_INBOUND)
                ->orWhere(function ($inbound) {
                    $inbound->where('partner_flow', self::PARTNER_FLOW_INBOUND)
                        ->where('partner_approval_status', '!=', 'pending');
                });
        });
    }

    public function isHiddenFromCustomerPortal(): bool
    {
        if ($this->isPartnerSecondary()) {
            return true;
        }

        return $this->isPartnerInbound() && $this->partner_approval_status === 'pending';
    }

    public function customerPortalCanPay(): bool
    {
        return $this->status !== 'cancelled'
            && ! $this->isHiddenFromCustomerPortal()
            && ! $this->blocksCustomerExitForPartner();
    }

    public function scopeCustomerPortalPayable($query)
    {
        return $query->visibleInCustomerPortal()
            ->where(function ($inner) {
                $inner->whereNull('partner_receipt_role')
                    ->orWhere('partner_receipt_role', '!=', self::PARTNER_ROLE_SECONDARY);
            })
            ->where(function ($inner) {
                $inner->where(function ($plain) {
                    $plain->whereNull('partner_flow')
                        ->orWhereNotIn('partner_flow', [self::PARTNER_FLOW_INBOUND, self::PARTNER_FLOW_OUTBOUND]);
                })->orWhere(function ($inbound) {
                    $inbound->where('partner_flow', self::PARTNER_FLOW_INBOUND)
                        ->whereNull('partner_id');
                })->orWhere(function ($outbound) {
                    $outbound->where('partner_flow', self::PARTNER_FLOW_OUTBOUND)
                        ->where(function ($open) {
                            $open->whereNull('partner_referred_to_id')
                                ->orWhereIn('partner_approval_status', ['returned', 'rejected', 'returned_to_origin']);
                        });
                });
            });
    }

    public function displayCustomerName(): string
    {
        $claimed = $this->claimedInboundCustomer();
        if ($claimed !== null) {
            $name = trim((string) ($claimed['name'] ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        return trim((string) ($this->customer?->name ?? '')) ?: '—';
    }

    public function displayCustomerPhone(): string
    {
        $claimed = $this->claimedInboundCustomer();
        if ($claimed !== null) {
            $phone = trim((string) ($claimed['phone'] ?? ''));
            if ($phone !== '') {
                return $phone;
            }
        }

        return trim((string) ($this->customer?->phone ?? ''));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function claimedInboundCustomer(): ?array
    {
        if (! $this->isPartnerInbound() || $this->partner_approval_status !== 'pending') {
            return null;
        }
        $payload = is_array($this->partner_payload) ? $this->partner_payload : [];
        $customer = $payload['customer'] ?? null;

        return is_array($customer) ? $customer : null;
    }

    public function canRetryPartnerReturnNotify(): bool
    {
        if (! $this->isPartnerInbound()
            || $this->isPartnerSecondary()
            || $this->partner_approval_status !== 'returned_to_origin') {
            return false;
        }
        if (! \Illuminate\Support\Facades\Schema::hasColumn('receptions', 'partner_return_notified')) {
            return true;
        }

        return ! (bool) $this->partner_return_notified;
    }

    /**
     * Destination shop may return device to origin partner only after:
     * repair finished (ready/unrepairable), cost decided, accounting settled, desk custody.
     */
    public function canReturnToPartner(): bool
    {
        if ($this->canRetryPartnerReturnNotify()) {
            return true;
        }
        if (! $this->isPartnerInbound() || $this->partner_approval_status !== 'approved') {
            return false;
        }
        if ($this->isPartnerSecondary()) {
            return false;
        }
        if (! in_array($this->status, ['ready', 'unrepairable', 'delivered'], true)) {
            return false;
        }
        if (! $this->partnerReturnAccountingReady()) {
            return false;
        }
        if ($this->status !== 'delivered'
            && in_array((string) ($this->custody ?? 'front_desk'), ['with_technician', 'returning'], true)) {
            return false;
        }

        return true;
    }

    /** Origin shop must not deliver to end-customer while device is still at partner. Destination must return the inbound receipt instead of delivering it locally. */
    public function blocksCustomerExitForPartner(): bool
    {
        if ($this->isPartnerSecondary()) {
            return true;
        }
        if ($this->isPartnerInbound()) {
            return true;
        }
        if (! $this->isPartnerOutbound()) {
            return false;
        }

        return ! in_array((string) $this->partner_approval_status, ['returned', 'rejected', 'returned_to_origin'], true);
    }

    public function partnerCustomerExitBlockReason(): ?string
    {
        if (! $this->blocksCustomerExitForPartner()) {
            return null;
        }
        if ($this->isPartnerSecondary()) {
            return 'قبض ثانویه همکار فقط برای حسابداری است؛ تحویل مشتری از این قبض انجام نمی‌شود.';
        }
        if ($this->isPartnerInbound()) {
            if ($this->partner_approval_status === 'returned_to_origin') {
                return 'این قبض به همکار مبدأ برگشت داده شده است. تحویل به مشتری نهایی در مجموعه مبدأ انجام می‌شود.';
            }

            return 'این قبض از همکار شبکه آمده است. تحویل به مشتری نهایی در مجموعه مبدأ انجام می‌شود. بعد از اتمام تعمیر، «ارجاع برگشت به همکار اول» را ثبت کنید.';
        }

        return 'این قبض هنوز نزد همکار شبکه است. تا برگشت از نماینده، خروج/تحویل مشتری قفل است.';
    }

    private function partnerReturnAccountingReady(): bool
    {
        if ($this->status === 'delivered' || $this->settled_at) {
            return true;
        }
        if ($this->hasCostDecision() || $this->remainingAmount() <= 0) {
            return $this->remainingAmount() <= 0
                || in_array((string) $this->settlement_mode, ['credit', 'waive'], true);
        }

        return false;
    }

    public function partnerReturnBlockReason(): ?string
    {
        if ($this->canReturnToPartner()) {
            return null;
        }
        if ($this->canRetryPartnerReturnNotify()) {
            return null;
        }
        if (! $this->isPartnerInbound() || $this->partner_approval_status !== 'approved') {
            return 'فقط قبض ورودی تأییدشده قابل برگشت به همکار است.';
        }
        if ($this->isPartnerSecondary()) {
            return 'برگشت فقط از قبض اولیه تعمیر انجام می‌شود.';
        }
        if (! in_array($this->status, ['ready', 'unrepairable', 'delivered'], true)) {
            return 'اول چرخه تعمیر را تمام کنید (آماده تحویل / غیرقابل تعمیر).';
        }
        if (! $this->partnerReturnAccountingReady()) {
            if (! $this->hasCostDecision() && $this->remainingAmount() > 0) {
                return 'اول هزینه را مشخص/تأیید کنید و پیامک هزینه را بفرستید.';
            }

            return 'اول حسابداری/تسویه (یا نسیه/بخشش) را ثبت کنید؛ سپس ارجاع برگشت.';
        }
        if ($this->status !== 'delivered'
            && in_array((string) ($this->custody ?? 'front_desk'), ['with_technician', 'returning'], true)) {
            return 'دستگاه هنوز نزد تعمیرکار است — اول به پذیرش برگردانید.';
        }

        return 'شرایط برگشت به همکار کامل نیست.';
    }

    public function partnerApprovalLabel(): string
    {
        return match ($this->partner_approval_status) {
            'pending' => 'منتظر قطعه / تأیید منشی',
            'approved' => $this->isPartnerSecondary()
                ? 'قبض ثانویه همکار مبدأ'
                : 'تأیید شده — قبض اولیه این مجموعه',
            'rejected' => 'رد شده / برگشت به مبدأ',
            'sent' => 'ارسال‌شده / منتظر مقصد',
            'accepted' => 'مقصد تأیید کرد',
            'returned' => 'برگشت از مقصد — آماده خروج',
            'returned_to_origin' => 'برگشت داده‌شده به مبدأ',
            default => $this->partner_approval_status ? (string) $this->partner_approval_status : '—',
        };
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public const STATUSES = [
        'received' => 'پذیرش‌شده',
        'repairing' => 'در حال تعمیر',
        'waiting_part' => 'منتظر قطعه',
        'ready' => 'آماده تحویل',
        'unrepairable' => 'غیرقابل تعمیر',
        'delivered' => 'تحویل‌شده',
        'cancelled' => 'لغو شده',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function custodyTechnician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'custody_technician_id');
    }

    public function handoffs(): HasMany
    {
        return $this->hasMany(DeviceHandoff::class);
    }

    public function workReports(): HasMany
    {
        return $this->hasMany(ReceptionWorkReport::class)->latest('id');
    }

    public function latestWorkReport()
    {
        return $this->hasOne(ReceptionWorkReport::class)->latestOfMany();
    }

    public function customerMessages(): HasMany
    {
        return $this->hasMany(CustomerMessage::class);
    }

    public function costApprovals(): HasMany
    {
        return $this->hasMany(CostApproval::class)->latest('id');
    }

    public function latestCostApproval()
    {
        return $this->hasOne(CostApproval::class)->latestOfMany();
    }

    public function custodyLabel(): string
    {
        return match ($this->custody ?? 'front_desk') {
            'with_technician' => 'نزد تعمیرکار'.($this->custodyTechnician?->name ? ' ('.$this->custodyTechnician->name.')' : ''),
            'returning' => 'در حال بازگشت به پذیرش',
            default => 'نزد پذیرش / منشی',
        };
    }

    public function faultType(): BelongsTo
    {
        return $this->belongsTo(FaultType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(ReceptionPart::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ReceptionStatusLog::class)->latest('id');
    }

    public function exitOtps(): HasMany
    {
        return $this->hasMany(ReceptionExitOtp::class)->latest('id');
    }

    public function needsExitOtp(): bool
    {
        return (bool) $this->exit_otp_required && ! $this->exit_otp_verified_at;
    }

    public function costStages(): HasMany
    {
        return $this->hasMany(ReceptionCostStage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    public function canEditParts(): bool
    {
        return ! $this->isDelivered();
    }

    public function statusLabel(): string
    {
        return SmsStatusRule::statusMap()[$this->status]
            ?? (self::STATUSES[$this->status] ?? $this->status);
    }

    public static function availableStatuses(): array
    {
        return SmsStatusRule::statusMap();
    }

    public function grossCost(): int
    {
        return max(0,
            (int) $this->labor_cost
            + (int) $this->parts_cost
            + (int) $this->stages_cost
            + (int) $this->admission_fee
        );
    }

    public function remainingAmount(): int
    {
        return max(0, (int) $this->total_amount - (int) $this->paid_amount);
    }

    /** Effective capacity after repair when it changed; otherwise intake capacity. */
    public function effectiveHddCapacity(): ?string
    {
        if ($this->capacity_changed && filled($this->hdd_capacity_after)) {
            return (string) $this->hdd_capacity_after;
        }

        return $this->hdd_capacity ? (string) $this->hdd_capacity : null;
    }

    /** Human summary for reports / portal: "1TB → 500GB" or original. */
    public function capacityLabel(): string
    {
        $before = $this->hdd_capacity ?: null;
        if ($this->capacity_changed && filled($this->hdd_capacity_after)) {
            $from = $before ?: 'نامشخص';

            return $from.' → '.$this->hdd_capacity_after.' (تغییر فضا)';
        }

        return $before ?: '—';
    }

    /**
     * Operational finance status for staff UI (independent of workflow status badge).
     *
     * settled | credit_settled | credit_open | credit_partial |
     * unpaid | partial | waived | no_charge | cancelled
     */
    public function financeStatus(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }

        $remain = $this->remainingAmount();
        $paid = (int) $this->paid_amount;
        $total = (int) $this->total_amount;
        $wasWaive = $this->settlement_mode === \App\Services\ReceptionSettlementService::MODE_WAIVE;

        if ($remain <= 0) {
            if ($total <= 0 && $paid <= 0) {
                return $wasWaive ? 'waived' : 'no_charge';
            }
            if ($wasWaive) {
                return 'waived';
            }
            if ($this->settlement_mode === \App\Services\ReceptionSettlementService::MODE_CREDIT) {
                return 'credit_settled';
            }

            return 'settled';
        }

        if ($this->isDelivered() || $this->settlement_mode === \App\Services\ReceptionSettlementService::MODE_CREDIT) {
            return $paid > 0 ? 'credit_partial' : 'credit_open';
        }

        return $paid > 0 ? 'partial' : 'unpaid';
    }

    public function financeStatusLabel(): string
    {
        return match ($this->financeStatus()) {
            'settled' => 'تسویه‌شده',
            'credit_settled' => 'نسیه تسویه‌شده',
            'credit_open' => 'نسیه — بدهی باز',
            'credit_partial' => 'نسیه — پرداخت جزئی',
            'unpaid' => 'پرداخت‌نشده',
            'partial' => 'پرداخت جزئی',
            'waived' => 'بخشش‌شده',
            'no_charge' => 'بدون مبلغ',
            'cancelled' => 'لغو',
            default => '—',
        };
    }

    /** Delivered (or credit) ticket that still has receivable remaining — can collect cash later. */
    public function canCollectDebt(): bool
    {
        return $this->status !== 'cancelled'
            && $this->remainingAmount() > 0
            && ($this->isDelivered()
                || $this->settlement_mode === \App\Services\ReceptionSettlementService::MODE_CREDIT);
    }

    public function hasCostSet(): bool
    {
        if ($this->cost_confirmed_at) {
            return true;
        }

        return ((int) $this->total_amount) > 0
            || ((int) $this->labor_cost) > 0
            || ((int) $this->parts_cost) > 0
            || ((int) $this->stages_cost) > 0;
    }

    /** Non-repairable devices are returned without a service charge. */
    public function isUnrepairable(): bool
    {
        return $this->status === 'unrepairable';
    }

    /** Customer withdrew / repair cancelled — returned without charge. */
    public function isCancelledRepair(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Exit/delivery without collecting payment: غیرقابل تعمیر یا انصراف از تعمیر.
     */
    public function isNoChargeExit(): bool
    {
        return $this->isUnrepairable() || $this->isCancelledRepair();
    }

    /**
     * Whether staff already decided cost (amount set/confirmed) OR the ticket is
     * exempt (unrepairable / cancelled) and needs no charge before exit.
     */
    public function hasCostDecision(): bool
    {
        if ($this->isNoChargeExit()) {
            return true;
        }

        return $this->hasCostSet();
    }

    public function confirmCost(): void
    {
        $this->forceFill(['cost_confirmed_at' => now()])->save();
    }

    public function deliveryBatch(): BelongsTo
    {
        return $this->belongsTo(DeliveryBatch::class);
    }

    public function recalculateTotals(): void
    {
        $partsCost = (int) $this->parts()->sum('total_price');
        $stagesCost = (int) $this->costStages()
            ->whereIn('status', ['draft', 'pending_approval', 'approved', 'waived'])
            ->sum('amount');
        $total = $partsCost + $stagesCost + (int) $this->labor_cost + (int) $this->admission_fee - (int) $this->discount;
        $paid = (int) $this->payments()->sum('amount');

        $this->forceFill([
            'parts_cost' => $partsCost,
            'stages_cost' => $stagesCost,
            'total_amount' => max(0, $total),
            'paid_amount' => $paid,
        ])->save();
    }

    public static function nextTicketNo(): string
    {
        $prefix = 'SH-'.now()->format('ymd');
        // Include soft-deleted rows: unique index still holds their ticket_no.
        $last = static::withTrashed()
            ->where('ticket_no', 'like', $prefix.'-%')
            ->orderByDesc('ticket_no')
            ->value('ticket_no');

        $seq = $last ? ((int) substr((string) $last, -4)) + 1 : 1;

        // Skip any rare collisions (race / odd legacy formats).
        for ($i = 0; $i < 50; $i++) {
            $candidate = $prefix.'-'.str_pad((string) ($seq + $i), 4, '0', STR_PAD_LEFT);
            $exists = static::withTrashed()->where('ticket_no', $candidate)->exists();
            if (! $exists) {
                return $candidate;
            }
        }

        return $prefix.'-'.str_pad((string) (time() % 10000), 4, '0', STR_PAD_LEFT).'-'.random_int(10, 99);
    }

    /**
     * Per-install receipt prefix (e.g. T-20N for one shop, R for others).
     * Never hardcode a single shop brand into all customer installs.
     */
    public static function receiptPrefix(): string
    {
        $configured = trim((string) AppSetting::getValue('receipt_prefix', ''));
        if ($configured !== '') {
            return self::normalizeReceiptPrefix($configured);
        }

        // Legacy installs that already issued T-20N receipts keep that prefix
        // until an admin sets a custom value in Settings.
        if (static::withTrashed()->where('receipt_no', 'like', 'T-20N%')->exists()) {
            return 'T-20N';
        }

        return 'R';
    }

    public static function normalizeReceiptPrefix(string $prefix): string
    {
        $prefix = trim($prefix);
        // Allow Latin letters, digits, hyphen — customer-facing receipt codes.
        $prefix = preg_replace('/[^A-Za-z0-9\-]/', '', $prefix) ?? '';
        $prefix = strtoupper(substr($prefix, 0, 12));

        return $prefix !== '' ? $prefix : 'R';
    }

    public static function nextReceiptNo(): string
    {
        $prefix = self::receiptPrefix();
        $max = 999; // next => {prefix}1000

        // Include soft-deleted rows so we never reuse a unique receipt_no.
        $dbMax = (int) (static::withTrashed()
            ->where('receipt_no', 'like', $prefix.'%')
            ->selectRaw('MAX(CAST(SUBSTRING(receipt_no, ?) AS UNSIGNED)) as m', [strlen($prefix) + 1])
            ->value('m') ?? 0);

        $seq = max($max, $dbMax) + 1;
        for ($i = 0; $i < 50; $i++) {
            $candidate = $prefix.($seq + $i);
            if (! static::withTrashed()->where('receipt_no', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.$seq.'R'.random_int(10, 99);
    }
}
