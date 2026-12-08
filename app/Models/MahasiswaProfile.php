<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MahasiswaProfile extends Model
{
    protected $table = 'mahasiswa_profiles';

    protected $fillable = [
        'user_id',
        'dpa_id',
        'nim',
        'prodi',
        'fakultas',
        'angkatan',
        'semester_studi_tempuh',
        'semester_berjalan',
        'status_akademik',
        'total_cuti_diambil',
        'max_kuota_cuti',
        'nominal_ukt',
        'akses_krs',
    ];

    protected function casts(): array
    {
        return [
            'akses_krs' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dpa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dpa_id');
    }

    public function tanggunganUnits(): HasMany
    {
        return $this->hasMany(TanggunganUnit::class);
    }

    public function pengajuanCutis(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class);
    }

    public function pengajuanAktifKembalis(): HasMany
    {
        return $this->hasMany(PengajuanAktifKembali::class);
    }

    public function tagihanVas(): HasMany
    {
        return $this->hasMany(TagihanVa::class);
    }

    public function krsRecords(): HasMany
    {
        return $this->hasMany(KrsRecord::class);
    }

    public function sisaKuotaCuti(): int
    {
        return max(0, (int) $this->max_kuota_cuti - (int) $this->total_cuti_diambil);
    }

    public function nominalSppCuti25(): int
    {
        return (int) round($this->nominal_ukt * 0.25);
    }
}
