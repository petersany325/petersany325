<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $session = $this->sessionId($request);

        return response()->json([
            'ok' => true,
            'session' => $session,
            'messages' => $this->history($session),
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

        return response()->json([
            'ok' => true,
            'id' => $saved->id,
            'session' => $session,
            'messages' => $this->history($session),
        ])->cookie($this->cookie($session));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function history(string $session): array
    {
        /** @var Collection<int, ChatMessage> $latest */
        $latest = ChatMessage::query()
            ->where('session_id', $session)
            ->latest('id')
            ->limit(80)
            ->get(['id', 'name', 'message', 'is_staff', 'created_at']);

        return $latest->sortBy('id')->values()->all();
    }

    private function sessionId(Request $request): string
    {
        $candidates = [
            $request->cookie('parzin_chat'),
            $request->session()->get('parzin_chat'),
            $request->input('session'),
            $request->header('X-Chat-Session'),
        ];

        foreach ($candidates as $id) {
            if (is_string($id) && Str::isUuid($id)) {
                $request->session()->put('parzin_chat', $id);

                return $id;
            }
        }

        $id = (string) Str::uuid();
        $request->session()->put('parzin_chat', $id);

        return $id;
    }

    private function cookie(string $session): Cookie
    {
        return cookie('parzin_chat', $session, 60 * 24 * 30, '/', null, false, true, false, 'lax');
    }
}
