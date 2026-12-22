<?php

namespace App\Services;

use App\Models\Intern;
use App\Models\Technician;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class InternPromotionService
{
    public function ready(): bool
    {
        return Schema::hasTable('interns')
            && Schema::hasColumn('interns', 'promotion_status')
            && Schema::hasColumn('users', 'work_percent')
            && Schema::hasColumn('users', 'monthly_salary');
    }

    public function request(Intern $intern, User $actor): void
    {
        $this->assertReady();

        if (($intern->promotion_status ?? 'none') === 'approved') {
            throw ValidationException::withMessages([
                'promotion' => 'این کارآموز قبلاً به کارمند ارتقا یافته است.',
            ]);
        }

        if (($intern->promotion_status ?? 'none') === 'pending') {
            throw ValidationException::withMessages([
                'promotion' => 'درخواست ارتقا قبلاً ثبت شده و منتظر تأیید مدیر است.',
            ]);
        }

        $intern->forceFill([
            'promotion_status' => 'pending',
            'promotion_requested_by' => $actor->id,
            'promotion_requested_at' => now(),
            'promotion_approved_by' => null,
            'promotion_approved_at' => null,
        ])->save();
    }

    public function approve(Intern $intern, User $admin, string $role, int $percent, int $salary): void
    {
        $this->assertReady();
        abort_unless($admin->isAdmin(), 403);

        if (($intern->promotion_status ?? 'none') !== 'pending') {
            throw ValidationException::withMessages([
                'promotion' => 'فقط درخواست در انتظار تأیید مدیر قابل تأیید است.',
            ]);
        }

        if (! in_array($role, ['employee', 'technician'], true)) {
            throw ValidationException::withMessages([
                'promotion_role' => 'نقش بعد از ارتقا باید کارمند یا تعمیرکار باشد.',
            ]);
        }

        DB::transaction(function () use ($intern, $admin, $role, $percent, $salary) {
            $user = $this->ensureUser($intern);
            $payload = [
                'name' => $intern->name,
                'phone' => User::normalizePhone($intern->phone) ?: $user->phone,
                'role' => $role,
                'permissions' => Permissions::defaultsForRole($role),
                'is_active' => true,
                'can_login_otp' => (bool) $user->can_login_otp || ! $user->can_login_password,
                'work_percent' => $percent,
                'monthly_salary' => $salary,
            ];
            $user->forceFill($payload)->save();

            if ($role === 'technician' || $percent > 0 || $salary > 0) {
                $tech = [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'commission_percent' => $percent,
                    'is_active' => true,
                ];
                if (Schema::hasColumn('technicians', 'monthly_salary')) {
                    $tech['monthly_salary'] = $salary;
                }
                Technician::query()->updateOrCreate(['user_id' => $user->id], $tech);
            }

            $intern->forceFill([
                'user_id' => $user->id,
                'is_active' => false,
                'promotion_status' => 'approved',
                'promotion_role' => $role,
                'promotion_percent' => $percent,
                'promotion_salary' => $salary,
                'promotion_approved_by' => $admin->id,
                'promotion_approved_at' => now(),
            ])->save();
        });
    }

    public function reject(Intern $intern, User $admin): void
    {
        $this->assertReady();
        abort_unless($admin->isAdmin(), 403);

        if (($intern->promotion_status ?? 'none') !== 'pending') {
            throw ValidationException::withMessages([
                'promotion' => 'فقط درخواست در انتظار تأیید قابل رد است.',
            ]);
        }

        $intern->forceFill([
            'promotion_status' => 'rejected',
            'promotion_approved_by' => $admin->id,
            'promotion_approved_at' => now(),
        ])->save();
    }

    private function ensureUser(Intern $intern): User
    {
        if ($intern->user) {
            return $intern->user;
        }

        $phone = User::normalizePhone($intern->phone);
        $existing = $phone ? User::query()->where('phone', $phone)->where('role', 'intern')->first() : null;
        if ($existing) {
            return $existing;
        }

        return User::query()->create([
            'name' => $intern->name,
            'email' => $intern->email ?: ('intern'.$intern->id.'@hdd-land.local'),
            'phone' => $phone,
            'password' => str()->random(16),
            'role' => 'intern',
            'permissions' => Permissions::defaultsForRole('intern'),
            'can_login_otp' => true,
            'can_login_password' => false,
            'is_active' => true,
        ]);
    }

    private function assertReady(): void
    {
        if (! $this->ready()) {
            throw ValidationException::withMessages([
                'promotion' => 'ستون‌های ارتقا هنوز روی پایگاه داده ساخته نشده‌اند. ابتدا به‌روزرسانی را اجرا کنید.',
            ]);
        }
    }
}
