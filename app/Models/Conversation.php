<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = ['city', 'type', 'title', 'study_group_id'];

    public function studyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_user')->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function hasParticipant(User $user): bool
    {
        return $this->participants()->whereKey($user->id)->exists();
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type ?: 'direct',
            'tur' => $this->type ?: 'direct',
            'title' => $this->title,
            'ad' => $this->title,
            'studyGroupId' => $this->study_group_id,
            'il' => $this->city,
            'participants' => $this->relationLoaded('participants')
                ? $this->participants->map->toApiArray()->values()
                : [],
            'lastMessage' => $this->relationLoaded('messages') && $this->messages->isNotEmpty()
                ? $this->messages->last()->toApiArray()
                : null,
            'olusturmaTarihi' => optional($this->created_at)->toISOString(),
        ];
    }
}
