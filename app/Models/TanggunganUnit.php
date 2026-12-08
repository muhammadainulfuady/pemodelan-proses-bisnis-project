<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TanggunganUnit extends Model
{
    protected $table = 'tanggungan_units';

    public const UNIT_PERPUSTAKAAN = 'perpustakaan';
    public const UNIT_LABORATORIUM = 'laboratorium';
    public const UNIT_FAKULTAS = 'fakultas';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_BEBAS = 'bebas';

    protected $fillable = [
        'mahasiswa_profile_id',
        'unit',
        'deskripsi',
        'nominal',
        'status',
        'surat_bebas_path',
        'surat_bebas_nama',
        'surat_diunggah_at',
        'diselesaikan_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'surat_diunggah_at' => 'datetime',
            'diselesaikan_at' => 'datetime',
        ];
    }

    public function sudahUnggahSurat(): bool
    {
        return !empty($this->surat_bebas_path);
    }

    public function mahasiswaProfile(): BelongsTo
    {
        return $this->belongsTo(MahasiswaProfile::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function unitLabel(): string
    {
        return match ($this->unit) {
            self::UNIT_PERPUSTAKAAN => 'Perpustakaan',
            self::UNIT_LABORATORIUM => 'Laboratorium',
            self::UNIT_FAKULTAS => 'Fakultas',
            default => ucfirst($this->unit),
        };
    }
}
