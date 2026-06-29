<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupAnnouncement extends Model
{
    use HasFactory;

    protected $fillable = ['study_group_id', 'author_id', 'title', 'content', 'is_pinned'];

    protected function casts(): array
    {
        return ['is_pinned' => 'boolean'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'study_group_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'groupId' => $this->study_group_id,
            'title' => $this->title,
            'content' => $this->content,
            'authorId' => $this->author_id,
            'authorName' => $this->author?->name,
            'isPinned' => $this->is_pinned,
            'olusturmaTarihi' => optional($this->created_at)->toISOString(),
        ];
    }
}
