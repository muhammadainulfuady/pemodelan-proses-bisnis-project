<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanCuti extends Model
{
    protected $table = 'pengajuan_cuti';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'lama_cuti_semester' => 'integer',
            'nominal_tagihan_spp' => 'integer',
            'simulasi_gagal_bayar' => 'boolean',
            'cuti_berakhir_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(BerkasCuti::class, 'pengajuan_cuti_id');
    }

    public function isParalelSelesai(): bool
    {
        return $this->dpa_status === 'disetujui'
            && $this->unit_status === 'selesai'
            && $this->keuangan_status === 'lunas';
    }
}
