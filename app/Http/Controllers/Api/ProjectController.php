<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Project::query()
            ->where('is_approved', true)
            ->whereNull('rejected_at')
            ->orderByDesc('is_featured')
            ->latest();

        $query->when($request->query('theme'), fn ($q, $theme) => $q->where('theme', $theme));
        $query->when($request->query('search'), function ($q, $search): void {
            $q->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$search}%")
                ->orWhere('team_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        });

        return $this->data($this->apiCollection($query->get()));
    }

    public function show(Project $project): JsonResponse
    {
        abort_unless($project->is_approved && $project->rejected_at === null, 404);

        return $this->data($project->toApiArray());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ad' => ['required', 'string', 'max:180'],
            'etkinlikId' => ['nullable', 'integer', 'exists:events,id'],
            'tema' => ['required', 'string', 'max:120'],
            'parkur' => ['nullable', 'string', 'max:120'],
            'takimAdi' => ['required', 'string', 'max:160'],
            'katilimciIller' => ['required', 'array', 'min:1'],
            'katilimciIller.*' => ['string', 'max:80'],
            'aciklama' => ['required', 'string', 'max:5000'],
            'githubLink' => ['required', 'url', 'starts_with:https://github.com/', 'max:500'],
            'demoLink' => ['nullable', 'url', 'max:500'],
            'gorselUrl' => ['nullable', 'string', 'max:2000'],
            'promptDosyaUrl' => ['nullable', 'string', 'max:2000'],
            'etikKontrol' => ['sometimes', 'boolean'],
        ]);

        if ($data['tema'] === 'vibe-coding' && empty($data['etikKontrol'])) {
            abort(422, 'Vibe Coding temasi icin etik kontrol beyanı zorunludur.');
        }

        if (! empty($data['etkinlikId'])) {
            $event = Event::findOrFail($data['etkinlikId']);
            abort_unless($event->isApplicationOpen(), 422, 'Proje sadece basvuruya acik etkinlige baglanabilir.');
        }

        $project = Project::create([
            'title' => $data['ad'],
            'event_id' => $data['etkinlikId'] ?? null,
            'theme' => $data['tema'],
            'track' => $data['parkur'] ?? null,
            'team_name' => $data['takimAdi'],
            'participating_cities' => $data['katilimciIller'],
            'description' => $this->sanitizeRichText($data['aciklama']),
            'github_link' => $data['githubLink'],
            'demo_link' => $data['demoLink'] ?? null,
            'image_url' => $data['gorselUrl'] ?? null,
            'prompt_file_url' => $data['promptDosyaUrl'] ?? null,
            'ethics_checked' => (bool) ($data['etikKontrol'] ?? false),
            'is_approved' => false,
            'is_featured' => false,
            'user_id' => $request->user()->id,
        ]);

        return $this->data($project->toApiArray(), 201);
    }
}
