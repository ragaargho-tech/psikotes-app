<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CfitKunci extends Model
{
    protected $table = 'cfit_kunci';

    protected $fillable = ['jenis_tes', 'kunci'];
}
