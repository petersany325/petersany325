<?php

namespace App\Services;

use App\Models\Intern;
use App\Models\Technician;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\QueryException;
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
            $phone = User::normalizePhone($intern->phone) ?: $user->phone;
            $this->assertPhoneAvailable($phone, $user->id);

            $payload = [
                'name' => $intern->name,
                'phone' => $phone,
                'role' => $role,
                'permissions' => Permissions::defaultsForRole($role),
                'is_active' => true,
                'can_login_otp' => (bool) $user->can_login_otp || ! $user->can_login_password,
                'work_percent' => $percent,
                'monthly_salary' => $salary,
            ];

            try {
                $user->forceFill($payload)->save();
            } catch (QueryException $e) {
                throw ValidationException::withMessages([
                    'promotion' => 'شماره یا ایمیل این کارآموز متعلق به حساب دیگری است. قبل از تأیید، آن را اصلاح کنید.',
                ]);
            }

            if ($role === 'technician') {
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
            } elseif ($user->technician) {
                $user->technician->update(['is_active' => false]);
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
            $this->assertExclusiveInternAccount($intern, $intern->user);

            return $intern->user;
        }

        $phone = User::normalizePhone($intern->phone);
        $existing = $phone ? User::query()->where('phone', $phone)->first() : null;
        if ($existing) {
            if ($existing->role !== 'intern') {
                throw ValidationException::withMessages([
                    'promotion' => 'این شماره موبایل متعلق به حساب دیگری است و نمی‌توان آن را به کارمند ارتقا داد.',
                ]);
            }
            $this->assertExclusiveInternAccount($intern, $existing);

            return $existing;
        }

        $email = $intern->email ?: ('intern'.$intern->id.'@hdd-land.local');
        if (User::query()->where('email', $email)->exists()) {
            if ($intern->email) {
                throw ValidationException::withMessages([
                    'promotion' => 'این ایمیل متعلق به حساب دیگری است. قبل از تأیید، ایمیل کارآموز را اصلاح کنید.',
                ]);
            }
            $email = 'intern'.$intern->id.'.'.str()->lower(str()->random(6)).'@hdd-land.local';
        }

        $this->assertPhoneAvailable($phone, null);

        try {
            return User::query()->create([
                'name' => $intern->name,
                'email' => $email,
                'phone' => $phone,
                'password' => str()->random(16),
                'role' => 'intern',
                'permissions' => Permissions::defaultsForRole('intern'),
                'can_login_otp' => true,
                'can_login_password' => false,
                'is_active' => true,
            ]);
        } catch (QueryException $e) {
            throw ValidationException::withMessages([
                'promotion' => 'شماره یا ایمیل این کارآموز متعلق به حساب دیگری است. قبل از تأیید، آن را اصلاح کنید.',
            ]);
        }
    }

    private function assertExclusiveInternAccount(Intern $intern, User $user): void
    {
        if ($user->role !== 'intern') {
            throw ValidationException::withMessages([
                'promotion' => 'حساب متصل به این کارآموز دیگر کارآموز نیست و ارتقا روی آن انجام نمی‌شود.',
            ]);
        }

        $shared = Intern::query()
            ->where('user_id', $user->id)
            ->where('id', '!=', $intern->id)
            ->exists();

        if ($shared) {
            throw ValidationException::withMessages([
                'promotion' => 'این حساب ورود به پرونده کارآموز دیگری هم وصل است. ابتدا حساب‌ها را جدا کنید.',
            ]);
        }
    }

    private function assertPhoneAvailable(?string $phone, ?int $ignoreUserId): void
    {
        if (! $phone) {
            return;
        }

        $taken = User::query()
            ->where('phone', $phone)
            ->when($ignoreUserId, fn ($query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'promotion' => 'این شماره موبایل متعلق به حساب دیگری است و نمی‌توان آن را روی کارمند گذاشت.',
            ]);
        }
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
