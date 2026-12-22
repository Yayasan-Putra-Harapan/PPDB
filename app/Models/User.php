<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PARENT = 'parent';

    public const ROLE_ADMIN_PPDB = 'admin_ppdb';

    public const PROVIDER_LOCAL = 'local';

    public const PROVIDER_MDM_SSO = 'mdm_sso';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'mdm_user_id',
        'mdm_orang_tua_id',
        'name',
        'email',
        'phone',
        'password',
        'role',
        'auth_provider',
        'parent_profile',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'parent_profile' => 'array',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN_PPDB;
    }

    public function isParent(): bool
    {
        return $this->role === self::ROLE_PARENT;
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'parent_user_id');
    }

    public function createdInterviewSchedules(): HasMany
    {
        return $this->hasMany(InterviewSchedule::class, 'created_by');
    }
}
