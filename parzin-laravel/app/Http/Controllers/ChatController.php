<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $session = $this->sessionId($request);

        return response()->json([
            'ok' => true,
            'messages' => $this->history($session),
        ]);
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
            'messages' => $this->history($session),
        ]);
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
        $existing = $request->session()->get('parzin_chat');
        if (is_string($existing) && Str::isUuid($existing)) {
            return $existing;
        }

        $id = (string) Str::uuid();
        $request->session()->put('parzin_chat', $id);

        return $id;
    }
}
