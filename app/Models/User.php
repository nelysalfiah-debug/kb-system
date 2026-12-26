<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';   // asisten bidan
    public const ROLE_BIDAN = 'bidan';   // penanggung jawab pelayanan
    public const ROLE_PASIEN = 'pasien'; // pengguna aplikasi Android

    protected $fillable = [
        'name', 'email', 'password', 'role', 'nip', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** Panel web hanya untuk admin dan bidan yang aktif. Pasien memakai aplikasi Android. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ($this->isAdmin() || $this->isBidan());
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isBidan(): bool
    {
        return $this->role === self::ROLE_BIDAN;
    }

    public function isPasien(): bool
    {
        return $this->role === self::ROLE_PASIEN;
    }

    /** Profil peserta untuk akun pasien (Android). */
    public function peserta(): HasOne
    {
        return $this->hasOne(Peserta::class);
    }

    public function kunjunganDilayani(): HasMany
    {
        return $this->hasMany(Kunjungan::class, 'bidan_id');
    }

    public function kunjunganDicatat(): HasMany
    {
        return $this->hasMany(Kunjungan::class, 'dicatat_oleh_id');
    }
}
