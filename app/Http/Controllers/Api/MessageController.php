<?php

namespace App\Http\Controllers\Api;

use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends ApiController
{
    public function markRead(Request $request, Message $message): JsonResponse
    {
        $message->load('conversation');
        abort_unless($message->conversation->hasParticipant($request->user()), 403);
        abort_if($message->sender_id === $request->user()->id, 403, 'Kendi mesajinizi okundu yapamazsiniz.');

        $message->forceFill(['read_at' => now()])->save();

        return $this->data($message->load('sender')->toApiArray());
    }
}
