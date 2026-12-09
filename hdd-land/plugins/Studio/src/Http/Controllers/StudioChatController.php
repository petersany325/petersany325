<?php

namespace Plugins\Studio\src\Http\Controllers;

use App\Support\StudioChat;
use App\Support\StudioManagerChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class StudioChatController
{
    public function ask(Request $request): JsonResponse
    {
        if (empty(StudioChat::widget()['enabled'])) {
            return response()->json([
                'text' => 'گفتگوی سایت خاموش است.',
                'links' => [],
                'handoff' => null,
            ], 404);
        }

        $key = 'studio-chat:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 30)) {
            return response()->json([
                'text' => 'چند پیام پشت سر هم آمد. کمی بعد دوباره بپرسید، یا از دکمه‌های فروش و پشتیبانی استفاده کنید.',
                'links' => [],
                'handoff' => null,
            ], 429);
        }
        RateLimiter::hit($key, 60);

        $message = trim((string) $request->input('message', ''));
        if (mb_strlen($message) > 500) {
            $message = mb_substr($message, 0, 500);
        }

        $reply = StudioChat::reply($message);
        // اگر کاربر صریحاً مدیر/چت زنده خواست، handoff مدیر بده
        if (preg_match('/مدیر|چت\s*زنده|اپراتور|پشتیبان\s*آنلاین/u', $message)) {
            $reply['handoff'] = 'manager';
            $reply['text'] = trim((string) ($reply['text'] ?? '')).' می‌توانید همین‌جا با مدیر آنلاین حرف بزنید.';
        }

        return response()->json($reply);
    }

    public function startManager(Request $request): JsonResponse
    {
        $key = 'studio-mgr-chat:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 12)) {
            return response()->json(['error' => 'rate'], 429);
        }
        RateLimiter::hit($key, 120);

        $name = trim((string) $request->input('name', ''));
        $phone = trim((string) $request->input('phone', ''));
        $message = trim((string) $request->input('message', ''));
        if ($name === '') {
            $user = Auth::user();
            $name = $user ? (string) ($user->name ?? 'مشتری') : 'بازدیدکننده';
        }
        if ($phone === '' && Auth::user()) {
            $phone = (string) (Auth::user()->phone ?? '');
        }
        if (mb_strlen($message) < 2) {
            return response()->json(['error' => 'message'], 422);
        }

        $started = StudioManagerChat::start(
            $name,
            $phone,
            $message,
            (int) (Auth::id() ?? 0)
        );
        $thread = $started['thread'];

        return response()->json([
            'ok' => true,
            'thread_id' => $thread['id'],
            'guest_token' => $started['guest_token'],
            'messages' => $thread['messages'] ?? [],
            'text' => 'پیام شما به کارتابل مدیر رفت. همین‌جا منتظر پاسخ بمانید.',
        ]);
    }

    public function messageManager(Request $request): JsonResponse
    {
        $key = 'studio-mgr-msg:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 40)) {
            return response()->json(['error' => 'rate'], 429);
        }
        RateLimiter::hit($key, 60);

        $id = (string) $request->input('thread_id', '');
        $token = (string) $request->input('guest_token', '');
        $message = trim((string) $request->input('message', ''));
        $thread = StudioManagerChat::find($id);
        if ($thread === null) {
            return response()->json(['error' => 'missing'], 404);
        }
        $name = (string) ($thread['name'] ?? 'بازدیدکننده');
        $saved = StudioManagerChat::append($id, 'visitor', $name, $message, $token);
        if ($saved === null) {
            return response()->json(['error' => 'denied'], 403);
        }

        return response()->json([
            'ok' => true,
            'messages' => $saved['messages'] ?? [],
        ]);
    }

    public function pollManager(Request $request): JsonResponse
    {
        $id = (string) $request->query('thread_id', '');
        $token = (string) $request->query('guest_token', '');
        $after = (string) $request->query('after', '');
        $thread = StudioManagerChat::find($id);
        if ($thread === null || ! hash_equals((string) ($thread['guest_token'] ?? ''), $token)) {
            return response()->json(['error' => 'denied'], 403);
        }

        return response()->json([
            'status' => $thread['status'] ?? 'open',
            'messages' => StudioManagerChat::messagesAfter($thread, $after),
        ]);
    }
}
