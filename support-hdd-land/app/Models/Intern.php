<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Intern extends Model
{
    protected $fillable = [
        'name', 'phone', 'email', 'national_code',
        'start_date', 'end_date', 'department', 'notes',
        'is_active', 'created_by', 'user_id',
        'promotion_status', 'promotion_role', 'promotion_percent', 'promotion_salary',
        'promotion_requested_by', 'promotion_requested_at',
        'promotion_approved_by', 'promotion_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'promotion_requested_at' => 'datetime',
            'promotion_approved_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function hasPortalAccess(): bool
    {
        $user = $this->user;

        return $user
            && $user->is_active
            && ($user->can_login_otp || $user->can_login_password);
    }

    public function isCurrent(): bool
    {
        $today = now('Asia/Tehran')->startOfDay();
        if (! $this->is_active) {
            return false;
        }

        return $this->start_date <= $today && $this->end_date >= $today;
    }

    public function statusLabel(): string
    {
        if (($this->promotion_status ?? 'none') === 'approved') {
            return 'ارتقا یافته به کارمند';
        }
        if (($this->promotion_status ?? 'none') === 'pending') {
            return 'منتظر تأیید ارتقا';
        }
        if (! $this->is_active) {
            return 'غیرفعال';
        }
        $today = now('Asia/Tehran')->startOfDay();
        if ($this->end_date < $today) {
            return 'پایان‌یافته';
        }
        if ($this->start_date > $today) {
            return 'آینده';
        }

        return 'در حال کارآموزی';
    }

    public function promotionLabel(): string
    {
        return match ($this->promotion_status ?? 'none') {
            'pending' => 'در انتظار تأیید مدیر',
            'approved' => 'تأیید شده',
            'rejected' => 'رد شده',
            default => 'بدون درخواست',
        };
    }
}
