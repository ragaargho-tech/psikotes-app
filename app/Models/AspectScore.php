<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AspectScore extends Model
{
    protected $fillable = [
        'test_participant_id',
        'kelompok',
        'kode',
        'nilai_rumus',
        'label_rumus',
        'nilai_revisi',
        'label_revisi',
        'nilai_akhir',
        'label_akhir',
    ];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }
}
