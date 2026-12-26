<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Partner extends Model
{
    protected $fillable = [
        'name', 'phone', 'address', 'shop_name', 'org_name', 'code', 'domain', 'license_key', 'source',
        'notes', 'is_active', 'manual_inactive', 'customer_id', 'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'manual_inactive' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function receptions(): HasMany
    {
        return $this->hasMany(Reception::class);
    }

    public function displayName(): string
    {
        $org = trim((string) ($this->org_name ?? ''));
        if ($org !== '') {
            return $org;
        }
        $shop = trim((string) $this->shop_name);
        $name = trim((string) $this->name);
        if ($shop !== '' && $shop !== $name) {
            return $name.' — '.$shop;
        }

        return $name !== '' ? $name : (string) ($this->domain ?: 'همکار');
    }

    /**
     * Ensure a Customer row exists so accounting can settle with the partner shop if needed.
     */
    public function ensureCustomer(): Customer
    {
        if (! $this->id) {
            $this->save();
        }

        $customer = DB::transaction(function () {
            $locked = static::query()->whereKey($this->id)->lockForUpdate()->first() ?? $this;

            return $locked->resolveAccountingCustomer();
        });

        $this->refresh();

        return $customer;
    }

    private function resolveAccountingCustomer(): Customer
    {
        $dedicatedPhone = 'partner-'.$this->id;
        $existing = $this->customer_id
            ? Customer::withTrashed()->find($this->customer_id)
            : null;

        if ($existing && $this->isDedicatedAccountingCustomer($existing, $dedicatedPhone)) {
            return $this->keepDedicatedCustomer($existing, $dedicatedPhone);
        }

        $customer = Customer::withTrashed()
            ->where('phone', $dedicatedPhone)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($customer) {
            $customer = $this->keepDedicatedCustomer($customer, $dedicatedPhone);
        } else {
            $customer = Customer::query()->create([
                'name' => $this->displayName(),
                'phone' => $dedicatedPhone,
                'notes' => $this->accountingCustomerNotes(),
            ]);
        }

        $previousId = $existing?->id;
        $this->customer_id = $customer->id;
        $this->save();

        if ($previousId && (int) $previousId !== (int) $customer->id) {
            $this->rebindSecondaryReceipts((int) $previousId, (int) $customer->id);
        }

        return $customer;
    }

    private function isDedicatedAccountingCustomer(Customer $customer, string $dedicatedPhone): bool
    {
        if ((string) $customer->phone === $dedicatedPhone) {
            return true;
        }

        if ($this->isDeletionRewrittenPhone($customer)) {
            return str_starts_with(trim((string) $customer->notes), 'همکار لایسنس‌دار')
                || $this->customerIsExclusiveToPartner($customer);
        }

        // Staff may edit the dedicated phone; keep that row only while it stays this partner's account.
        return str_starts_with(trim((string) $customer->notes), 'همکار لایسنس‌دار')
            && $this->customerIsExclusiveToPartner($customer);
    }

    private function keepDedicatedCustomer(Customer $customer, string $dedicatedPhone): Customer
    {
        $updates = [];

        if ($customer->trashed()) {
            $customer->restore();
            $updates['phone'] = $dedicatedPhone;
            $updates['name'] = $this->displayName();
        } elseif ($this->isDeletionRewrittenPhone($customer)) {
            $updates['phone'] = $dedicatedPhone;
        }

        if ($updates !== []) {
            $customer->update($updates);
        }

        if ((int) $this->customer_id !== (int) $customer->id) {
            $this->customer_id = $customer->id;
            $this->save();
        }

        return $customer;
    }

    private function isDeletionRewrittenPhone(Customer $customer): bool
    {
        return str_starts_with((string) $customer->phone, 'del'.$customer->id.'_');
    }

    private function customerIsExclusiveToPartner(Customer $customer): bool
    {
        $otherPartner = static::query()
            ->where('customer_id', $customer->id)
            ->where('id', '!=', $this->id)
            ->exists();
        if ($otherPartner) {
            return false;
        }

        return ! Reception::withTrashed()
            ->where('customer_id', $customer->id)
            ->where(function ($query) {
                $query->whereNull('partner_id')
                    ->orWhere('partner_id', '!=', $this->id)
                    ->orWhereNull('partner_receipt_role')
                    ->orWhere('partner_receipt_role', '!=', Reception::PARTNER_ROLE_SECONDARY);
            })
            ->exists();
    }

    private function accountingCustomerNotes(): string
    {
        return 'همکار لایسنس‌دار — '.$this->displayName().($this->domain ? ' @ '.$this->domain : '');
    }

    private function rebindSecondaryReceipts(int $fromCustomerId, int $toCustomerId): void
    {
        $receptionIds = Reception::withTrashed()
            ->where('partner_id', $this->id)
            ->where('partner_receipt_role', Reception::PARTNER_ROLE_SECONDARY)
            ->where('customer_id', $fromCustomerId)
            ->pluck('id');

        if ($receptionIds->isEmpty()) {
            return;
        }

        Reception::withTrashed()
            ->whereIn('id', $receptionIds)
            ->update(['customer_id' => $toCustomerId]);

        $related = [
            'payments' => Payment::class,
            'payment_receipts' => PaymentReceipt::class,
            'cost_approvals' => CostApproval::class,
            'customer_messages' => CustomerMessage::class,
            'journal_entries' => JournalEntry::class,
            'gateway_transactions' => GatewayTransaction::class,
            'sms_logs' => SmsLog::class,
        ];

        foreach ($related as $table => $model) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'customer_id') || ! Schema::hasColumn($table, 'reception_id')) {
                continue;
            }

            $model::query()
                ->whereIn('reception_id', $receptionIds)
                ->where('customer_id', $fromCustomerId)
                ->update(['customer_id' => $toCustomerId]);
        }
    }
}
