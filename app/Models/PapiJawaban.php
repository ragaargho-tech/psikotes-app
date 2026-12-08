<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jawaban PAPI Kostick per peserta: satu angka 0-9 per kode (PAPI_G sampai PAPI_W), '.' untuk yang belum diisi.
 * Skor standar 1-5 dihitung dari angka ini oleh App\Support\PapiStandar (tidak disimpan).
 */
class PapiJawaban extends Model
{
    /** Urutan kode PAPI sesuai laman input. */
    public const KODE = ['G', 'L', 'I', 'T', 'V', 'S', 'R', 'D', 'C', 'E', 'N', 'A', 'P', 'X', 'B', 'O', 'Z', 'K', 'F', 'W'];

    public const JUMLAH = 20;

    protected $table = 'papi_jawaban';

    protected $fillable = ['test_participant_id', 'jawaban'];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }
}
