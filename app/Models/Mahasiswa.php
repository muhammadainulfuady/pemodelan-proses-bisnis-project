<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_pelanggaran' => 'boolean',
            'is_ukt_lunas' => 'boolean',
            'is_krs_aktif' => 'boolean',
        ];
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'mahasiswa_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(NotifikasiPortal::class, 'mahasiswa_id');
    }
}
