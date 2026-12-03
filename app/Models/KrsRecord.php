<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KrsRecord extends Model
{
    protected $table = 'krs_records';

    protected $fillable = [
        'mahasiswa_profile_id',
        'pengajuan_aktif_kembali_id',
        'mata_kuliah_id',
        'semester',
        'status',
    ];

    public function mahasiswaProfile(): BelongsTo
    {
        return $this->belongsTo(MahasiswaProfile::class);
    }

    public function pengajuanAktifKembali(): BelongsTo
    {
        return $this->belongsTo(PengajuanAktifKembali::class);
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }
}
