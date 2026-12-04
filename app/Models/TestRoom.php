<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Ruang tes (Pengaturan - Ruang Tes). Dipilih per siswa di layar Sesi tes. */
class TestRoom extends Model
{
    protected $fillable = ['nama', 'kapasitas', 'keterangan'];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
        ];
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'ruang_tes_id');
    }
}
