<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileAndAdminUsersApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_allows_a_user_to_update_their_profile_fields(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'is_approved' => true,
            'city' => 'Konya',
        ]);

        Sanctum::actingAs($user);

        $this->patchJson('/api/auth/me', [
            'adSoyad' => 'Guncel Ogretmen',
            'telefon' => '5553332211',
            'il' => 'Bursa',
            'okul' => 'Bursa Teknoloji Lisesi',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.adSoyad', 'Guncel Ogretmen')
            ->assertJsonPath('data.user.il', 'Bursa');

        $this->assertSame('Bursa Teknoloji Lisesi', $user->fresh()->school_name);
    }

    public function test_lets_admin_list_approve_and_change_public_user_roles(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);
        $target = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'city' => 'Konya',
            'is_approved' => false,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/users?pending=1')
            ->assertOk()
            ->assertJsonFragment(['email' => $target->email]);

        $this->patchJson("/api/admin/users/{$target->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.onaylandi', true);

        $this->patchJson("/api/admin/users/{$target->id}/role", ['role' => User::ROLE_PRINCIPAL])
            ->assertOk()
            ->assertJsonPath('data.role', User::ROLE_PRINCIPAL);
    }

    public function test_admin_can_filter_update_mark_representative_and_delete_users(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);
        $student = User::factory()->create([
            'role' => User::ROLE_STUDENT,
            'city' => 'Konya',
            'district' => 'Selcuklu',
            'school_id' => 'school-42-selcuklu-1',
            'phone' => '5551112233',
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/users?city=Konya&district=Selcuklu&schoolId=school-42-selcuklu-1')
            ->assertOk()
            ->assertJsonFragment(['id' => $student->id]);

        $this->patchJson("/api/admin/users/{$student->id}", [
            'adSoyad' => 'Okul Temsilcisi',
            'telefon' => '5559998877',
            'okulTemsilcisi' => true,
        ])->assertOk()
            ->assertJsonPath('data.adSoyad', 'Okul Temsilcisi')
            ->assertJsonPath('data.okulTemsilcisi', true);

        $this->patchJson("/api/admin/users/{$student->id}/representative", ['enabled' => false])
            ->assertOk()
            ->assertJsonPath('data.okulTemsilcisi', false);

        $this->deleteJson("/api/admin/users/{$student->id}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }
}
