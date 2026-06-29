<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Event::query()
            ->where('is_approved', true)
            ->whereNull('rejected_at')
            ->orderByDesc('is_featured')
            ->orderByDesc('is_upcoming')
            ->latest('event_date')
            ->latest();

        $query->when($request->query('city'), fn ($q, $city) => $q->where('city', $city));
        $query->when($request->query('theme'), fn ($q, $theme) => $q->where('theme', $theme));
        $query->when($request->query('format'), fn ($q, $format) => $q->where('format', $format));
        $query->when($request->boolean('applicationOpen'), fn ($q) => $q->applicationOpen());
        $query->when($request->query('search'), function ($q, $search): void {
            $q->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        });

        return $this->data($this->apiCollection($query->get()));
    }

    public function show(Event $event): JsonResponse
    {
        abort_unless($event->is_approved && $event->rejected_at === null, 404);

        return $this->data($event->toApiArray());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ad' => ['required', 'string', 'max:180'],
            'tema' => ['required', 'string', 'max:120'],
            'format' => ['required', 'string', 'max:80'],
            'il' => ['required', 'string', 'max:80'],
            'ilce' => ['nullable', 'string', 'max:120'],
            'kapsam' => ['nullable', Rule::in(['il', 'ilce', 'okul', 'turkiye'])],
            'durum' => ['nullable', Rule::in(['gerceklesti', 'duyuru'])],
            'duyuruEtkinlikId' => ['nullable', 'string', 'max:120'],
            'ogrenciSiniri' => ['nullable', 'integer', 'min:1'],
            'basvuruKisitlama' => ['nullable', 'array'],
            'detay' => ['nullable', 'string', 'max:5000'],
            'tarih' => ['nullable', 'date'],
            'katilimciSayisi' => ['nullable', 'integer', 'min:0'],
            'aciklama' => ['required', 'string', 'max:5000'],
            'baglanti' => ['nullable', 'url', 'max:500'],
            'gorselUrl' => ['nullable', 'string', 'max:2000'],
            'galeri' => ['nullable', 'array'],
            'dosyalar' => ['nullable', 'array'],
            'katilanOkullar' => ['nullable', 'array'],
            'okul' => ['nullable'],
            'duzenleyenIller' => ['nullable', 'array'],
            'duzenleyenIller.*' => ['string', 'max:80'],
            'enlem' => ['nullable', 'numeric'],
            'boylam' => ['nullable', 'numeric'],
        ]);

        $event = Event::create([
            'title' => $data['ad'],
            'theme' => $data['tema'],
            'format' => $data['format'],
            'city' => $data['il'],
            'district' => $data['ilce'] ?? null,
            'scope' => $data['kapsam'] ?? 'il',
            'event_status' => $data['durum'] ?? 'gerceklesti',
            'announcement_event_id' => $data['duyuruEtkinlikId'] ?? null,
            'student_limit' => $data['ogrenciSiniri'] ?? null,
            'application_rules' => $data['basvuruKisitlama'] ?? null,
            'detail' => $this->sanitizeRichText($data['detay'] ?? null),
            'event_date' => $data['tarih'] ?? null,
            'participant_count' => $data['katilimciSayisi'] ?? 0,
            'description' => $this->sanitizeRichText($data['aciklama']),
            'link' => $data['baglanti'] ?? null,
            'image_url' => $data['gorselUrl'] ?? null,
            'gallery' => $data['galeri'] ?? [],
            'files' => $data['dosyalar'] ?? [],
            'participating_schools' => $data['katilanOkullar'] ?? null,
            'school' => $data['okul'] ?? null,
            'organizing_cities' => $data['duzenleyenIller'] ?? [$data['il']],
            'latitude' => $data['enlem'] ?? null,
            'longitude' => $data['boylam'] ?? null,
            'is_approved' => false,
            'is_featured' => false,
            'is_upcoming' => ($data['durum'] ?? 'gerceklesti') === 'duyuru',
            'creator_id' => $request->user()->id,
        ]);

        return $this->data($event->toApiArray(), 201);
    }
}
