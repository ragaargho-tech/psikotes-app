<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Norm extends Model
{
    protected $fillable = ['jenis', 'kelompok', 'variabel_kode', 'skor_mentah', 'persentil', 'sumber'];
}
