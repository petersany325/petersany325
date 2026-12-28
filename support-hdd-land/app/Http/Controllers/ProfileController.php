<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => Auth::user()]);
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'رمز فعلی اشتباه است.']);
        }

        $user->update(['password' => $data['password']]);

        return back()->with('success', 'رمز عبور با موفقیت تغییر کرد.');
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => User::normalizePhone($data['phone'] ?? null),
        ]);

        return back()->with('success', 'اطلاعات پروفایل ذخیره شد.');
    }

    public function updateShortcuts(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'shortcuts' => ['nullable', 'array', 'max:'.\App\Support\StaffShortcutDock::MAX],
            'shortcuts.*' => ['nullable'],
            'enabled' => ['nullable', 'boolean'],
            'reset' => ['nullable', 'boolean'],
        ]);

        $payload = [];
        if (array_key_exists('enabled', $data)) {
            $payload['ui_shortcuts_enabled'] = (bool) $data['enabled'];
        }
        if (! empty($data['reset'])) {
            $payload['ui_shortcuts'] = null;
        } elseif (array_key_exists('shortcuts', $data)) {
            $payload['ui_shortcuts'] = \App\Support\StaffShortcutDock::sanitizeIds($user, $data['shortcuts'] ?? []);
        }
        if ($payload !== []) {
            $user->forceFill($payload)->save();
        }

        $fresh = $user->fresh();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'enabled' => $fresh->ui_shortcuts_enabled !== false,
                'shortcuts' => \App\Support\StaffShortcutDock::forUser($fresh),
                'message' => array_key_exists('enabled', $data) && ! array_key_exists('shortcuts', $data) && empty($data['reset'])
                    ? (((bool) ($data['enabled'] ?? true)) ? 'میانبر روشن شد.' : 'میانبر خاموش شد.')
                    : 'میانبرها ذخیره شد.',
            ]);
        }

        return back()->with('success', 'تنظیمات میانبر ذخیره شد.');
    }
}
