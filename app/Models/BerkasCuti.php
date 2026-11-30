<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BerkasCuti extends Model
{
    protected $table = 'berkas_cuti';

    protected $guarded = ['id'];

    public function pengajuan(): BelongsTo { return $this->belongsTo(PengajuanCuti::class, 'pengajuan_cuti_id'); }
}