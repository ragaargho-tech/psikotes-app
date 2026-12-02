<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NormCfit extends Model
{
    protected $table = 'norms_cfit';

    protected $fillable = ['skala', 'usia_min', 'usia_max', 'total_rs', 'iq'];
}
