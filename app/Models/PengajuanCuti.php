<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanCuti extends Model
{
    protected $table = 'pengajuan_cuti';

    protected $guarded = ['id'];

    public function mahasiswa(): BelongsTo { return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id'); }

    public function berkas(): HasMany { return $this->hasMany(BerkasCuti::class, 'pengajuan_cuti_id'); }
}