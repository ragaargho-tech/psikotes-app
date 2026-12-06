<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CfitJawaban extends Model
{
    protected $table = 'cfit_jawaban';

    protected $fillable = ['test_participant_id', 'skala', 'jenis_soal', 'jawaban', 'sumber'];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }
}
