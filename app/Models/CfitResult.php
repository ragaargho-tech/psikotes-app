<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CfitResult extends Model
{
    /** Asal nilai IQ yang tersimpan di kolom iq_manual (kolom itu menyimpan IQ akhir yang dipakai). */
    public const IQ_MANUAL = 'manual';

    public const IQ_NORMA_PLACEHOLDER = 'norma_placeholder';

    public const IQ_NORMA_RESMI = 'norma_resmi';

    protected $fillable = [
        'test_participant_id',
        'skala',
        'subtes_1',
        'subtes_2',
        'subtes_3',
        'subtes_4',
        'usia_tes',
        'usia_bulan_tes',
        'iq_manual',
        'iq_sumber',
    ];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }

    /** Asal IQ. Data lama yang belum punya catatan dianggap diketik manual. */
    public function asalIq(): string
    {
        return $this->iq_sumber ?? self::IQ_MANUAL;
    }

    public function totalRs(): int
    {
        return (int) $this->subtes_1 + (int) $this->subtes_2 + (int) $this->subtes_3 + (int) $this->subtes_4;
    }
}
