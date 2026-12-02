<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'domain',
        'kode',
        'label',
        'batas_bawah',
        'batas_atas',
        'skala_normal',
        'skala_tengah',
        'keterangan',
        'urutan',
    ];

    public function scopeDomain(Builder $query, string $domain): Builder
    {
        return $query->where('domain', $domain)->orderBy('urutan');
    }
}
