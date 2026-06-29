<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_blocks_high_privilege_roles(): void
    {
        $this->postJson('/api/auth/register', [
            'adSoyad' => 'Yetkisiz Admin',
            'eposta' => 'new-admin@example.com',
            'sifre' => 'secret123',
            'role' => User::ROLE_ADMIN,
        ])->assertStatus(422);
    }

    public function test_teacher_can_register_but_starts_pending(): void
    {
        $this->postJson('/api/auth/register', [
            'adSoyad' => 'Danisman Ogretmen',
            'eposta' => 'teacher-new@example.com',
            'sifre' => 'secret123',
            'telefon' => '5551112233',
            'role' => User::ROLE_TEACHER,
            'il' => 'Konya',
            'ilce' => 'Selcuklu',
            'schoolId' => 'school-1',
        ])->assertCreated()
            ->assertJsonPath('data.user.role', User::ROLE_TEACHER)
            ->assertJsonPath('data.user.onaylandi', false);

        $this->assertDatabaseHas('users', [
            'email' => 'teacher-new@example.com',
            'role' => User::ROLE_TEACHER,
            'is_approved' => false,
        ]);
    }

    public function test_approved_user_can_login_read_me_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'approved@example.com',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_TEACHER,
            'is_approved' => true,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'eposta' => 'approved@example.com',
            'sifre' => 'secret123',
        ])->assertOk()
            ->assertJsonPath('data.user.email', 'approved@example.com')
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);

        $token = $login->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout')
            ->assertOk();
    }

    public function test_pending_non_privileged_user_cannot_login(): void
    {
        User::factory()->pending()->create([
            'email' => 'pending@example.com',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_STUDENT,
        ]);

        $this->postJson('/api/auth/login', [
            'eposta' => 'pending@example.com',
            'sifre' => 'secret123',
        ])->assertForbidden();
    }
}
