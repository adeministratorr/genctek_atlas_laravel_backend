<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Project;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class FirebaseSeedSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/firebase_seed.json');
        if (! file_exists($path)) {
            return;
        }

        $seed = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $admin = $this->seedUser(
            'admin@genctek.org',
            'Sistem Yoneticisi',
            User::ROLE_ADMIN,
            city: 'Konya',
            badges: ['admin-badge'],
        );
        $teacher = $this->seedUser(
            'teacher@genctek.org',
            'Mehmet Demir',
            User::ROLE_TEACHER,
            city: 'Konya',
            district: 'Selcuklu',
            schoolId: 'static-42-selcuklu-0',
            schoolName: 'Selcuklu Mesleki ve Teknik Anadolu Lisesi',
        );
        $student = $this->seedUser(
            'student@genctek.org',
            'Ali Kaya',
            User::ROLE_STUDENT,
            city: 'Konya',
            district: 'Selcuklu',
            schoolId: 'static-42-selcuklu-0',
            schoolName: 'Selcuklu Mesleki ve Teknik Anadolu Lisesi',
        );

        $this->importEvents($seed['events'] ?? [], $teacher, $admin);
        $this->importProjects($seed['projects'] ?? [], $student, $admin);
        $this->importGroups($seed['groups'] ?? [], $teacher);
    }

    private function importEvents(array $events, User $creator, User $reviewer): void
    {
        foreach ($events as $item) {
            $isApproved = (bool) ($item['onaylandi'] ?? true);

            Event::updateOrCreate(
                ['title' => $item['ad']],
                [
                    'theme' => $item['tema'] ?? 'diger',
                    'format' => $item['format'] ?? null,
                    'city' => $item['il'] ?? 'Konya',
                    'district' => $item['ilce'] ?? null,
                    'scope' => $item['kapsam'] ?? 'il',
                    'event_status' => $item['durum'] ?? 'gerceklesti',
                    'event_date' => $this->date($item['tarih'] ?? null),
                    'participant_count' => (int) ($item['katilimciSayisi'] ?? 0),
                    'description' => $item['aciklama'] ?? '',
                    'link' => $this->nullable($item['baglanti'] ?? null),
                    'image_url' => $this->nullable($item['gorselUrl'] ?? null),
                    'gallery' => $item['galeri'] ?? [],
                    'participating_schools' => $item['katilanOkullar'] ?? null,
                    'school' => $item['okul'] ?? null,
                    'organizing_cities' => $item['duzenleyenIller'] ?? array_values(array_filter([$item['il'] ?? null])),
                    'latitude' => $item['enlem'] ?? null,
                    'longitude' => $item['boylam'] ?? null,
                    'is_approved' => $isApproved,
                    'is_featured' => (bool) ($item['oneCikar'] ?? false),
                    'is_upcoming' => (bool) ($item['yaklasan'] ?? (($item['durum'] ?? '') === 'duyuru')),
                    'creator_id' => $creator->id,
                    'reviewed_by' => $isApproved ? $reviewer->id : null,
                    'approved_at' => $isApproved ? now() : null,
                    'rejected_at' => null,
                ],
            );
        }
    }

    private function importProjects(array $projects, User $owner, User $reviewer): void
    {
        foreach ($projects as $item) {
            $event = isset($item['etkinlikAd'])
                ? Event::where('title', $item['etkinlikAd'])->first()
                : null;
            $isApproved = (bool) ($item['onaylandi'] ?? true);

            Project::updateOrCreate(
                ['title' => $item['ad']],
                [
                    'event_id' => $event?->id,
                    'theme' => $item['tema'] ?? 'diger',
                    'track' => $item['parkur'] ?? null,
                    'team_name' => $item['takimAdi'] ?? 'GençTek Takımı',
                    'participating_cities' => $item['katilimciIller'] ?? [],
                    'description' => $item['aciklama'] ?? '',
                    'github_link' => $this->nullable($item['githubLink'] ?? null) ?: 'https://github.com/genctek-atlas/seed-project',
                    'demo_link' => $this->nullable($item['demoLink'] ?? null),
                    'image_url' => $this->nullable($item['gorselUrl'] ?? null),
                    'prompt_file_url' => $this->nullable($item['promptDosyaUrl'] ?? null),
                    'ethics_checked' => (bool) ($item['etikKontrol'] ?? false),
                    'is_approved' => $isApproved,
                    'is_featured' => (bool) ($item['oneCikar'] ?? false),
                    'user_id' => $owner->id,
                    'reviewed_by' => $isApproved ? $reviewer->id : null,
                    'approved_at' => $isApproved ? now() : null,
                    'rejected_at' => null,
                ],
            );
        }
    }

    private function importGroups(array $groups, User $fallbackCreator): void
    {
        $seedUsers = $this->seedGroupUsers($groups);

        foreach ($groups as $item) {
            $creator = $seedUsers[$item['olusturanId'] ?? ''] ?? $fallbackCreator;
            $group = StudyGroup::updateOrCreate(
                ['invite_code' => strtoupper($item['inviteCode'])],
                [
                    'title' => $item['ad'],
                    'description' => $item['aciklama'] ?? null,
                    'theme' => $item['tema'] ?? null,
                    'city' => $item['il'] ?? $creator->city,
                    'district' => null,
                    'school_id' => $item['schoolId'] ?? $creator->school_id,
                    'creator_id' => $creator->id,
                ],
            );

            $memberIds = collect($item['members'] ?? [])
                ->map(fn (string $externalId) => $seedUsers[$externalId]->id ?? null)
                ->filter()
                ->push($creator->id)
                ->unique()
                ->values()
                ->all();

            $group->members()->syncWithoutDetaching($memberIds);
        }
    }

    /**
     * @return array<string, User>
     */
    private function seedGroupUsers(array $groups): array
    {
        $profiles = [];

        foreach ($groups as $group) {
            if (! empty($group['olusturanId'])) {
                $profiles[$group['olusturanId']] = [
                    'name' => $group['olusturanAd'] ?? $group['olusturanId'],
                    'city' => $group['il'] ?? null,
                    'school_id' => $group['schoolId'] ?? null,
                ];
            }

            foreach ($group['members'] ?? [] as $memberId) {
                $profiles[$memberId] ??= [
                    'name' => 'Seed Kullanici '.str_replace('seed-user-', '', $memberId),
                    'city' => $group['il'] ?? null,
                    'school_id' => $group['schoolId'] ?? null,
                ];
            }
        }

        $users = [];
        foreach ($profiles as $externalId => $profile) {
            $users[$externalId] = $this->seedUser(
                $externalId.'@seed.genctek.local',
                $profile['name'],
                User::ROLE_TEACHER,
                city: $profile['city'] ?? 'Konya',
                schoolId: $profile['school_id'] ?? null,
                schoolName: $profile['school_id'] ?? null,
            );
        }

        return $users;
    }

    private function seedUser(
        string $email,
        string $name,
        string $role,
        ?string $city = null,
        ?string $district = null,
        ?string $schoolId = null,
        ?string $schoolName = null,
        array $badges = [],
    ): User {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => $role,
                'city' => $city,
                'district' => $district,
                'school_id' => $schoolId,
                'school_name' => $schoolName,
                'badges' => $badges,
                'is_approved' => true,
                'approved_at' => now(),
            ],
        );
    }

    private function date(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        return Carbon::parse($value)->toDateString();
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
