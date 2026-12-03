<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanAktifKembali extends Model
{
    protected $table = 'pengajuan_aktif_kembalis';

    public const STATUS_MENUNGGU_VA = 'menunggu_pembayaran_va_aktif';
    public const STATUS_SIAP_KRS = 'siap_krs';
    public const STATUS_SELESAI = 'selesai';

    protected $fillable = [
        'kode_aktif',
        'pengajuan_cuti_id',
        'mahasiswa_profile_id',
        'semester_aktif_target',
        'catatan',
        'status',
        'diajukan_at',
        'diaktifkan_at',
        'krs_selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'diajukan_at' => 'datetime',
            'diaktifkan_at' => 'datetime',
            'krs_selesai_at' => 'datetime',
        ];
    }

    public function pengajuanCuti(): BelongsTo
    {
        return $this->belongsTo(PengajuanCuti::class);
    }

    public function mahasiswaProfile(): BelongsTo
    {
        return $this->belongsTo(MahasiswaProfile::class);
    }

    public function tagihanVaAktif(): HasOne
    {
        return $this->hasOne(TagihanVa::class, 'pengajuan_aktif_kembali_id');
    }

    public function krsRecords(): HasMany
    {
        return $this->hasMany(KrsRecord::class, 'pengajuan_aktif_kembali_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU_VA => 'Menunggu Pembayaran VA SPP Semester Aktif',
            self::STATUS_SIAP_KRS => 'Status Aktif - Silakan Isi KRS Online',
            self::STATUS_SELESAI => 'Aktif Kembali & KRS Selesai',
            default => $this->status,
        };
    }
}
