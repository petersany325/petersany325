<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

        $dedicatedPhone = 'partner-'.$this->id;
        $existing = $this->customer_id ? Customer::query()->find($this->customer_id) : null;
        if ($existing && (string) $existing->phone === $dedicatedPhone) {
            if ($existing->name !== $this->displayName()) {
                $existing->update(['name' => $this->displayName()]);
            }

            return $existing;
        }

        $customer = Customer::query()->where('phone', $dedicatedPhone)->first();
        if (! $customer) {
            $customer = Customer::query()->create([
                'name' => $this->displayName(),
                'phone' => $dedicatedPhone,
                'notes' => 'همکار لایسنس‌دار — '.$this->displayName().($this->domain ? ' @ '.$this->domain : ''),
            ]);
        }

        $previousId = $existing?->id;
        $this->customer_id = $customer->id;
        $this->save();

        if ($previousId && (int) $previousId !== (int) $customer->id) {
            Reception::query()
                ->where('partner_id', $this->id)
                ->where('partner_receipt_role', Reception::PARTNER_ROLE_SECONDARY)
                ->where('customer_id', $previousId)
                ->update(['customer_id' => $customer->id]);
        }

        return $customer;
    }
}
