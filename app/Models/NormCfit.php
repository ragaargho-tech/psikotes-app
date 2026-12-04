<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NormCfit extends Model
{
    public const SUMBER_PLACEHOLDER = 'placeholder';

    public const SUMBER_RESMI = 'resmi';

    protected $table = 'norms_cfit';

    /**
     * usia_min dan usia_max (tahun) dipertahankan untuk keterbacaan; pencocokan usia memakai usia_bulan_min
     * dan usia_bulan_max (tahun x 12 + bulan). "kelompok" adalah label, mis. "8.5" atau "17+".
     */
    protected $fillable = [
        'skala',
        'usia_min',
        'usia_max',
        'usia_bulan_min',
        'usia_bulan_max',
        'kelompok',
        'total_rs',
        'iq',
        'sumber',
    ];

    protected function casts(): array
    {
        return [
            'usia_min' => 'integer',
            'usia_max' => 'integer',
            'usia_bulan_min' => 'integer',
            'usia_bulan_max' => 'integer',
            'total_rs' => 'integer',
            'iq' => 'integer',
        ];
    }
}
