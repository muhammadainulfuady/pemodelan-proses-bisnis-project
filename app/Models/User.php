<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MAHASISWA = 'mahasiswa';
    public const ROLE_PIMPINAN = 'pimpinan_akademik';
    public const ROLE_DPA = 'dpa';
    public const ROLE_KAPRODI = 'kaprodi';
    public const ROLE_DEKAN = 'dekan';
    public const ROLE_KEPALA_BAKK = 'kepala_bakk';
    public const ROLE_ADMIN_SIAKAD = 'admin_siakad';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'nip_nim',
        'prodi',
        'fakultas',
        'jabatan',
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
        ];
    }

    public function mahasiswaProfile(): HasOne
    {
        return $this->hasOne(MahasiswaProfile::class);
    }

    public function mahasiswaBimbingan(): HasMany
    {
        return $this->hasMany(MahasiswaProfile::class, 'dpa_id');
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function isPimpinanAkademik(): bool
    {
        return in_array($this->role, [self::ROLE_PIMPINAN, self::ROLE_DPA, self::ROLE_KAPRODI, self::ROLE_DEKAN], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_MAHASISWA => 'Mahasiswa',
            self::ROLE_PIMPINAN => 'Pimpinan Akademik (DPA, Koorprodi, Dekan)',
            self::ROLE_DPA => 'Dosen Pembimbing Akademik (DPA)',
            self::ROLE_KAPRODI => 'Koordinator Program Studi (Koorprodi)',
            self::ROLE_DEKAN => 'Dekan Fakultas',
            self::ROLE_KEPALA_BAKK => 'Kepala BAKK',
            self::ROLE_ADMIN_SIAKAD => 'Admin SIAKAD',
            default => ucfirst($this->role),
        };
    }

    public function laneLabel(): string
    {
        return match ($this->role) {
            self::ROLE_MAHASISWA => 'Mahasiswa',
            self::ROLE_PIMPINAN, self::ROLE_DPA, self::ROLE_KAPRODI, self::ROLE_DEKAN => 'Pimpinan Akademik (DPA, Koorprodi, Dekan)',
            self::ROLE_KEPALA_BAKK => 'Kepala BAKK',
            self::ROLE_ADMIN_SIAKAD => 'Admin SIAKAD',
            default => 'SIAKAD',
        };
    }
}
