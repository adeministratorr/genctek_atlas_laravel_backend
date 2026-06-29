<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use App\Models\EventApplication;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends ApiController
{
    public function pending(Request $request): JsonResponse
    {
        $user = $request->user();

        $events = Event::query()->where('is_approved', false)->whereNull('rejected_at')->latest()->get()
            ->filter(fn (Event $event) => $user->canModerateCity($event->city));
        $projects = Project::query()->where('is_approved', false)->whereNull('rejected_at')->latest()->get()
            ->filter(function (Project $project) use ($user): bool {
                if ($user->isAdmin()) {
                    return true;
                }

                return in_array($user->city, $project->participating_cities ?: [], true);
            });
        $applications = EventApplication::query()->with('event')->where('is_approved', false)->whereNull('rejected_at')->latest()->get()
            ->filter(fn (EventApplication $application) => $user->canModerateCity($application->event?->city));

        return $this->data([
            'events' => $this->apiCollection($events),
            'projects' => $this->apiCollection($projects),
            'applications' => $this->apiCollection($applications),
            'users' => $this->apiCollection($this->pendingUsers($request)),
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = User::query()->latest();

        if (! $user->isAdmin()) {
            $query->where('city', $user->city);
        }

        $query->when($request->query('role'), fn ($q, $role) => $q->where('role', $role));
        $query->when($request->query('city'), fn ($q, $city) => $q->where('city', $city));
        $query->when($request->query('district'), fn ($q, $district) => $q->where('district', $district));
        $query->when($request->query('schoolId'), fn ($q, $schoolId) => $q->where('school_id', $schoolId));
        $query->when($request->query('school'), fn ($q, $school) => $q->where('school_name', 'like', "%{$school}%"));
        $query->when($request->boolean('representative'), fn ($q) => $q
            ->where('role', User::ROLE_STUDENT)
            ->where('student_profile->schoolRepresentative', true));
        $query->when($request->query('pending'), fn ($q) => $q->where('is_approved', false));
        $query->when($request->query('search'), function ($q, $search): void {
            $q->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('school_name', 'like', "%{$search}%"));
        });

        return $this->data($this->apiCollection($query->limit(250)->get()));
    }

    public function events(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Event::query()
            ->orderByDesc('is_featured')
            ->latest('event_date')
            ->latest();

        if (! $user->isAdmin()) {
            $query->where('city', $user->city);
        }

        $query->when($request->query('city'), fn ($q, $city) => $q->where('city', $city));
        $query->when($request->query('district'), fn ($q, $district) => $q->where('district', $district));
        $query->when($request->query('theme'), fn ($q, $theme) => $q->where('theme', $theme));
        $query->when($request->query('status'), function ($q, $status): void {
            match ($status) {
                'pending' => $q->where('is_approved', false)->whereNull('rejected_at'),
                'approved' => $q->where('is_approved', true)->whereNull('rejected_at'),
                'rejected' => $q->whereNotNull('rejected_at'),
                'applicationOpen' => $q->applicationOpen(),
                default => null,
            };
        });
        $query->when($request->query('search'), function ($q, $search): void {
            $q->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        });

        return $this->data($this->apiCollection($query->limit(500)->get()));
    }

    public function projects(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Project::query()
            ->orderByDesc('is_featured')
            ->latest();

        if (! $user->isAdmin()) {
            $query->whereJsonContains('participating_cities', $user->city);
        }

        $query->when($request->query('city'), fn ($q, $city) => $q->whereJsonContains('participating_cities', $city));
        $query->when($request->query('theme'), fn ($q, $theme) => $q->where('theme', $theme));
        $query->when($request->query('status'), function ($q, $status): void {
            match ($status) {
                'pending' => $q->where('is_approved', false)->whereNull('rejected_at'),
                'approved' => $q->where('is_approved', true)->whereNull('rejected_at'),
                'rejected' => $q->whereNotNull('rejected_at'),
                default => null,
            };
        });
        $query->when($request->query('search'), function ($q, $search): void {
            $q->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$search}%")
                ->orWhere('team_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        });

        return $this->data($this->apiCollection($query->limit(500)->get()));
    }

    public function approveUser(Request $request, User $target): JsonResponse
    {
        abort_unless($this->canManageUser($request->user(), $target), 403);
        $target->forceFill([
            'is_approved' => true,
            'approved_at' => now(),
        ])->save();

        $this->notifyUser($target->id, 'Hesabiniz Onaylandi', 'GençTek Atlas hesabiniz onaylandi.', 'user', 'dashboard');

        return $this->data($target->fresh()->toApiArray());
    }

    public function rejectUser(Request $request, User $target): JsonResponse
    {
        abort_unless($this->canManageUser($request->user(), $target), 403);
        abort_if($target->isHighPrivilege(), 403, 'Yetkili kullanici reddedilemez.');

        $target->forceFill([
            'is_approved' => false,
            'approved_at' => null,
        ])->save();

        return $this->data($target->fresh()->toApiArray());
    }

    public function updateUserRole(Request $request, User $target): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_if($target->id === $request->user()->id, 422, 'Kendi rolunuzu degistiremezsiniz.');

        $data = $request->validate([
            'role' => ['required', Rule::in([
                User::ROLE_STUDENT,
                User::ROLE_TEACHER,
                User::ROLE_PRINCIPAL,
                User::ROLE_COORDINATOR,
                User::ROLE_COMMISSION,
                User::ROLE_ADMIN,
            ])],
        ]);

        $target->forceFill([
            'role' => $data['role'],
            'is_approved' => true,
            'approved_at' => $target->approved_at ?: now(),
        ])->save();

        return $this->data($target->fresh()->toApiArray());
    }

    public function updateUser(Request $request, User $target): JsonResponse
    {
        abort_unless($this->canManageUser($request->user(), $target), 403);

        $data = $request->validate([
            'adSoyad' => ['sometimes', 'string', 'max:140'],
            'name' => ['sometimes', 'string', 'max:140'],
            'eposta' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'telefon' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'il' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'ilce' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'schoolId' => ['nullable', 'string', 'max:255'],
            'okul' => ['nullable', 'string', 'max:255'],
            'schoolName' => ['nullable', 'string', 'max:255'],
            'role' => ['sometimes', Rule::in([
                User::ROLE_STUDENT,
                User::ROLE_TEACHER,
                User::ROLE_PRINCIPAL,
                User::ROLE_COORDINATOR,
                User::ROLE_COMMISSION,
                User::ROLE_ADMIN,
            ])],
            'onaylandi' => ['sometimes', 'boolean'],
            'okulTemsilcisi' => ['sometimes', 'boolean'],
        ]);

        abort_if(isset($data['role']) && ! $request->user()->isAdmin(), 403, 'Rol degistirme yetkisi yok.');
        abort_if(isset($data['role']) && $target->id === $request->user()->id, 422, 'Kendi rolunuzu degistiremezsiniz.');

        $profile = $target->student_profile ?: [];
        if (array_key_exists('okulTemsilcisi', $data)) {
            $profile['schoolRepresentative'] = (bool) $data['okulTemsilcisi'];
        }

        $target->forceFill([
            'name' => $data['adSoyad'] ?? $data['name'] ?? $target->name,
            'email' => $data['eposta'] ?? $data['email'] ?? $target->email,
            'phone' => $data['telefon'] ?? $data['phone'] ?? $target->phone,
            'city' => $data['il'] ?? $data['city'] ?? $target->city,
            'district' => $data['ilce'] ?? $data['district'] ?? $target->district,
            'school_id' => $data['schoolId'] ?? $target->school_id,
            'school_name' => $data['okul'] ?? $data['schoolName'] ?? $target->school_name,
            'role' => $data['role'] ?? $target->role,
            'is_approved' => array_key_exists('onaylandi', $data) ? (bool) $data['onaylandi'] : $target->is_approved,
            'student_profile' => $profile,
            'approved_at' => array_key_exists('onaylandi', $data)
                ? ((bool) $data['onaylandi'] ? ($target->approved_at ?: now()) : null)
                : $target->approved_at,
        ])->save();

        return $this->data($target->fresh()->toApiArray());
    }

    public function deleteUser(Request $request, User $target): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_if($target->id === $request->user()->id, 422, 'Kendi hesabinizi silemezsiniz.');

        $target->delete();

        return $this->message('Kullanici silindi.');
    }

    public function schoolRepresentative(Request $request, User $target): JsonResponse
    {
        abort_unless($this->canManageUser($request->user(), $target), 403);
        abort_unless($target->role === User::ROLE_STUDENT, 422, 'Sadece ogrenciler okul temsilcisi yapilabilir.');

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $profile = $target->student_profile ?: [];
        $profile['schoolRepresentative'] = (bool) $data['enabled'];
        $target->forceFill(['student_profile' => $profile])->save();

        return $this->data($target->fresh()->toApiArray());
    }

    public function approveEvent(Request $request, Event $event): JsonResponse
    {
        abort_unless($request->user()->canModerateCity($event->city), 403);
        $event->forceFill([
            'is_approved' => true,
            'reviewed_by' => $request->user()->id,
            'approved_at' => now(),
            'rejected_at' => null,
        ])->save();

        if ($event->creator_id) {
            $this->notifyUser($event->creator_id, 'Etkinliginiz Onaylandi', 'Etkinlik kaydiniz onaylandi.', 'event', 'events');
        }

        return $this->data($event->toApiArray());
    }

    public function rejectEvent(Request $request, Event $event): JsonResponse
    {
        abort_unless($request->user()->canModerateCity($event->city), 403);
        $event->forceFill(['reviewed_by' => $request->user()->id, 'rejected_at' => now(), 'is_approved' => false])->save();

        return $this->data($event->toApiArray());
    }

    public function featureEvent(Request $request, Event $event): JsonResponse
    {
        $event->forceFill(['is_featured' => $request->boolean('featured', true)])->save();

        return $this->data($event->toApiArray());
    }

    public function updateEvent(Request $request, Event $event): JsonResponse
    {
        abort_unless($request->user()->canModerateCity($event->city), 403);

        $data = $request->validate([
            'ad' => ['sometimes', 'string', 'max:180'],
            'tema' => ['sometimes', 'string', 'max:120'],
            'format' => ['nullable', 'string', 'max:80'],
            'il' => ['sometimes', 'string', 'max:80'],
            'ilce' => ['nullable', 'string', 'max:120'],
            'kapsam' => ['nullable', Rule::in(['il', 'ilce', 'okul', 'turkiye'])],
            'durum' => ['nullable', Rule::in(['gerceklesti', 'duyuru'])],
            'duyuruEtkinlikId' => ['nullable', 'string', 'max:120'],
            'ogrenciSiniri' => ['nullable', 'integer', 'min:1'],
            'basvuruKisitlama' => ['nullable', 'array'],
            'detay' => ['nullable', 'string', 'max:5000'],
            'tarih' => ['nullable', 'date'],
            'katilimciSayisi' => ['nullable', 'integer', 'min:0'],
            'aciklama' => ['sometimes', 'string', 'max:5000'],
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
            'oneCikar' => ['sometimes', 'boolean'],
            'onaylandi' => ['sometimes', 'boolean'],
        ]);

        $event->forceFill([
            'title' => $data['ad'] ?? $event->title,
            'theme' => $data['tema'] ?? $event->theme,
            'format' => array_key_exists('format', $data) ? $data['format'] : $event->format,
            'city' => $data['il'] ?? $event->city,
            'district' => array_key_exists('ilce', $data) ? $data['ilce'] : $event->district,
            'scope' => array_key_exists('kapsam', $data) ? ($data['kapsam'] ?? 'il') : $event->scope,
            'event_status' => array_key_exists('durum', $data) ? $data['durum'] : $event->event_status,
            'announcement_event_id' => array_key_exists('duyuruEtkinlikId', $data) ? $data['duyuruEtkinlikId'] : $event->announcement_event_id,
            'student_limit' => array_key_exists('ogrenciSiniri', $data) ? $data['ogrenciSiniri'] : $event->student_limit,
            'application_rules' => array_key_exists('basvuruKisitlama', $data) ? $data['basvuruKisitlama'] : $event->application_rules,
            'detail' => array_key_exists('detay', $data) ? $this->sanitizeRichText($data['detay']) : $event->detail,
            'event_date' => array_key_exists('tarih', $data) ? $data['tarih'] : $event->event_date,
            'participant_count' => array_key_exists('katilimciSayisi', $data) ? (int) ($data['katilimciSayisi'] ?? 0) : $event->participant_count,
            'description' => array_key_exists('aciklama', $data) ? $this->sanitizeRichText($data['aciklama']) : $event->description,
            'link' => array_key_exists('baglanti', $data) ? $data['baglanti'] : $event->link,
            'image_url' => array_key_exists('gorselUrl', $data) ? $data['gorselUrl'] : $event->image_url,
            'gallery' => array_key_exists('galeri', $data) ? ($data['galeri'] ?? []) : $event->gallery,
            'files' => array_key_exists('dosyalar', $data) ? ($data['dosyalar'] ?? []) : $event->files,
            'participating_schools' => array_key_exists('katilanOkullar', $data) ? $data['katilanOkullar'] : $event->participating_schools,
            'school' => array_key_exists('okul', $data) ? $data['okul'] : $event->school,
            'organizing_cities' => array_key_exists('duzenleyenIller', $data) ? ($data['duzenleyenIller'] ?? []) : $event->organizing_cities,
            'latitude' => array_key_exists('enlem', $data) ? $data['enlem'] : $event->latitude,
            'longitude' => array_key_exists('boylam', $data) ? $data['boylam'] : $event->longitude,
            'is_featured' => array_key_exists('oneCikar', $data) ? (bool) $data['oneCikar'] : $event->is_featured,
            'is_approved' => array_key_exists('onaylandi', $data) ? (bool) $data['onaylandi'] : $event->is_approved,
            'is_upcoming' => array_key_exists('durum', $data) ? $data['durum'] === 'duyuru' : $event->is_upcoming,
            'reviewed_by' => array_key_exists('onaylandi', $data) ? $request->user()->id : $event->reviewed_by,
            'approved_at' => array_key_exists('onaylandi', $data) && (bool) $data['onaylandi'] ? ($event->approved_at ?: now()) : $event->approved_at,
            'rejected_at' => array_key_exists('onaylandi', $data) && (bool) $data['onaylandi'] ? null : $event->rejected_at,
        ])->save();

        return $this->data($event->fresh()->toApiArray());
    }

    public function deleteEvent(Request $request, Event $event): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $event->delete();

        return $this->message('Etkinlik silindi.');
    }

    public function approveProject(Request $request, Project $project): JsonResponse
    {
        abort_unless($this->canModerateProject($request, $project), 403);
        $project->forceFill([
            'is_approved' => true,
            'reviewed_by' => $request->user()->id,
            'approved_at' => now(),
            'rejected_at' => null,
        ])->save();

        if ($project->user_id) {
            $this->notifyUser($project->user_id, 'Projeniz Onaylandi', 'Proje kaydiniz onaylandi.', 'project', 'projects');
            $this->awardXp($project->user_id, 100, 'Girisimci');
        }

        return $this->data($project->toApiArray());
    }

    public function rejectProject(Request $request, Project $project): JsonResponse
    {
        abort_unless($this->canModerateProject($request, $project), 403);
        $project->forceFill(['reviewed_by' => $request->user()->id, 'rejected_at' => now(), 'is_approved' => false])->save();

        return $this->data($project->toApiArray());
    }

    public function featureProject(Request $request, Project $project): JsonResponse
    {
        $project->forceFill(['is_featured' => $request->boolean('featured', true)])->save();

        return $this->data($project->toApiArray());
    }

    public function updateProject(Request $request, Project $project): JsonResponse
    {
        abort_unless($this->canModerateProject($request, $project), 403);

        $data = $request->validate([
            'ad' => ['sometimes', 'string', 'max:180'],
            'etkinlikId' => ['nullable', 'integer', 'exists:events,id'],
            'tema' => ['sometimes', 'string', 'max:120'],
            'parkur' => ['nullable', 'string', 'max:120'],
            'takimAdi' => ['sometimes', 'string', 'max:160'],
            'katilimciIller' => ['sometimes', 'array', 'min:1'],
            'katilimciIller.*' => ['string', 'max:80'],
            'aciklama' => ['sometimes', 'string', 'max:5000'],
            'githubLink' => ['sometimes', 'url', 'starts_with:https://github.com/', 'max:500'],
            'demoLink' => ['nullable', 'url', 'max:500'],
            'gorselUrl' => ['nullable', 'string', 'max:2000'],
            'promptDosyaUrl' => ['nullable', 'string', 'max:2000'],
            'etikKontrol' => ['sometimes', 'boolean'],
            'oneCikar' => ['sometimes', 'boolean'],
            'onaylandi' => ['sometimes', 'boolean'],
        ]);

        if (($data['tema'] ?? $project->theme) === 'vibe-coding' && empty($data['etikKontrol']) && ! $project->ethics_checked) {
            abort(422, 'Vibe Coding temasi icin etik kontrol beyanı zorunludur.');
        }

        if (! empty($data['etkinlikId'])) {
            $event = Event::findOrFail($data['etkinlikId']);
            abort_unless($event->isApplicationOpen() || $event->id === $project->event_id, 422, 'Proje sadece basvuruya acik etkinlige baglanabilir.');
        }

        $project->forceFill([
            'title' => $data['ad'] ?? $project->title,
            'event_id' => array_key_exists('etkinlikId', $data) ? $data['etkinlikId'] : $project->event_id,
            'theme' => $data['tema'] ?? $project->theme,
            'track' => array_key_exists('parkur', $data) ? $data['parkur'] : $project->track,
            'team_name' => $data['takimAdi'] ?? $project->team_name,
            'participating_cities' => $data['katilimciIller'] ?? $project->participating_cities,
            'description' => array_key_exists('aciklama', $data) ? $this->sanitizeRichText($data['aciklama']) : $project->description,
            'github_link' => $data['githubLink'] ?? $project->github_link,
            'demo_link' => array_key_exists('demoLink', $data) ? $data['demoLink'] : $project->demo_link,
            'image_url' => array_key_exists('gorselUrl', $data) ? $data['gorselUrl'] : $project->image_url,
            'prompt_file_url' => array_key_exists('promptDosyaUrl', $data) ? $data['promptDosyaUrl'] : $project->prompt_file_url,
            'ethics_checked' => array_key_exists('etikKontrol', $data) ? (bool) $data['etikKontrol'] : $project->ethics_checked,
            'is_featured' => array_key_exists('oneCikar', $data) ? (bool) $data['oneCikar'] : $project->is_featured,
            'is_approved' => array_key_exists('onaylandi', $data) ? (bool) $data['onaylandi'] : $project->is_approved,
            'reviewed_by' => array_key_exists('onaylandi', $data) ? $request->user()->id : $project->reviewed_by,
            'approved_at' => array_key_exists('onaylandi', $data) && (bool) $data['onaylandi'] ? ($project->approved_at ?: now()) : $project->approved_at,
            'rejected_at' => array_key_exists('onaylandi', $data) && (bool) $data['onaylandi'] ? null : $project->rejected_at,
        ])->save();

        return $this->data($project->fresh()->toApiArray());
    }

    public function deleteProject(Request $request, Project $project): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $project->delete();

        return $this->message('Proje silindi.');
    }

    public function approveApplication(Request $request, EventApplication $application): JsonResponse
    {
        $application->load('event');
        abort_unless($request->user()->canModerateCity($application->event?->city), 403);
        $application->forceFill([
            'is_approved' => true,
            'reviewed_by' => $request->user()->id,
            'approved_at' => now(),
            'rejected_at' => null,
        ])->save();

        if ($application->teacher_id) {
            $this->notifyUser($application->teacher_id, 'Basvurunuz Onaylandi', 'Etkinlik basvurunuz onaylandi.', 'application', 'events');
        }

        return $this->data($application->toApiArray());
    }

    public function rejectApplication(Request $request, EventApplication $application): JsonResponse
    {
        $application->load('event');
        abort_unless($request->user()->canModerateCity($application->event?->city), 403);
        $application->forceFill(['reviewed_by' => $request->user()->id, 'rejected_at' => now(), 'is_approved' => false])->save();

        return $this->data($application->toApiArray());
    }

    private function canModerateProject(Request $request, Project $project): bool
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return true;
        }

        return in_array($user->city, $project->participating_cities ?: [], true);
    }

    private function pendingUsers(Request $request)
    {
        $user = $request->user();
        $query = User::query()
            ->where('is_approved', false)
            ->whereNotIn('role', [User::ROLE_ADMIN, User::ROLE_COORDINATOR, User::ROLE_COMMISSION])
            ->latest();

        if (! $user->isAdmin()) {
            $query->where('city', $user->city);
        }

        return $query->get();
    }

    private function canManageUser(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->hasAnyRole([User::ROLE_COORDINATOR, User::ROLE_COMMISSION])) {
            return $actor->city === $target->city && ! $target->isHighPrivilege();
        }

        return false;
    }
}
