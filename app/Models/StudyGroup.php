<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'description', 'theme', 'city', 'district', 'school_id',
        'creator_id', 'invite_code',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')->withTimestamps();
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(GroupAnnouncement::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(GroupTask::class);
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    public function toApiArray(bool $withDetails = false): array
    {
        $data = [
            'id' => $this->id,
            'ad' => $this->title,
            'aciklama' => $this->description,
            'tema' => $this->theme,
            'il' => $this->city,
            'ilce' => $this->district,
            'schoolId' => $this->school_id,
            'creatorId' => $this->creator_id,
            'members' => $this->relationLoaded('members')
                ? $this->members->pluck('id')->map(fn ($id) => (string) $id)->all()
                : [],
            'inviteCode' => $this->invite_code,
            'olusturmaTarihi' => optional($this->created_at)->toISOString(),
        ];

        if ($withDetails) {
            $data['announcements'] = $this->announcements->map->toApiArray()->values();
            $data['tasks'] = $this->tasks->map->toApiArray()->values();
        }

        return $data;
    }
}
