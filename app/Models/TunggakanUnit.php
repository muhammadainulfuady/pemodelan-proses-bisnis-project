<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TunggakanUnit extends Model
{
    protected $connection = 'mysql_unit';

    protected $table = 'tunggakan_unit';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tunggakan_perpus' => 'boolean',
            'tunggakan_lab' => 'boolean',
            'tunggakan_fakultas' => 'boolean',
        ];
    }
}