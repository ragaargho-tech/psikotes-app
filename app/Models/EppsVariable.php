<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EppsVariable extends Model
{
    protected $fillable = ['kode', 'nama', 'jenis_skala', 'urutan'];

    public function scores(): HasMany
    {
        return $this->hasMany(EppsScore::class, 'epps_variable_id');
    }
}
