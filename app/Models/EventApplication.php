<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id', 'teacher_id', 'teacher_info', 'students', 'is_approved',
        'reviewed_by', 'approved_at', 'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'teacher_info' => 'array',
            'students' => 'array',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'etkinlikId' => $this->event_id,
            'etkinlik' => $this->relationLoaded('event') && $this->event ? $this->event->toApiArray() : null,
            'ogretmenId' => $this->teacher_id ?: 'guest',
            'ogretmenBilgi' => $this->teacher_info,
            'ogrenciler' => $this->students ?: [],
            'onaylandi' => $this->is_approved,
            'olusturmaTarihi' => optional($this->created_at)->toISOString(),
            'guncellemeTarihi' => optional($this->updated_at)->toISOString(),
        ];
    }
}
