<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_STUDENT = 'student';

    public const ROLE_TEACHER = 'teacher';

    public const ROLE_PRINCIPAL = 'principal';

    public const ROLE_COORDINATOR = 'coordinator';

    public const ROLE_COMMISSION = 'commission';

    public const ROLE_ADMIN = 'admin';

    public const PUBLIC_REGISTRATION_ROLES = [
        self::ROLE_STUDENT,
        self::ROLE_TEACHER,
        self::ROLE_PRINCIPAL,
    ];

    public const STAFF_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_COORDINATOR,
        self::ROLE_COMMISSION,
        self::ROLE_PRINCIPAL,
        self::ROLE_TEACHER,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'city',
        'district',
        'school_id',
        'school_name',
        'xp',
        'badges',
        'is_approved',
        'student_profile',
        'principal_profile',
        'approved_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'badges' => 'array',
            'student_profile' => 'array',
            'principal_profile' => 'array',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'xp' => 'integer',
        ];
    }

    public function hasAnyRole(array|string $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isHighPrivilege(): bool
    {
        return $this->hasAnyRole([self::ROLE_ADMIN, self::ROLE_COORDINATOR, self::ROLE_COMMISSION]);
    }

    public function canModerateCity(?string $city): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->hasAnyRole([self::ROLE_COORDINATOR, self::ROLE_COMMISSION])) {
            return $city === null || $city === '' || $this->city === $city;
        }

        return false;
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(StudyGroup::class, 'group_members')->withTimestamps();
    }

    public function createdGroups(): HasMany
    {
        return $this->hasMany(StudyGroup::class, 'creator_id');
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_user')->withTimestamps();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'uid' => (string) $this->id,
            'adSoyad' => $this->name,
            'name' => $this->name,
            'eposta' => $this->email,
            'email' => $this->email,
            'telefon' => $this->phone,
            'role' => $this->role,
            'il' => $this->city,
            'ilce' => $this->district,
            'schoolId' => $this->school_id,
            'okul' => $this->school_name ?: $this->school_id,
            'okulTemsilcisi' => (bool) ($this->student_profile['schoolRepresentative'] ?? false),
            'xp' => $this->xp,
            'badges' => $this->badges ?: [],
            'onaylandi' => $this->is_approved,
            'studentProfile' => $this->student_profile,
            'principalProfile' => $this->principal_profile,
            'olusturmaTarihi' => optional($this->created_at)->toISOString(),
            'guncellemeTarihi' => optional($this->updated_at)->toISOString(),
        ];
    }
}
