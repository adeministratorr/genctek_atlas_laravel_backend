<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends ApiController
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'adSoyad' => ['required', 'string', 'max:120'],
            'eposta' => ['required', 'email', 'max:255', 'unique:users,email'],
            'sifre' => ['required', 'string', 'min:6', 'max:128'],
            'telefon' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(User::PUBLIC_REGISTRATION_ROLES)],
            'il' => ['nullable', 'string', 'max:80'],
            'ilce' => ['nullable', 'string', 'max:120'],
            'schoolId' => ['nullable', 'string', 'max:255'],
            'okul' => ['nullable', 'string', 'max:255'],
            'studentProfile' => ['nullable', 'array'],
            'principalProfile' => ['nullable', 'array'],
        ]);

        $user = User::create([
            'name' => $data['adSoyad'],
            'email' => $data['eposta'],
            'password' => $data['sifre'],
            'phone' => $data['telefon'] ?? null,
            'role' => $data['role'],
            'city' => $data['il'] ?? null,
            'district' => $data['ilce'] ?? null,
            'school_id' => $data['schoolId'] ?? ($data['okul'] ?? null),
            'school_name' => $data['okul'] ?? null,
            'student_profile' => $data['role'] === User::ROLE_STUDENT ? ($data['studentProfile'] ?? []) : null,
            'principal_profile' => $data['role'] === User::ROLE_PRINCIPAL ? ($data['principalProfile'] ?? []) : null,
            'is_approved' => false,
            'badges' => [],
            'xp' => 0,
        ]);

        return $this->data([
            'user' => $user->toApiArray(),
            'message' => 'Kayit alindi. Hesap onaylandiktan sonra giris yapabilirsiniz.',
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'eposta' => ['required_without:email', 'email'],
            'email' => ['required_without:eposta', 'email'],
            'sifre' => ['required_without:password', 'string'],
            'password' => ['required_without:sifre', 'string'],
        ]);

        $email = $data['eposta'] ?? $data['email'];
        $password = $data['sifre'] ?? $data['password'];
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'eposta' => ['E-posta veya sifre hatali.'],
            ]);
        }

        if (! $user->isHighPrivilege() && ! $user->is_approved) {
            abort(403, 'Hesabiniz henuz onaylanmamistir.');
        }

        $token = $user->createToken('genctek-atlas-api')->plainTextToken;

        return $this->data([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->toApiArray(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return $this->data(['user' => $request->user()->toApiArray()]);
    }

    public function updateMe(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'adSoyad' => ['sometimes', 'required', 'string', 'max:120'],
            'telefon' => ['nullable', 'string', 'max:40'],
            'il' => ['nullable', 'string', 'max:80'],
            'ilce' => ['nullable', 'string', 'max:120'],
            'schoolId' => ['nullable', 'string', 'max:255'],
            'okul' => ['nullable', 'string', 'max:255'],
            'studentProfile' => ['nullable', 'array'],
            'principalProfile' => ['nullable', 'array'],
        ]);

        $user->fill([
            'name' => $data['adSoyad'] ?? $user->name,
            'phone' => array_key_exists('telefon', $data) ? $data['telefon'] : $user->phone,
            'city' => array_key_exists('il', $data) ? $data['il'] : $user->city,
            'district' => array_key_exists('ilce', $data) ? $data['ilce'] : $user->district,
            'school_id' => array_key_exists('schoolId', $data) ? $data['schoolId'] : $user->school_id,
            'school_name' => array_key_exists('okul', $data) ? $data['okul'] : $user->school_name,
        ]);

        if ($user->role === User::ROLE_STUDENT && array_key_exists('studentProfile', $data)) {
            $user->student_profile = $data['studentProfile'];
        }

        if ($user->role === User::ROLE_PRINCIPAL && array_key_exists('principalProfile', $data)) {
            $user->principal_profile = $data['principalProfile'];
        }

        $user->save();

        return $this->data(['user' => $user->fresh()->toApiArray()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->message('Cikis yapildi.');
    }
}
