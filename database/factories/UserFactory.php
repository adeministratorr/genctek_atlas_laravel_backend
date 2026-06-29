<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'phone' => fake()->numerify('555#######'),
            'role' => User::ROLE_STUDENT,
            'city' => 'Konya',
            'district' => 'Selcuklu',
            'school_id' => 'static-42-selcuklu-0',
            'school_name' => 'Selcuklu Mesleki ve Teknik Anadolu Lisesi',
            'xp' => 0,
            'badges' => [],
            'is_approved' => true,
            'student_profile' => null,
            'principal_profile' => null,
            'approved_at' => now(),
        ];
    }

    public function role(string $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['is_approved' => false, 'approved_at' => null]);
    }
}
