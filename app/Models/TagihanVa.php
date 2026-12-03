<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanVa extends Model
{
    protected $table = 'tagihan_vas';

    public const JENIS_SPP_CUTI_25 = 'spp_cuti_25';
    public const JENIS_SPP_AKTIF = 'spp_aktif';

    public const STATUS_BELUM_BAYAR = 'belum_bayar';
    public const STATUS_LUNAS = 'lunas';

    protected $fillable = [
        'kode_va',
        'jenis',
        'mahasiswa_profile_id',
        'pengajuan_cuti_id',
        'pengajuan_aktif_kembali_id',
        'bank_mitra',
        'nominal',
        'status',
        'bank_reference',
        'channel_pembayaran',
        'expired_at',
        'paid_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'expired_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function mahasiswaProfile(): BelongsTo
    {
        return $this->belongsTo(MahasiswaProfile::class);
    }

    public function pengajuanCuti(): BelongsTo
    {
        return $this->belongsTo(PengajuanCuti::class);
    }

    public function pengajuanAktifKembali(): BelongsTo
    {
        return $this->belongsTo(PengajuanAktifKembali::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function jenisLabel(): string
    {
        return match ($this->jenis) {
            self::JENIS_SPP_CUTI_25 => 'VA SPP Cuti (25%)',
            self::JENIS_SPP_AKTIF => 'VA SPP Semester Aktif',
            default => $this->jenis,
        };
    }
}
