<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'totp_secret',
        'totp_enabled_at',
        'totp_recovery_codes',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'totp_secret',
        'totp_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'totp_enabled_at' => 'datetime',
            'totp_recovery_codes' => 'array',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['staff', 'super_admin'], true);
    }

    public function hasTotpEnabled(): bool
    {
        return filled($this->totp_secret) && $this->totp_enabled_at !== null;
    }

    public function decryptedTotpSecret(): ?string
    {
        if (! filled($this->totp_secret)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->totp_secret);
        } catch (\Throwable) {
            return null;
        }
    }
}
