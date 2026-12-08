<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanCuti extends Model
{
    protected $table = 'pengajuan_cutis';

    public const STATUS_DITOLAK_AWAL = 'ditolak_awal';
    public const STATUS_MENUNGGU_AKADEMIK = 'menunggu_persetujuan_akademik';
    public const STATUS_DITOLAK_FAKULTAS = 'ditolak_fakultas';
    public const STATUS_MENUNGGU_TANGGUNGAN = 'menunggu_bebas_tanggungan';
    public const STATUS_MENUNGGU_VA_CUTI = 'menunggu_pembayaran_va_cuti';
    public const STATUS_MENUNGGU_TTE = 'menunggu_tte_bakk';
    public const STATUS_SURAT_TERBIT = 'surat_cuti_terbit';
    public const STATUS_MENUNGGU_AKTIF = 'menunggu_aktif_kembali';
    public const STATUS_SELESAI = 'selesai_aktif_kembali';

    protected $fillable = [
        'kode_pengajuan',
        'mahasiswa_profile_id',
        'semester_target',
        'jumlah_semester',
        'alasan_cuti',
        'surat_izin_ortu_path',
        'surat_izin_ortu_nama',
        'ktm_path',
        'ktm_nama',
        'khs_path',
        'khs_nama',
        'status',
        'validasi_aktif_lolos',
        'validasi_semester_lolos',
        'validasi_kuota_lolos',
        'cek_perpus_bebas',
        'cek_lab_bebas',
        'cek_fakultas_bebas',
        'jumlah_cek_tanggungan',
        'alasan_penolakan',
        'masa_cuti_selesai_simulasi',
    ];

    protected function casts(): array
    {
        return [
            'validasi_aktif_lolos' => 'boolean',
            'validasi_semester_lolos' => 'boolean',
            'validasi_kuota_lolos' => 'boolean',
            'cek_perpus_bebas' => 'boolean',
            'cek_lab_bebas' => 'boolean',
            'cek_fakultas_bebas' => 'boolean',
            'masa_cuti_selesai_simulasi' => 'boolean',
        ];
    }

    public function mahasiswaProfile(): BelongsTo
    {
        return $this->belongsTo(MahasiswaProfile::class);
    }

    public function persetujuanAkademiks(): HasMany
    {
        return $this->hasMany(PersetujuanAkademik::class);
    }

    public function tagihanVas(): HasMany
    {
        return $this->hasMany(TagihanVa::class);
    }

    public function tagihanVaCuti(): HasOne
    {
        return $this->hasOne(TagihanVa::class)->where('jenis', TagihanVa::JENIS_SPP_CUTI_25);
    }

    public function arsipSuratCuti(): HasOne
    {
        return $this->hasOne(ArsipSuratCuti::class);
    }

    public function pengajuanAktifKembali(): HasOne
    {
        return $this->hasOne(PengajuanAktifKembali::class)->latestOfMany();
    }

    public function aktivitasLogs(): HasMany
    {
        return $this->hasMany(AktivitasLog::class)->orderBy('id');
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            self::STATUS_DITOLAK_AWAL,
            self::STATUS_DITOLAK_FAKULTAS,
            self::STATUS_SELESAI,
        ], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DITOLAK_AWAL => 'Ditolak (Validasi Awal)',
            self::STATUS_MENUNGGU_AKADEMIK => 'Menunggu Persetujuan Akademik',
            self::STATUS_DITOLAK_FAKULTAS => 'Ditolak Fakultas',
            self::STATUS_MENUNGGU_TANGGUNGAN => 'Menunggu Bebas Tanggungan',
            self::STATUS_MENUNGGU_VA_CUTI => 'Menunggu Pembayaran VA SPP 25%',
            self::STATUS_MENUNGGU_TTE => 'Menunggu TTE Kepala BAKK',
            self::STATUS_SURAT_TERBIT => 'Surat Cuti Terbit (Status Cuti)',
            self::STATUS_MENUNGGU_AKTIF => 'Proses Aktif Kembali & KRS',
            self::STATUS_SELESAI => 'Aktif Kembali (Selesai)',
            default => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DITOLAK_AWAL, self::STATUS_DITOLAK_FAKULTAS => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20',
            self::STATUS_MENUNGGU_TANGGUNGAN, self::STATUS_MENUNGGU_VA_CUTI => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20',
            self::STATUS_MENUNGGU_AKADEMIK, self::STATUS_MENUNGGU_TTE, self::STATUS_MENUNGGU_AKTIF => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-700/20',
            self::STATUS_SURAT_TERBIT => 'bg-slate-100 text-slate-800 ring-1 ring-inset ring-slate-600/20',
            self::STATUS_SELESAI => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            default => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/20',
        };
    }

    public function currentStage(): int
    {
        return match ($this->status) {
            self::STATUS_DITOLAK_AWAL => 1,
            self::STATUS_MENUNGGU_AKADEMIK, self::STATUS_DITOLAK_FAKULTAS => 3,
            self::STATUS_MENUNGGU_TANGGUNGAN => 4,
            self::STATUS_MENUNGGU_VA_CUTI => 5,
            self::STATUS_MENUNGGU_TTE => 6,
            self::STATUS_SURAT_TERBIT => 6,
            self::STATUS_MENUNGGU_AKTIF, self::STATUS_SELESAI => 7,
            default => 2,
        };
    }
}
