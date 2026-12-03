<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipSuratCuti extends Model
{
    protected $table = 'arsip_surat_cutis';

    public const STATUS_DRAF = 'draf';
    public const STATUS_TERBIT = 'terbit';

    protected $fillable = [
        'pengajuan_cuti_id',
        'nomor_surat',
        'status',
        'tte_hash',
        'file_pdf_path',
        'disahkan_oleh',
        'disahkan_at',
        'diarsipkan_at',
        'tembusan_fakultas_at',
        'tembusan_fakultas_penerima',
        'diterbitkan_portal_at',
        'diunduh_mahasiswa_at',
    ];

    protected function casts(): array
    {
        return [
            'disahkan_at' => 'datetime',
            'diarsipkan_at' => 'datetime',
            'tembusan_fakultas_at' => 'datetime',
            'diterbitkan_portal_at' => 'datetime',
            'diunduh_mahasiswa_at' => 'datetime',
        ];
    }

    public function pengajuanCuti(): BelongsTo
    {
        return $this->belongsTo(PengajuanCuti::class);
    }

    public function pengesah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }
}
