<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LookupText extends Model
{
    protected $fillable = ['kategori', 'kode', 'judul', 'gambaran', 'karakteristik', 'saran'];
}
