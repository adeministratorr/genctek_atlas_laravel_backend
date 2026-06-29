<?php

namespace App\Http\Controllers\Api;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $conversations = $request->user()
            ->conversations()
            ->with(['participants', 'messages.sender', 'studyGroup'])
            ->latest('conversations.updated_at')
            ->get();

        return $this->data($conversations->map(fn (Conversation $conversation) => $this->conversationPayload($conversation, $request->user()))->values());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'receiverId' => ['required_without:receiver_id', 'integer', 'exists:users,id'],
            'receiver_id' => ['required_without:receiverId', 'integer', 'exists:users,id'],
        ]);

        $receiverId = (int) ($data['receiverId'] ?? $data['receiver_id']);
        abort_if($receiverId === $request->user()->id, 422, 'Kendinizle konusma baslatamazsiniz.');

        $existing = Conversation::query()
            ->where('type', 'direct')
            ->whereHas('participants', fn ($q) => $q->whereKey($request->user()->id))
            ->whereHas('participants', fn ($q) => $q->whereKey($receiverId))
            ->withCount('participants')
            ->get()
            ->first(fn (Conversation $conversation) => $conversation->participants_count === 2);

        if ($existing) {
            return $this->data($this->conversationPayload($existing->load(['participants', 'messages.sender']), $request->user()));
        }

        $receiver = User::findOrFail($receiverId);
        $conversation = Conversation::create([
            'city' => $request->user()->city ?: $receiver->city,
            'type' => 'direct',
        ]);
        $conversation->participants()->attach([$request->user()->id, $receiver->id]);

        return $this->data($this->conversationPayload($conversation->load(['participants', 'messages.sender']), $request->user()), 201);
    }

    public function group(Request $request, StudyGroup $group): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->canViewGroup($user, $group), 403);
        abort_unless($group->hasMember($user) || $group->creator_id === $user->id || $user->isAdmin(), 403, 'Grup sohbetine sadece uyeler erisebilir.');

        $conversation = Conversation::firstOrCreate(
            ['study_group_id' => $group->id],
            [
                'city' => $group->city,
                'type' => 'group',
                'title' => $group->title,
            ],
        );

        $conversation->forceFill([
            'city' => $group->city,
            'type' => 'group',
            'title' => $group->title,
        ])->save();

        $memberIds = $group->members()
            ->pluck('users.id')
            ->push($group->creator_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($user->isAdmin() && ! in_array($user->id, $memberIds, true)) {
            $memberIds[] = $user->id;
        }

        $conversation->participants()->syncWithoutDetaching($memberIds);

        return $this->data($this->conversationPayload($conversation->load(['participants', 'messages.sender', 'studyGroup']), $user));
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless($conversation->hasParticipant($request->user()), 403);

        $conversation->messages()
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()->with('sender')->oldest()->get();

        return $this->data($this->apiCollection($messages));
    }

    public function sendMessage(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless($conversation->hasParticipant($request->user()), 403);

        $data = $request->validate([
            'mesaj' => ['nullable', 'string', 'max:4000'],
            'message' => ['nullable', 'string', 'max:4000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*.url' => ['required_with:attachments', 'string', 'max:2000'],
            'attachments.*.name' => ['nullable', 'string', 'max:255'],
            'attachments.*.mimeType' => ['nullable', 'string', 'max:120'],
            'attachments.*.size' => ['nullable', 'integer', 'min:0'],
        ]);
        $body = trim($data['mesaj'] ?? ($data['message'] ?? ''));
        $attachments = $data['attachments'] ?? [];
        abort_if($body === '' && $attachments === [], 422, 'Mesaj veya dosya ekleyin.');

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $request->user()->id,
            'body' => $body,
            'attachments' => $attachments,
        ]);

        $conversation->touch();
        $conversation->participants()->whereKeyNot($request->user()->id)->get()->each(function (User $participant) use ($request, $conversation): void {
            $isGroup = $conversation->type === 'group';
            $this->notifyUser(
                $participant->id,
                $isGroup ? 'Yeni Grup Mesaji' : 'Yeni Mesaj',
                $isGroup ? '"'.$conversation->title.'" grubunda yeni mesaj var.' : $request->user()->name.' size mesaj gonderdi.',
                'message',
                'messages',
            );
        });

        return $this->data($message->load('sender')->toApiArray(), 201);
    }

    private function conversationPayload(Conversation $conversation, User $viewer): array
    {
        $payload = $conversation->toApiArray();
        $messages = $conversation->relationLoaded('messages') ? $conversation->messages : collect();
        $payload['unreadCount'] = $messages->where('sender_id', '!=', $viewer->id)->whereNull('read_at')->count();

        return $payload;
    }
}
