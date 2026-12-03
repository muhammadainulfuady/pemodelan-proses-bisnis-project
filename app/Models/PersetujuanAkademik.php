<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersetujuanAkademik extends Model
{
    protected $table = 'persetujuan_akademiks';

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'pengajuan_cuti_id',
        'role_penyetuju',
        'penyetuju_id',
        'status',
        'catatan',
        'diputuskan_at',
    ];

    protected function casts(): array
    {
        return [
            'diputuskan_at' => 'datetime',
        ];
    }

    public function pengajuanCuti(): BelongsTo
    {
        return $this->belongsTo(PengajuanCuti::class);
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyetuju_id');
    }

    public function roleLabel(): string
    {
        return match ($this->role_penyetuju) {
            'dpa' => 'Dosen Pembimbing Akademik (DPA)',
            'kaprodi' => 'Ketua Program Studi (Kaprodi)',
            'dekan' => 'Dekan Fakultas',
            default => strtoupper($this->role_penyetuju),
        };
    }
}
