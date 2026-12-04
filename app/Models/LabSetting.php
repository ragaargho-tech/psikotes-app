<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengaturan lab (hanya satu baris): data penutup laporan dan tujuan tes bawaan. */
class LabSetting extends Model
{
    protected $fillable = ['kepala_lab_nama', 'kepala_lab_nip', 'kota', 'tujuan_tes_bawaan'];

    /** Baris pengaturan yang berlaku; objek kosong (belum tersimpan) bila belum pernah diisi. */
    public static function aktif(): self
    {
        return static::query()->oldest('id')->first() ?? new static;
    }
}
