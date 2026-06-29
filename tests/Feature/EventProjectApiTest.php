<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_event_listing_only_returns_approved_records(): void
    {
        Event::create($this->eventPayload(['title' => 'Approved Event', 'is_approved' => true]));
        Event::create($this->eventPayload(['title' => 'Pending Event', 'is_approved' => false]));

        $this->getJson('/api/events')
            ->assertOk()
            ->assertJsonFragment(['ad' => 'Approved Event'])
            ->assertJsonMissing(['ad' => 'Pending Event']);
    }

    public function test_public_event_listing_prioritizes_featured_and_filters_application_open_records(): void
    {
        Event::create($this->eventPayload([
            'title' => 'Normal Event',
            'event_date' => now()->addDays(20)->toDateString(),
            'is_featured' => false,
        ]));
        Event::create($this->eventPayload([
            'title' => 'Featured Event',
            'event_date' => now()->addDays(10)->toDateString(),
            'is_featured' => true,
        ]));
        Event::create($this->eventPayload([
            'title' => 'Application Open Event',
            'event_status' => 'duyuru',
            'event_date' => now()->addDay()->toDateString(),
            'is_upcoming' => true,
        ]));
        Event::create($this->eventPayload([
            'title' => 'Expired Application Event',
            'event_status' => 'duyuru',
            'event_date' => now()->subDay()->toDateString(),
            'is_upcoming' => true,
        ]));

        $this->getJson('/api/events')
            ->assertOk()
            ->assertJsonPath('data.0.ad', 'Featured Event');

        $this->getJson('/api/events?applicationOpen=1')
            ->assertOk()
            ->assertJsonFragment(['ad' => 'Application Open Event'])
            ->assertJsonMissing(['ad' => 'Expired Application Event'])
            ->assertJsonMissing(['ad' => 'Normal Event']);
    }

    public function test_authenticated_event_submission_starts_pending(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_TEACHER]));

        $this->postJson('/api/events', [
            'ad' => 'Yeni Robotik Etkinlik',
            'tema' => 'robotik-kodlama',
            'format' => 'Yuz Yuze',
            'il' => 'Konya',
            'tarih' => now()->addWeek()->toDateString(),
            'aciklama' => 'Ogrenci projeleri icin etkinlik.',
            'baglanti' => 'https://example.com',
            'galeri' => [
                ['url' => 'https://example.com/gallery.webp', 'aciklama' => 'Robotik atölyesi'],
            ],
            'dosyalar' => [
                ['url' => 'https://example.com/program.pdf', 'ad' => 'Program', 'aciklama' => 'Etkinlik programı'],
            ],
            'duzenleyenIller' => ['Konya', 'Bursa'],
            'katilanOkullar' => [
                ['tur' => 'il', 'ad' => 'Bursa', 'sayi' => 60],
                ['tur' => 'okul', 'ad' => 'Selcuklu MTAL', 'sayi' => 24],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.onaylandi', false)
            ->assertJsonPath('data.oneCikar', false)
            ->assertJsonPath('data.galeri.0.aciklama', 'Robotik atölyesi')
            ->assertJsonPath('data.dosyalar.0.ad', 'Program')
            ->assertJsonPath('data.duzenleyenIller.1', 'Bursa')
            ->assertJsonPath('data.katilanOkullar.0.ad', 'Bursa')
            ->assertJsonPath('data.katilanOkullar.1.sayi', 24);
    }

    public function test_admin_can_approve_event_and_feature_project(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_approved' => true]);
        $pendingEvent = Event::create($this->eventPayload(['title' => 'Pending Event', 'is_approved' => false]));
        $project = Project::create($this->projectPayload(['is_approved' => true]));

        Sanctum::actingAs($admin);

        $this->patchJson('/api/admin/events/'.$pendingEvent->id.'/approve')
            ->assertOk()
            ->assertJsonPath('data.onaylandi', true);

        $this->patchJson('/api/admin/projects/'.$project->id.'/feature', ['featured' => true])
            ->assertOk()
            ->assertJsonPath('data.oneCikar', true);

        $this->assertTrue($pendingEvent->fresh()->is_approved);
        $this->assertTrue($project->fresh()->is_featured);
    }

    public function test_admin_can_list_and_update_events(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_approved' => true]);
        $event = Event::create($this->eventPayload([
            'title' => 'Eski Etkinlik',
            'city' => 'Konya',
            'is_approved' => false,
        ]));

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/events?status=pending&city=Konya')
            ->assertOk()
            ->assertJsonFragment(['ad' => 'Eski Etkinlik']);

        $this->patchJson('/api/admin/events/'.$event->id, [
            'ad' => 'Guncel Etkinlik',
            'tarih' => now()->addDays(5)->toDateString(),
            'katilimciSayisi' => 42,
            'gorselUrl' => '/storage/uploads/events/cover.webp',
            'galeri' => [
                ['url' => '/storage/uploads/events/gallery.webp', 'aciklama' => 'Galeri'],
            ],
            'dosyalar' => [
                ['url' => '/storage/uploads/events/program.pdf', 'ad' => 'Program', 'aciklama' => 'Etkinlik programı'],
            ],
            'duzenleyenIller' => ['Konya', 'Bursa'],
            'katilanOkullar' => [
                ['tur' => 'okul', 'ad' => 'Guncel Okul', 'sayi' => 35],
            ],
            'onaylandi' => true,
            'oneCikar' => true,
        ])->assertOk()
            ->assertJsonPath('data.ad', 'Guncel Etkinlik')
            ->assertJsonPath('data.katilimciSayisi', 42)
            ->assertJsonPath('data.gorselUrl', '/storage/uploads/events/cover.webp')
            ->assertJsonPath('data.galeri.0.url', '/storage/uploads/events/gallery.webp')
            ->assertJsonPath('data.dosyalar.0.ad', 'Program')
            ->assertJsonPath('data.duzenleyenIller.1', 'Bursa')
            ->assertJsonPath('data.katilanOkullar.0.sayi', 35)
            ->assertJsonPath('data.onaylandi', true)
            ->assertJsonPath('data.oneCikar', true);
    }

    public function test_admin_can_list_update_and_delete_projects(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_approved' => true]);
        $project = Project::create($this->projectPayload([
            'title' => 'Eski Proje',
            'is_approved' => false,
            'participating_cities' => ['Konya'],
        ]));

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/projects?status=pending&city=Konya')
            ->assertOk()
            ->assertJsonFragment(['ad' => 'Eski Proje']);

        $this->patchJson('/api/admin/projects/'.$project->id, [
            'ad' => 'Guncel Proje',
            'tema' => 'yapay-zeka',
            'parkur' => 'Final',
            'takimAdi' => 'Atlas 2',
            'katilimciIller' => ['Ankara'],
            'aciklama' => 'Guncel proje aciklamasi.',
            'githubLink' => 'https://github.com/genctek-atlas/updated',
            'demoLink' => 'https://example.com/demo',
            'gorselUrl' => '/storage/uploads/projects/cover.webp',
            'promptDosyaUrl' => '/storage/uploads/prompts/project.md',
            'etikKontrol' => true,
            'onaylandi' => true,
            'oneCikar' => true,
        ])->assertOk()
            ->assertJsonPath('data.ad', 'Guncel Proje')
            ->assertJsonPath('data.takimAdi', 'Atlas 2')
            ->assertJsonPath('data.katilimciIller.0', 'Ankara')
            ->assertJsonPath('data.gorselUrl', '/storage/uploads/projects/cover.webp')
            ->assertJsonPath('data.promptDosyaUrl', '/storage/uploads/prompts/project.md')
            ->assertJsonPath('data.onaylandi', true)
            ->assertJsonPath('data.oneCikar', true);

        $this->deleteJson('/api/admin/projects/'.$project->id)
            ->assertOk();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_project_requires_github_url_and_starts_pending(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_STUDENT]));

        $this->postJson('/api/projects', [
            'ad' => 'Akilli Sulama',
            'tema' => 'vibe-coding',
            'takimAdi' => 'Atlas',
            'katilimciIller' => ['Konya'],
            'aciklama' => 'Sensor verileriyle sulama onerisi ureten proje.',
            'githubLink' => 'https://github.com/genctek-atlas/sulama',
            'etikKontrol' => true,
        ])->assertCreated()
            ->assertJsonPath('data.onaylandi', false);
    }

    public function test_rich_text_descriptions_are_sanitized_for_events_and_projects(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_TEACHER]));

        $eventResponse = $this->postJson('/api/events', [
            'ad' => 'HTML Etkinlik',
            'tema' => 'robotik-kodlama',
            'format' => 'Yuz Yuze',
            'il' => 'Konya',
            'aciklama' => '<h2 onclick="bad()">Program</h2><p>Güvenli <strong>metin</strong></p><script>alert(1)</script><a href="javascript:alert(1)">kötü</a><a href="https://example.com">iyi</a>',
        ])->assertCreated();

        $eventDescription = $eventResponse->json('data.aciklama');
        $this->assertStringContainsString('<h2>Program</h2>', $eventDescription);
        $this->assertStringContainsString('<strong>metin</strong>', $eventDescription);
        $this->assertStringContainsString('href="https://example.com"', $eventDescription);
        $this->assertStringNotContainsString('script', $eventDescription);
        $this->assertStringNotContainsString('onclick', $eventDescription);
        $this->assertStringNotContainsString('javascript:', $eventDescription);

        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_STUDENT]));

        $projectResponse = $this->postJson('/api/projects', [
            'ad' => 'HTML Proje',
            'tema' => 'vibe-coding',
            'takimAdi' => 'Atlas',
            'katilimciIller' => ['Konya'],
            'aciklama' => '<h3>Proje</h3><ul><li>Madde</li></ul><img src=x onerror=alert(1)>',
            'githubLink' => 'https://github.com/genctek-atlas/html-proje',
            'etikKontrol' => true,
        ])->assertCreated();

        $projectDescription = $projectResponse->json('data.aciklama');
        $this->assertStringContainsString('<h3>Proje</h3>', $projectDescription);
        $this->assertStringContainsString('<li>Madde</li>', $projectDescription);
        $this->assertStringNotContainsString('<img', $projectDescription);
        $this->assertStringNotContainsString('onerror', $projectDescription);
    }

    public function test_closed_event_cannot_receive_application_or_project_submission(): void
    {
        $event = Event::create($this->eventPayload(['event_status' => 'gerceklesti']));
        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_TEACHER]));

        $this->postJson('/api/event-applications', [
            'etkinlikId' => $event->id,
            'ogretmenId' => 1,
            'ogretmenBilgi' => [
                'adSoyad' => 'Ayse Ogretmen',
                'eposta' => 'ayse@example.com',
                'telefon' => '5550001122',
                'il' => 'Konya',
                'ilce' => 'Selcuklu',
                'okul' => 'Selcuklu MTAL',
            ],
            'ogrenciler' => [
                ['adSoyad' => 'Ogrenci', 'sinifSeviyesi' => '9', 'veliTelefon' => '5551112233'],
            ],
        ])->assertForbidden();

        $this->postJson('/api/projects', [
            'ad' => 'Kapali Etkinlik Projesi',
            'etkinlikId' => $event->id,
            'tema' => 'robotik-kodlama',
            'takimAdi' => 'Atlas',
            'katilimciIller' => ['Konya'],
            'aciklama' => 'Kapali etkinlige baglanamaz.',
            'githubLink' => 'https://github.com/genctek-atlas/closed',
            'etikKontrol' => true,
        ])->assertStatus(422);
    }

    public function test_application_accepts_tenth_grade_level(): void
    {
        $event = Event::create($this->eventPayload([
            'event_status' => 'duyuru',
            'event_date' => now()->addDay()->toDateString(),
            'is_upcoming' => true,
        ]));
        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_TEACHER]));

        $this->postJson('/api/event-applications', [
            'etkinlikId' => $event->id,
            'ogretmenId' => 1,
            'ogretmenBilgi' => [
                'adSoyad' => 'Ayse Ogretmen',
                'eposta' => 'ayse@example.com',
                'telefon' => '5550001122',
                'il' => 'Konya',
                'ilce' => 'Selcuklu',
                'okul' => 'Selcuklu MTAL',
            ],
            'ogrenciler' => [
                ['adSoyad' => 'Ogrenci', 'sinifSeviyesi' => '10', 'veliTelefon' => '5551112233'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.ogrenciler.0.sinifSeviyesi', '10');
    }

    public function test_application_rejects_invalid_grade_level(): void
    {
        $event = Event::create($this->eventPayload([
            'event_status' => 'duyuru',
            'event_date' => now()->addDay()->toDateString(),
            'is_upcoming' => true,
        ]));
        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_TEACHER]));

        $this->postJson('/api/event-applications', [
            'etkinlikId' => $event->id,
            'ogretmenId' => 1,
            'ogretmenBilgi' => [
                'adSoyad' => 'Ayse Ogretmen',
                'eposta' => 'ayse@example.com',
                'telefon' => '5550001122',
                'il' => 'Konya',
                'ilce' => 'Selcuklu',
                'okul' => 'Selcuklu MTAL',
            ],
            'ogrenciler' => [
                ['adSoyad' => 'Ogrenci', 'sinifSeviyesi' => '4', 'veliTelefon' => '5551112233'],
            ],
        ])->assertStatus(422);
    }

    public function test_expired_announcement_event_cannot_receive_application_or_project_submission(): void
    {
        $event = Event::create($this->eventPayload([
            'event_status' => 'duyuru',
            'event_date' => now()->subDay()->toDateString(),
            'is_upcoming' => true,
        ]));

        $this->assertFalse($event->isApplicationOpen());

        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_TEACHER]));

        $this->postJson('/api/event-applications', [
            'etkinlikId' => $event->id,
            'ogretmenId' => 1,
            'ogretmenBilgi' => [
                'adSoyad' => 'Ayse Ogretmen',
                'eposta' => 'ayse@example.com',
                'telefon' => '5550001122',
                'il' => 'Konya',
                'ilce' => 'Selcuklu',
                'okul' => 'Selcuklu MTAL',
            ],
            'ogrenciler' => [
                ['adSoyad' => 'Ogrenci', 'sinifSeviyesi' => '9', 'veliTelefon' => '5551112233'],
            ],
        ])->assertForbidden();

        $this->postJson('/api/projects', [
            'ad' => 'Suresi Gecen Etkinlik Projesi',
            'etkinlikId' => $event->id,
            'tema' => 'robotik-kodlama',
            'takimAdi' => 'Atlas',
            'katilimciIller' => ['Konya'],
            'aciklama' => 'Suresi gecen etkinlige baglanamaz.',
            'githubLink' => 'https://github.com/genctek-atlas/expired',
            'etikKontrol' => true,
        ])->assertStatus(422);
    }

    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Default Event',
            'theme' => 'robotik-kodlama',
            'format' => 'Yuz Yuze',
            'city' => 'Konya',
            'scope' => 'il',
            'event_status' => 'gerceklesti',
            'event_date' => now()->addDay()->toDateString(),
            'participant_count' => 20,
            'description' => 'Etkinlik aciklamasi.',
            'is_approved' => true,
            'is_featured' => false,
            'is_upcoming' => false,
        ], $overrides);
    }

    private function projectPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Default Project',
            'theme' => 'robotik-kodlama',
            'team_name' => 'Atlas',
            'participating_cities' => ['Konya'],
            'description' => 'Proje aciklamasi.',
            'github_link' => 'https://github.com/genctek-atlas/default',
            'ethics_checked' => true,
            'is_approved' => true,
            'is_featured' => false,
        ], $overrides);
    }
}
