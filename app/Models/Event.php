<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'theme', 'format', 'city', 'district', 'scope', 'event_status',
        'announcement_event_id', 'student_limit', 'application_rules', 'detail',
        'event_date', 'participant_count', 'description', 'link', 'image_url',
        'gallery', 'files', 'participating_schools', 'school', 'organizing_cities',
        'latitude', 'longitude', 'is_approved', 'is_featured', 'is_upcoming',
        'creator_id', 'reviewed_by', 'approved_at', 'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'application_rules' => 'array',
            'gallery' => 'array',
            'files' => 'array',
            'participating_schools' => 'array',
            'school' => 'array',
            'organizing_cities' => 'array',
            'event_date' => 'date',
            'is_approved' => 'boolean',
            'is_featured' => 'boolean',
            'is_upcoming' => 'boolean',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(EventApplication::class);
    }

    public function scopeApplicationOpen(Builder $query): Builder
    {
        return $query
            ->where('is_approved', true)
            ->whereNull('rejected_at')
            ->where('event_status', 'duyuru')
            ->where(fn (Builder $inner) => $inner
                ->whereNull('event_date')
                ->orWhereDate('event_date', '>=', today()));
    }

    public function isApplicationOpen(): bool
    {
        $dateAllowsApplication = $this->event_date === null
            || $this->event_date->greaterThanOrEqualTo(today());

        return $this->is_approved
            && $this->rejected_at === null
            && $this->event_status === 'duyuru'
            && $dateAllowsApplication;
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'ad' => $this->title,
            'tema' => $this->theme,
            'format' => $this->format,
            'il' => $this->city,
            'ilce' => $this->district,
            'kapsam' => $this->scope,
            'durum' => $this->event_status,
            'duyuruEtkinlikId' => $this->announcement_event_id,
            'ogrenciSiniri' => $this->student_limit,
            'basvuruKisitlama' => $this->application_rules,
            'detay' => $this->detail,
            'tarih' => optional($this->event_date)->toDateString(),
            'katilimciSayisi' => $this->participant_count,
            'aciklama' => $this->description,
            'baglanti' => $this->link,
            'gorselUrl' => $this->image_url,
            'galeri' => $this->gallery ?: [],
            'dosyalar' => $this->files ?: [],
            'katilanOkullar' => $this->participating_schools,
            'okul' => $this->school,
            'duzenleyenIller' => $this->organizing_cities ?: array_values(array_filter([$this->city])),
            'enlem' => $this->latitude,
            'boylam' => $this->longitude,
            'onaylandi' => $this->is_approved,
            'oneCikar' => $this->is_featured,
            'yaklasan' => $this->is_upcoming,
            'basvuruyaAcik' => $this->isApplicationOpen(),
            'creatorId' => $this->creator_id,
            'olusturmaTarihi' => optional($this->created_at)->toISOString(),
            'guncellemeTarihi' => optional($this->updated_at)->toISOString(),
        ];
    }
}
