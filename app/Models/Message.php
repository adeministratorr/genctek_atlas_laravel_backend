<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = ['conversation_id', 'sender_id', 'body', 'attachments', 'read_at'];

    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'conversationId' => $this->conversation_id,
            'senderId' => $this->sender_id,
            'senderName' => $this->sender?->name,
            'senderRole' => $this->sender?->role,
            'mesaj' => $this->body,
            'attachments' => $this->attachments ?: [],
            'ekler' => $this->attachments ?: [],
            'tarih' => optional($this->created_at)->toISOString(),
            'okundu' => $this->read_at !== null,
        ];
    }
}
