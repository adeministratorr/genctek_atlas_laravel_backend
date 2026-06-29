<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'study_group_id', 'title', 'description', 'status', 'priority', 'due_date',
        'assigned_to', 'xp_reward', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_to' => 'array',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'xp_reward' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'study_group_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'groupId' => $this->study_group_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'dueDate' => optional($this->due_date)->toDateString(),
            'assignedTo' => $this->assigned_to ?: [],
            'xpReward' => $this->xp_reward,
            'olusturmaTarihi' => optional($this->created_at)->toISOString(),
        ];
    }
}
