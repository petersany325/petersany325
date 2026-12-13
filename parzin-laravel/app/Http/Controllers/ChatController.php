<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Services\ChatBrain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $session = $this->sessionId($request);
        $this->ensureWelcome($session);

        return response()->json([
            'ok' => true,
            'assistant' => 'دستیار هوشمند پرزین',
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

        $this->ensureWelcome($session);

        $saved = ChatMessage::query()->create([
            'session_id' => $session,
            'name' => $name,
            'message' => $data['message'],
            'is_staff' => false,
            'is_read' => false,
        ]);

        ChatMessage::query()->create([
            'session_id' => $session,
            'name' => 'دستیار هوشمند پرزین',
            'message' => ChatBrain::reply($data['message'], $name),
            'is_staff' => true,
            'is_read' => true,
        ]);

        return response()->json([
            'ok' => true,
            'id' => $saved->id,
            'assistant' => 'دستیار هوشمند پرزین',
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

    private function ensureWelcome(string $session): void
    {
        if (ChatMessage::query()->where('session_id', $session)->exists()) {
            return;
        }

        ChatMessage::query()->create([
            'session_id' => $session,
            'name' => 'دستیار هوشمند پرزین',
            'message' => ChatBrain::welcome(),
            'is_staff' => true,
            'is_read' => true,
        ]);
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
