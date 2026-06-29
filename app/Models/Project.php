<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'event_id', 'theme', 'track', 'team_name', 'participating_cities',
        'description', 'github_link', 'demo_link', 'image_url', 'prompt_file_url',
        'ethics_checked', 'is_approved', 'is_featured', 'user_id', 'reviewed_by',
        'approved_at', 'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'participating_cities' => 'array',
            'ethics_checked' => 'boolean',
            'is_approved' => 'boolean',
            'is_featured' => 'boolean',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'ad' => $this->title,
            'etkinlikId' => $this->event_id,
            'tema' => $this->theme,
            'parkur' => $this->track,
            'takimAdi' => $this->team_name,
            'katilimciIller' => $this->participating_cities ?: [],
            'aciklama' => $this->description,
            'githubLink' => $this->github_link,
            'demoLink' => $this->demo_link,
            'gorselUrl' => $this->image_url,
            'promptDosyaUrl' => $this->prompt_file_url,
            'etikKontrol' => $this->ethics_checked,
            'onaylandi' => $this->is_approved,
            'oneCikar' => $this->is_featured,
            'userId' => $this->user_id,
            'olusturmaTarihi' => optional($this->created_at)->toISOString(),
            'guncellemeTarihi' => optional($this->updated_at)->toISOString(),
        ];
    }
}
