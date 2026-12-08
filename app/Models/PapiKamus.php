<?php

namespace App\Models;

use App\Support\PapiKamus as Aturan;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris kamus norma PAPI: simbol (rentang angka mentah, mis. "0-1", "2/3/8", "4") dan nilai standar 1-5.
 * Tabel ini sumber norma untuk halaman Pengaturan Norma dan untuk skor PAPI di skoring.
 */
class PapiKamus extends Model
{
    protected $table = 'papi_kamus';

    protected $fillable = ['kode', 'simbol', 'nilai', 'urutan', 'catatan'];

    /** @return list<int>|null */
    public static function angkaSimbol(string $simbol): ?array
    {
        return Aturan::angka($simbol);
    }
}
