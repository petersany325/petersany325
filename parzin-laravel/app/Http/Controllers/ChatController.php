<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $session = $this->sessionId($request);
        $messages = ChatMessage::query()
            ->where('session_id', $session)
            ->orderBy('id')
            ->limit(80)
            ->get(['id', 'name', 'message', 'is_staff', 'created_at']);

        return response()->json([
            'session' => $session,
            'messages' => $messages,
        ])->cookie($this->cookie($session));
    }

    public function store(Request $request): JsonResponse
    {
        $session = $this->sessionId($request);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'message' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $name = trim((string) ($data['name'] ?? '')) ?: 'مهمان';

        $saved = ChatMessage::query()->create([
            'session_id' => $session,
            'name' => $name,
            'message' => $data['message'],
            'is_staff' => false,
            'is_read' => false,
        ]);

        if (ChatMessage::query()->where('session_id', $session)->where('is_staff', true)->doesntExist()) {
            ChatMessage::query()->create([
                'session_id' => $session,
                'name' => 'پشتیبانی پرزین',
                'message' => 'پیام شما ثبت شد. همکاران فروش به‌زودی پاسخ می‌دهند.',
                'is_staff' => true,
                'is_read' => true,
            ]);
        }

        $messages = ChatMessage::query()
            ->where('session_id', $session)
            ->orderBy('id')
            ->limit(80)
            ->get(['id', 'name', 'message', 'is_staff', 'created_at']);

        return response()->json([
            'ok' => true,
            'id' => $saved->id,
            'session' => $session,
            'messages' => $messages,
        ])->cookie($this->cookie($session));
    }

    private function sessionId(Request $request): string
    {
        $cookie = (string) $request->cookie('parzin_chat', '');
        if (Str::isUuid($cookie)) {
            return $cookie;
        }

        return (string) Str::uuid();
    }

    private function cookie(string $session): \Symfony\Component\HttpFoundation\Cookie
    {
        return cookie('parzin_chat', $session, 60 * 24 * 30, '/', null, false, true, false, 'lax');
    }
}
